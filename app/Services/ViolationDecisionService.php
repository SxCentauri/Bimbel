<?php

namespace App\Services;

use App\Models\Hasil;
use App\Models\Ujian;
use App\Models\ViolationEvent;
use Illuminate\Http\Request;

class ViolationDecisionService
{
    public function __construct(
        private ExamScoringService $scoring
    ) {}

    public function process(Request $request, int $userId, Ujian $ujian, Hasil $hasil): array
    {
        $cooldown = config('exam.violation_cooldown_ms', 5000);
        $warningLimit = config('exam.warning_limit', 3);
        $now = now();
        $eventId = $request->input('event_id');
        $pageSessionId = $request->input('page_session_id');

        // Already finished
        if ($hasil->selesai == 1) {
            $this->log($request, $userId, $ujian->id, $hasil->id, false, 'already_finished');
            return ['status' => 'finished', 'peringatan' => $hasil->peringatan];
        }

        // Skip internal navigation
        if ($request->boolean('internal_navigation')) {
            $this->log($request, $userId, $ujian->id, $hasil->id, false, 'internal_navigation');
            return ['status' => 'skipped', 'peringatan' => $hasil->peringatan, 'reason' => 'internal_navigation'];
        }

        // Skip if no user interaction
        if (!$request->boolean('has_user_interacted')) {
            $this->log($request, $userId, $ujian->id, $hasil->id, false, 'no_interaction');
            return ['status' => 'skipped', 'peringatan' => $hasil->peringatan, 'reason' => 'no_interaction'];
        }

        // Dedup by event_id
        if ($eventId && ViolationEvent::where('event_id', $eventId)->exists()) {
            $this->log($request, $userId, $ujian->id, $hasil->id, false, 'duplicate_event_id');
            return ['status' => 'skipped', 'peringatan' => $hasil->peringatan, 'reason' => 'duplicate'];
        }

        // Cooldown per page_session
        if ($pageSessionId) {
            $lastCounted = ViolationEvent::where('page_session_id', $pageSessionId)
                ->where('counted', true)
                ->latest('received_at')
                ->first();

            if ($lastCounted && $now->diffInMilliseconds($lastCounted->received_at) < $cooldown) {
                $this->log($request, $userId, $ujian->id, $hasil->id, false, 'cooldown');
                return ['status' => 'skipped', 'peringatan' => $hasil->peringatan, 'reason' => 'cooldown'];
            }
        }

        // Per hidden cycle dedup
        if ($pageSessionId && $request->input('event_type') === 'exit_candidate') {
            $hiddenCycleId = $request->input('hidden_cycle_id');
            if ($hiddenCycleId) {
                $alreadyCounted = ViolationEvent::where('page_session_id', $pageSessionId)
                    ->where('counted', true)
                    ->whereJsonContains('trace_payload->hidden_cycle_id', $hiddenCycleId)
                    ->exists();
                if ($alreadyCounted) {
                    $this->log($request, $userId, $ujian->id, $hasil->id, false, 'hidden_cycle_duplicate');
                    return ['status' => 'skipped', 'peringatan' => $hasil->peringatan, 'reason' => 'hidden_cycle_duplicate'];
                }
            }
        }

        // Count it
        $this->log($request, $userId, $ujian->id, $hasil->id, true, 'counted');
        $hasil->peringatan += 1;

        // Auto-finish at limit
        if ($hasil->peringatan >= $warningLimit) {
            $hasil->skor = $this->scoring->calculate($userId, $ujian);
            $hasil->selesai = 1;
            $hasil->save();
            return ['status' => 'finished', 'peringatan' => $hasil->peringatan];
        }

        $hasil->save();
        return ['status' => 'warning', 'peringatan' => $hasil->peringatan];
    }

    private function log(Request $request, int $userId, int $ujianId, int $hasilId, bool $counted, string $reason): void
    {
        ViolationEvent::create([
            'user_id' => $userId,
            'ujian_id' => $ujianId,
            'hasil_id' => $hasilId,
            'event_id' => $request->input('event_id'),
            'page_session_id' => $request->input('page_session_id'),
            'trigger' => $request->input('trigger'),
            'event_type' => $request->input('event_type'),
            'visibility_state' => $request->input('visibility_state'),
            'client_ts' => $request->input('client_ts'),
            'hidden_duration_ms' => $request->input('hidden_duration_ms'),
            'internal_navigation' => $request->boolean('internal_navigation'),
            'has_user_interacted' => $request->boolean('has_user_interacted'),
            'trace_payload' => $request->input('trace_payload'),
            'received_at' => now(),
            'counted' => $counted,
            'decision_reason' => $reason,
            'user_agent' => $request->userAgent(),
            'url' => $request->input('url'),
        ]);
    }
}

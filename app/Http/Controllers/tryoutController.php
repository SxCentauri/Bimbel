<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Ujian;
use App\Models\Hasil;
use App\Models\Jawaban;
use App\Models\ViolationEvent;

class TryoutController extends Controller
{
    public function index()
    {
        $ujian = Ujian::all();
        $now = now();

        foreach ($ujian as $item) {
            $item->bisa_dikerjakan =
                $item->waktu_mulai &&
                $item->waktu_selesai &&
                $now->between($item->waktu_mulai, $item->waktu_selesai);
        }

        return view('tryout.tryout', compact('ujian'));
    }

    public function show(Ujian $ujian)
    {
        return view('tryout.show', compact('ujian'));
    }

    public function kerjakan(Ujian $ujian, $index = 0)
    {
        // Cek hasil menggunakan kolom 'selesai' (tinyint)
        $hasil = Hasil::where('user_id', Auth::id())
            ->where('ujian_id', $ujian->id)
            ->first();

        // Jika selesai == 1, maka redirect
        if ($hasil && $hasil->selesai == 1) {
            return redirect()->route('tryout.hasil', $ujian->id)
                ->with('warning', 'Anda sudah menyelesaikan ujian ini.');
        }

        $soal_list = $ujian->soals()->get();

        if ($soal_list->isEmpty()) {
            return redirect()->route('tryout.tryout')
                ->with('error', 'Soal untuk ujian ini belum tersedia.');
        }

        if (!isset($soal_list[$index])) {
            return redirect()->route('tryout.kerjakan', ['ujian' => $ujian->id, 'index' => 0]);
        }

        $soal = $soal_list[$index];

        $jawaban_user = Jawaban::where('user_id', Auth::id())
            ->where('ujian_id', $ujian->id)
            ->where('soal_id', $soal->id)
            ->first();

        $jawaban_all = Jawaban::where('user_id', Auth::id())
            ->where('ujian_id', $ujian->id)
            ->pluck('jawaban', 'soal_id');

        return view('tryout.kerjakan', compact(
            'ujian',
            'soal_list',
            'soal',
            'index',
            'jawaban_user',
            'jawaban_all'
        ));
    }

    public function akhiri(Ujian $ujian)
    {
        $total_soal = $ujian->soals()->count();
        $jawaban_benar = 0;

        $jawabans = Jawaban::where('user_id', Auth::id())
            ->where('ujian_id', $ujian->id)
            ->get();

        foreach ($jawabans as $jawab) {
            if ($jawab->soal && $jawab->jawaban == $jawab->soal->kunci_jawaban) {
                $jawaban_benar++;
            }
        }

        $skor = ($total_soal > 0) ? ($jawaban_benar / $total_soal) * 100 : 0;

        // Gunakan updateOrCreate agar aman
        Hasil::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'ujian_id' => $ujian->id,
            ],
            [
                'skor' => $skor,       // SESUAI DB: 'skor'
                'selesai' => 1,        // SESUAI DB: 1 (Tinyint True)
                // peringatan tidak diupdate disini agar history pelanggaran tidak hilang
            ]
        );

        return redirect()->route('tryout.hasil', $ujian->id);
    }

    public function pelanggaran(Request $request)
    {
        $ujian_id = $request->input('ujian_id');
        $user_id = Auth::id();
        $event_id = $request->input('event_id');
        $page_session_id = $request->input('page_session_id');
        $now = now();

        // 1. Cari/buat hasil
        $hasil = Hasil::where('user_id', $user_id)
                      ->where('ujian_id', $ujian_id)
                      ->first();

        if (!$hasil) {
            $hasil = new Hasil();
            $hasil->user_id = $user_id;
            $hasil->ujian_id = $ujian_id;
            $hasil->skor = 0;
            $hasil->peringatan = 0;
            $hasil->selesai = 0;
            $hasil->save();
        }

        // 2. Jika sudah selesai, log dan return
        if ($hasil->selesai == 1) {
            $this->logViolationEvent($request, $user_id, $ujian_id, $hasil->id, false, 'already_finished');
            return response()->json(['status' => 'selesai']);
        }

        // 3. Server-side dedup: reject duplicate event_id
        if ($event_id) {
            $duplicate = ViolationEvent::where('event_id', $event_id)->exists();
            if ($duplicate) {
                $this->logViolationEvent($request, $user_id, $ujian_id, $hasil->id, false, 'duplicate_event_id');
                return response()->json([
                    'status' => 'skipped',
                    'peringatan' => $hasil->peringatan,
                    'reason' => 'duplicate',
                ]);
            }
        }

        // 4. Cooldown: reject if last counted event from same page_session < 2s ago
        if ($page_session_id) {
            $lastCounted = ViolationEvent::where('page_session_id', $page_session_id)
                ->where('counted', true)
                ->latest('received_at')
                ->first();

            if ($lastCounted && $now->diffInMilliseconds($lastCounted->received_at) < 2000) {
                $this->logViolationEvent($request, $user_id, $ujian_id, $hasil->id, false, 'cooldown');
                return response()->json([
                    'status' => 'skipped',
                    'peringatan' => $hasil->peringatan,
                    'reason' => 'cooldown',
                ]);
            }
        }

        // 5. Event valid — log dan increment
        $this->logViolationEvent($request, $user_id, $ujian_id, $hasil->id, true, 'counted');
        $hasil->peringatan += 1;

        // 6. Cek batas pelanggaran (>= 3)
        if ($hasil->peringatan >= 3) {
            $ujian = Ujian::find($ujian_id);
            if ($ujian) {
                $total_soal = $ujian->soals()->count();
                $jawaban_benar = 0;

                $jawabans = Jawaban::where('user_id', $user_id)
                    ->where('ujian_id', $ujian_id)
                    ->get();

                foreach ($jawabans as $jawab) {
                    if ($jawab->soal && $jawab->jawaban == $jawab->soal->kunci_jawaban) {
                        $jawaban_benar++;
                    }
                }

                $skor = ($total_soal > 0) ? ($jawaban_benar / $total_soal) * 100 : 0;
                $hasil->skor = $skor;
            }

            $hasil->selesai = 1;
            $hasil->save();

            return response()->json(['status' => 'selesai']);
        }

        $hasil->save();

        return response()->json([
            'status' => 'peringatan',
            'peringatan' => $hasil->peringatan,
        ]);
    }

    private function logViolationEvent(Request $request, $user_id, $ujian_id, $hasil_id, bool $counted, string $reason)
    {
        ViolationEvent::create([
            'user_id' => $user_id,
            'ujian_id' => $ujian_id,
            'hasil_id' => $hasil_id,
            'event_id' => $request->input('event_id'),
            'page_session_id' => $request->input('page_session_id'),
            'trigger' => $request->input('trigger'),
            'visibility_state' => $request->input('visibility_state'),
            'client_ts' => $request->input('client_ts'),
            'received_at' => now(),
            'counted' => $counted,
            'decision_reason' => $reason,
            'user_agent' => $request->userAgent(),
            'url' => $request->input('url'),
        ]);
    }
}
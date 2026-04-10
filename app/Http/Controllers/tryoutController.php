<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Ujian;
use App\Models\Hasil;
use App\Models\Jawaban;
use App\Services\ExamSessionService;
use App\Services\ExamScoringService;
use App\Services\ViolationDecisionService;

class TryoutController extends Controller
{
    public function __construct(
        private ExamSessionService $examSession,
        private ExamScoringService $scoring,
        private ViolationDecisionService $violationDecision
    ) {}

    // ─── JSON API ───

    public function session(Ujian $ujian)
    {
        return response()->json($this->examSession->getSnapshot(Auth::id(), $ujian));
    }

    public function answer(Request $request, Ujian $ujian)
    {
        $request->validate([
            'soal_id' => 'required|exists:soals,id',
            'jawaban' => 'required|in:A,B,C,D',
        ]);

        return response()->json(
            $this->examSession->saveAnswer(Auth::id(), $ujian, $request->soal_id, $request->jawaban)
        );
    }

    public function finish(Request $request, Ujian $ujian)
    {
        return response()->json($this->examSession->finish(Auth::id(), $ujian));
    }

    public function violationEvents(Request $request, Ujian $ujian)
    {
        $userId = Auth::id();
        $hasil = $this->examSession->findOrCreateHasil($userId, $ujian->id);
        return response()->json($this->violationDecision->process($request, $userId, $ujian, $hasil));
    }

    // ─── Legacy Routes (Blade) ───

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
        $hasil = Hasil::where('user_id', Auth::id())
            ->where('ujian_id', $ujian->id)
            ->first();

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
            'ujian', 'soal_list', 'soal', 'index', 'jawaban_user', 'jawaban_all'
        ));
    }

    // Legacy pelanggaran endpoint (kept for backwards compatibility)
    public function pelanggaran(Request $request)
    {
        $userId = Auth::id();
        $ujianId = $request->input('ujian_id');
        $ujian = Ujian::findOrFail($ujianId);
        $hasil = $this->examSession->findOrCreateHasil($userId, $ujianId);
        return response()->json($this->violationDecision->process($request, $userId, $ujian, $hasil));
    }
}

<?php

namespace App\Services;

use App\Models\Ujian;
use App\Models\Hasil;
use App\Models\Jawaban;

class ExamSessionService
{
    public function __construct(
        private ExamScoringService $scoring
    ) {}

    public function getSnapshot(int $userId, Ujian $ujian): array
    {
        $hasil = $this->findHasil($userId, $ujian->id);

        if ($hasil && $hasil->selesai == 1) {
            return ['status' => 'finished', 'result_url' => route('tryout.hasil', $ujian->id)];
        }

        $soal_list = $ujian->soals()->get();
        $jawaban_all = Jawaban::where('user_id', $userId)
            ->where('ujian_id', $ujian->id)
            ->pluck('jawaban', 'soal_id');

        $soals = $soal_list->map(fn($soal) => [
            'id' => $soal->id,
            'pertanyaan' => $soal->pertanyaan,
            'opsi' => [
                'A' => $soal->opsi_a ?? $soal->a,
                'B' => $soal->opsi_b ?? $soal->b,
                'C' => $soal->opsi_c ?? $soal->c,
                'D' => $soal->opsi_d ?? $soal->d,
            ],
            'jawaban' => $jawaban_all[$soal->id] ?? null,
        ]);

        return [
            'status' => 'active',
            'ujian' => [
                'id' => $ujian->id,
                'nama_ujian' => $ujian->nama_ujian,
                'mapel' => $ujian->mapel,
                'kelas' => $ujian->kelas,
                'waktu_selesai' => $ujian->waktu_selesai?->toISOString(),
            ],
            'soals' => $soals,
            'peringatan' => $hasil->peringatan ?? 0,
            'warning_limit' => config('exam.warning_limit'),
        ];
    }

    public function saveAnswer(int $userId, Ujian $ujian, int $soalId, string $jawaban): array
    {
        $hasil = $this->findHasil($userId, $ujian->id);
        if ($hasil && $hasil->selesai == 1) {
            return ['status' => 'finished'];
        }

        Jawaban::updateOrCreate(
            ['user_id' => $userId, 'soal_id' => $soalId, 'ujian_id' => $ujian->id],
            ['jawaban' => $jawaban]
        );

        $jawaban_all = Jawaban::where('user_id', $userId)
            ->where('ujian_id', $ujian->id)
            ->pluck('jawaban', 'soal_id');

        return ['status' => 'saved', 'jawaban_all' => $jawaban_all];
    }

    public function finish(int $userId, Ujian $ujian): array
    {
        $hasil = $this->findHasil($userId, $ujian->id);
        if ($hasil && $hasil->selesai == 1) {
            return ['status' => 'already_finished', 'result_url' => route('tryout.hasil', $ujian->id)];
        }

        $skor = $this->scoring->calculate($userId, $ujian);

        Hasil::updateOrCreate(
            ['user_id' => $userId, 'ujian_id' => $ujian->id],
            ['skor' => $skor, 'selesai' => 1]
        );

        return ['status' => 'finished', 'result_url' => route('tryout.hasil', $ujian->id)];
    }

    public function findOrCreateHasil(int $userId, int $ujianId): Hasil
    {
        $hasil = $this->findHasil($userId, $ujianId);
        if (!$hasil) {
            $hasil = Hasil::create([
                'user_id' => $userId,
                'ujian_id' => $ujianId,
                'skor' => 0,
                'peringatan' => 0,
                'selesai' => 0,
            ]);
        }
        return $hasil;
    }

    public function findHasil(int $userId, int $ujianId): ?Hasil
    {
        return Hasil::where('user_id', $userId)
            ->where('ujian_id', $ujianId)
            ->first();
    }
}

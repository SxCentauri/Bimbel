<?php

namespace App\Services;

use App\Models\Ujian;
use App\Models\Jawaban;

class ExamScoringService
{
    public function calculate(int $userId, Ujian $ujian): int
    {
        $total_soal = $ujian->soals()->count();
        if ($total_soal === 0) return 0;

        $jawaban_benar = 0;
        $jawabans = Jawaban::where('user_id', $userId)
            ->where('ujian_id', $ujian->id)
            ->get();

        foreach ($jawabans as $jawab) {
            $soal = $ujian->soals()->find($jawab->soal_id);
            if ($soal && $jawab->jawaban == ($soal->jawaban_benar ?? $soal->kunci_jawaban)) {
                $jawaban_benar++;
            }
        }

        return (int) round(($jawaban_benar / $total_soal) * 100);
    }
}

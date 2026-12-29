<?php

namespace App\Grading;

use App\Models\RubricCriterion;
use App\Support\SheetDownload;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor rekap nilai ke Excel (.xlsx) dan CSV. Nilai disimpan sebagai angka agar bisa diolah lagi
 * (mis. dipindahkan ke SIAKAD).
 */
final class GradeExporter
{
    /**
     * @return list<list<string|int|float|null>>
     */
    public static function lines(GradeRecap $recap): array
    {
        $session = $recap->session;
        $class = $session->practicumClass;

        $lines = [
            ['Rekap nilai praktikum'],
            ['Mata kuliah', $class->course->code.' '.$class->course->name],
            ['Kelas', $class->name],
            ['Dosen', $class->lecturer->name],
            ['Skenario', $session->scenario->title],
            ['Tanggal sesi', $session->starts_at->translatedFormat('d M Y')],
            ['Rubrik', $session->scenario->rubric->name ?? '–'],
            ['Bobot', $recap->criteria->map(fn (RubricCriterion $c) => $c->name.' '.'('.GradeRecap::number((float) $c->weight).'%)')->implode('; ') ?: '–'],
            ['Diunduh', now()->translatedFormat('d M Y H:i')],
            [],
            self::header($recap),
        ];

        foreach ($recap->rows as $row) {
            $lines[] = [
                $row['no'],
                $row['nim'],
                $row['name'],
                $row['group'],
                $row['present'] ? 'Hadir' : 'Tidak hadir',
                $row['status'],
                ...array_values($row['scores']),
                $row['rubric_score'],
                $row['adjusted'],
                $row['final'],
                $row['reason'],
            ];
        }

        $lines[] = [];
        $lines[] = ['Dinilai', $recap->stats['graded'].' dari '.$recap->stats['students'].' mahasiswa'];
        $lines[] = ['Rata-rata', $recap->stats['average']];
        $lines[] = ['Tertinggi', $recap->stats['max']];
        $lines[] = ['Terendah', $recap->stats['min']];
        $lines[] = [];
        $lines[] = ['Nilai akhir = Σ (skor ÷ skor maksimal × bobot). Bila ada penyesuaian per anggota, nilai akhir memakai nilai penyesuaian.'];

        return $lines;
    }

    /**
     * @return list<string>
     */
    public static function header(GradeRecap $recap): array
    {
        return [
            'No', 'NIM', 'Nama', 'Kelompok', 'Kehadiran', 'Status',
            ...$recap->criteria->map(fn (RubricCriterion $c) => $c->name.' (skor)')->all(),
            'Nilai rubrik', 'Nilai penyesuaian', 'Nilai akhir', 'Alasan penyesuaian',
        ];
    }

    public static function csv(GradeRecap $recap): StreamedResponse
    {
        return SheetDownload::csv(self::lines($recap), $recap->fileName('csv'));
    }

    public static function xlsx(GradeRecap $recap): BinaryFileResponse
    {
        return SheetDownload::xlsx(['Rekap nilai' => ['lines' => self::lines($recap), 'bold' => [10]]], $recap->fileName('xlsx'));
    }
}

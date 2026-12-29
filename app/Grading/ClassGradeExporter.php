<?php

namespace App\Grading;

use App\Models\Cpmk;
use App\Models\PracticumSession;
use App\Support\SheetDownload;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Ekspor rekap kelas & CPMK (.xlsx dua lembar, .csv satu berkas). Satu sumber dengan layar dan cetak:
 * semua angka dibaca dari `ClassGradeRecap`. Bukan data simulasi, jadi tanpa label simulasi.
 */
final class ClassGradeExporter
{
    /** Baris identitas sebelum tabel; judul kolom tabel pertama ada tepat sesudahnya. */
    private const META_LINES = 8;

    /**
     * Lembar 1: identitas + mahasiswa × sesi + nilai praktikum + rata-rata per CPMK.
     *
     * @return list<list<string|int|float|null>>
     */
    public static function studentLines(ClassGradeRecap $recap): array
    {
        $class = $recap->class;

        $lines = [
            ['Rekap nilai kelas & CPMK'],
            ['Mata kuliah', $class->course->code.' '.$class->course->name],
            ['Kelas', $class->name],
            ['Semester', $class->academicTerm->name ?? '–'],
            ['Dosen', $class->lecturer->name],
            ['Sesi dinilai', $recap->stats['graded_sessions'].' dari '.$recap->stats['sessions'].' sesi'],
            ['Diunduh', now()->translatedFormat('d M Y H:i')],
            [],
            [
                'No', 'NIM', 'Nama',
                ...$recap->sessions->map(fn (PracticumSession $s) => ClassGradeRecap::sessionLabel($s))->all(),
                'Nilai praktikum',
                ...$recap->cpmks->map(fn (Cpmk $c) => 'Rata-rata '.$c->code)->all(),
            ],
        ];

        foreach ($recap->rows as $row) {
            $lines[] = [$row['no'], $row['nim'], $row['name'], ...array_values($row['scores']), $row['practicum'], ...array_values($row['cpmk'])];
        }

        $lines[] = [];
        $lines[] = ['Mahasiswa dinilai', $recap->stats['graded_students'].' dari '.$recap->stats['students']];
        $lines[] = ['Rata-rata kelas', $recap->stats['average']];
        $lines[] = ['Tertinggi', $recap->stats['max']];
        $lines[] = ['Terendah', $recap->stats['min']];
        $lines[] = [];
        $lines[] = ['Nilai praktikum = rata-rata nilai sesi yang sudah dinilai, tanpa bobot. Rata-rata kelas, tertinggi, dan terendah dihitung dari nilai praktikum.'];

        return $lines;
    }

    /**
     * Lembar 2: ringkasan per CPMK.
     *
     * @return list<list<string|int|float|null>>
     */
    public static function cpmkLines(ClassGradeRecap $recap): array
    {
        $lines = [
            ['Rata-rata nilai per CPMK · '.$recap->class->course->code.' kelas '.$recap->class->name],
            ['Kode', 'Deskripsi', 'Sesi terkait', 'Mahasiswa dinilai', 'Pasangan nilai', 'Rata-rata'],
        ];

        foreach ($recap->cpmkRows as $row) {
            $lines[] = [$row['cpmk']->code, $row['cpmk']->description, $row['sessions'], $row['students'], $row['entries'], $row['average']];
        }

        $lines[] = [];
        $lines[] = ['Rata-rata CPMK = rata-rata semua pasangan (mahasiswa, sesi) yang dinilai pada sesi yang skenarionya menautkan CPMK tersebut.'];

        return $lines;
    }

    public static function csv(ClassGradeRecap $recap): StreamedResponse
    {
        return SheetDownload::csv([...self::studentLines($recap), [], ...self::cpmkLines($recap)], $recap->fileName('csv'));
    }

    public static function xlsx(ClassGradeRecap $recap): BinaryFileResponse
    {
        return SheetDownload::xlsx([
            'Nilai mahasiswa' => ['lines' => self::studentLines($recap), 'bold' => [self::META_LINES]],
            'Rata-rata CPMK' => ['lines' => self::cpmkLines($recap), 'bold' => [1]],
        ], $recap->fileName('xlsx'));
    }
}

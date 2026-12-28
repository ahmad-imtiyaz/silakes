<?php

namespace App\Simulation\Imports;

use App\Enums\ImportErrorKind;
use App\Models\SimWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Carbon\CarbonImmutable;

/**
 * Berkas latihan impor U-03 (templat Kunjungan). SEMUA FIKTIF dan isinya tetap, sehingga dosen bisa
 * menyusun kunci jawaban yang sama di setiap sesi. Pasien memakai No. RM paket RSU Sehat Bersama
 * (SIM-000012 sengaja tidak dipakai karena menjadi jebakan JKN tidak aktif di U-01).
 *
 * Periode = bulan sebelum workspace diisi ("rekap bulan lalu"). Baris 1 berkas = label simulasi,
 * baris 2 = judul kolom, data mulai baris 3.
 *
 * - basic: bukti praktik dokumen Bu Arum. 20 baris, 1 tanggal keliru + 1 kode tidak valid
 *   → 18 diterima, 2 gagal → setelah koreksi 20 dipakai.
 * - complete: 30 baris berisi ketujuh jenis kesalahan (termasuk 1 baris dobel yang dibuang)
 *   → 23 diterima, 7 gagal → 6 dikoreksi + 1 dibuang = 29 dipakai.
 *
 * @phpstan-type AnswerRow array{row: int, kind: string, column: string, wrong: string, fix: string, action: string}
 */
final class PracticeFiles
{
    public const BASIC = 'basic';

    public const COMPLETE = 'complete';

    public const FIRST_DATA_ROW = 3;

    /** Posisi data (mulai 1) baris dobel di berkas lengkap: salinan persis baris sebelumnya. */
    private const COMPLETE_DUPLICATE_POSITION = 8;

    /**
     * Kunjungan bersih: [no. pasien (urutan di paket), kode unit, diagnosis, tanggal, jam daftar,
     * menit tunggu]. Menit tunggu null = waktu dilayani tidak tercatat (kolom ini boleh kosong).
     */
    private const VISITS = [
        [1, 'POLI-UMUM', 'J06.9', 2, '08:10', 20],
        [10, 'POLI-PD', 'I10', 2, '08:25', 35],
        [9, 'POLI-ANAK', 'J06.9', 3, '09:00', 15],
        [2, 'POLI-UMUM', 'K29.7', 3, '09:20', 25],
        [4, 'POLI-PD', 'E11.9', 4, '08:05', 40],
        [13, 'POLI-ANAK', 'A09', 5, '10:15', 10],
        [5, 'IGD', 'A09', 6, '21:40', null],
        [14, 'POLI-PD', 'I10', 7, '08:30', 30],
        [3, 'POLI-UMUM', 'R50.9', 8, '08:45', 20],
        [16, 'POLI-ANAK', 'R50.9', 9, '09:10', 15],
        [6, 'POLI-UMUM', 'M54.5', 10, '10:00', 25],
        [8, 'POLI-PD', 'E11.9', 11, '08:20', 45],
        [17, 'POLI-UMUM', 'J06.9', 12, '09:35', 20],
        [11, 'POLI-UMUM', 'Z00.0', 13, '08:15', 10],
        [18, 'IGD', 'J18.9', 14, '23:50', 15], // dilayani lewat tengah malam: beda hari tetap benar
        [19, 'POLI-UMUM', 'K29.7', 15, '08:40', 30],
        [15, 'POLI-UMUM', 'J06.9', 16, '09:05', null],
        [20, 'IGD', 'A91', 18, '19:30', 10],
        [7, 'POLI-UMUM', 'R50.9', 20, '08:50', 25],
        [1, 'POLI-UMUM', 'J06.9', 22, '08:30', 15],
        [10, 'POLI-PD', 'I10', 23, '08:15', 35],
        [9, 'POLI-ANAK', 'A09', 23, '09:30', 20],
        [2, 'IGD', 'A09', 24, '20:10', 5],
        [4, 'POLI-PD', 'I10', 24, '08:40', 30],
        [6, 'POLI-UMUM', 'J06.9', 25, '10:20', 15],
        [14, 'POLI-PD', 'E11.9', 25, '08:10', 40],
        [16, 'POLI-ANAK', 'J06.9', 26, '09:15', 10],
        [3, 'POLI-UMUM', 'K29.7', 26, '08:35', 25],
        [17, 'POLI-UMUM', 'M54.5', 27, '09:00', 20],
    ];

    /**
     * @return array<string, string>
     */
    public static function titles(): array
    {
        return [
            self::BASIC => 'Latihan dasar (20 baris)',
            self::COMPLETE => 'Latihan lengkap (30 baris)',
        ];
    }

    public static function exists(string $file): bool
    {
        return array_key_exists($file, self::titles());
    }

    /**
     * Berkas latihan tersedia bila paket data workspace menyediakannya.
     */
    public static function available(SimWorkspace $workspace): bool
    {
        return $workspace->seeded_at !== null
            && ($workspace->session->scenario->dataset->payload['import_practice'] ?? false) === true;
    }

    /**
     * Periode laporan berkas latihan: satu bulan penuh sebelum workspace diisi.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function period(SimWorkspace $workspace): array
    {
        $start = CarbonImmutable::instance($workspace->seeded_at ?? now())->subMonthNoOverflow()->startOfMonth();

        return [$start, $start->endOfMonth()->startOfDay()];
    }

    public static function fileName(string $file, CarbonImmutable $periodStart): string
    {
        return 'latihan-impor-'.($file === self::BASIC ? 'dasar' : 'lengkap').'-'.$periodStart->format('Y-m');
    }

    /**
     * Baris berkas latihan (kunci kolom templat Kunjungan), sudah berisi kesalahan yang ditanam.
     *
     * @return list<array<string, string>>
     */
    public static function rows(string $file, CarbonImmutable $periodStart): array
    {
        $rows = self::cleanRows($file, $periodStart);

        foreach (self::plantedErrors($file, $periodStart) as $position => $change) {
            $rows[$position - 1] = [...$rows[$position - 1], ...$change['values']];
        }

        return $rows;
    }

    /**
     * Baris yang benar (setelah semua koreksi dan tanpa baris dobel). Dipakai test dan kunci jawaban.
     *
     * @return list<array<string, string>>
     */
    public static function expectedRows(string $file, CarbonImmutable $periodStart): array
    {
        $rows = self::cleanRows($file, $periodStart);

        if ($file === self::COMPLETE) {
            unset($rows[self::COMPLETE_DUPLICATE_POSITION - 1]);
        }

        return array_values($rows);
    }

    /**
     * Kunci jawaban untuk dosen: baris mana yang salah dan bagaimana membetulkannya.
     *
     * @return list<AnswerRow>
     */
    public static function answerKey(string $file, CarbonImmutable $periodStart): array
    {
        $clean = self::cleanRows($file, $periodStart);
        $key = [];

        foreach (self::plantedErrors($file, $periodStart) as $position => $change) {
            $column = $change['column'];
            $key[] = [
                'row' => $position + self::FIRST_DATA_ROW - 1,
                'kind' => $change['kind']->value,
                'column' => $column,
                'wrong' => $change['values'][$column],
                'fix' => $change['fix'] ?? ($clean[$position - 1][$column] ?? ''),
                'action' => $change['kind'] === ImportErrorKind::Duplicate ? 'exclude' : 'correct',
            ];
        }

        return $key;
    }

    /**
     * @return list<array<string, string>>
     */
    private static function cleanRows(string $file, CarbonImmutable $periodStart): array
    {
        $patients = RsuSehatBersamaDataset::payload()['patients'];
        $visits = $file === self::BASIC ? array_slice(self::VISITS, 0, 20) : self::VISITS;
        $offset = $file === self::BASIC ? 0 : 100;
        $prefix = 'RJ-'.$periodStart->format('ym').'-';
        $rows = [];

        foreach ($visits as $index => [$patient, $unit, $diagnosis, $day, $time, $wait]) {
            $person = $patients[$patient - 1];
            $registered = $periodStart->setDay($day)->setTimeFromTimeString($time);

            $rows[] = [
                'no_kunjungan' => $prefix.str_pad((string) ($index + 1 + $offset), 3, '0', STR_PAD_LEFT),
                'no_rm' => (string) $person['rm_number'],
                'nama_pasien' => (string) $person['name'],
                'waktu_daftar' => ImportDateTime::format($registered),
                'waktu_dilayani' => $wait !== null ? ImportDateTime::format($registered->addMinutes($wait)) : '',
                'kode_unit' => $unit,
                'kode_penjamin' => (string) $person['payer'],
                'kode_diagnosis' => $diagnosis,
            ];
        }

        if ($file === self::COMPLETE) {
            // Baris dobel: salinan persis kunjungan sebelumnya (tercatat dua kali).
            array_splice($rows, self::COMPLETE_DUPLICATE_POSITION - 1, 0, [$rows[self::COMPLETE_DUPLICATE_POSITION - 2]]);
        }

        return $rows;
    }

    /**
     * Kesalahan yang ditanam, per posisi data (mulai 1).
     *
     * @return array<int, array{kind: ImportErrorKind, column: string, values: array<string, string>, fix?: string}>
     */
    private static function plantedErrors(string $file, CarbonImmutable $periodStart): array
    {
        $clean = self::cleanRows($file, $periodStart);
        $at = fn (int $position, string $column): string => $clean[$position - 1][$column];
        // Tahun salah ketik (tahun berikutnya). Kunjungan ini memang tanpa waktu dilayani, jadi hanya satu kesalahan.
        $wrongYear = fn (int $position): array => [
            'waktu_daftar' => str_replace('/'.$periodStart->format('Y').' ', '/'.$periodStart->addYear()->format('Y').' ', $at($position, 'waktu_daftar')),
        ];

        if ($file === self::BASIC) {
            return [
                7 => ['kind' => ImportErrorKind::OutOfPeriod, 'column' => 'waktu_daftar', 'values' => $wrongYear(7)],
                13 => ['kind' => ImportErrorKind::InvalidCode, 'column' => 'kode_diagnosis', 'values' => ['kode_diagnosis' => 'J069']],
            ];
        }

        $served22 = ImportDateTime::parse($at(22, 'waktu_dilayani'));
        $registered14 = ImportDateTime::parse($at(14, 'waktu_daftar'));

        return [
            4 => ['kind' => ImportErrorKind::Empty, 'column' => 'kode_penjamin', 'values' => ['kode_penjamin' => '']],
            self::COMPLETE_DUPLICATE_POSITION => ['kind' => ImportErrorKind::Duplicate, 'column' => 'no_kunjungan', 'values' => ['no_kunjungan' => $at(self::COMPLETE_DUPLICATE_POSITION, 'no_kunjungan')], 'fix' => 'Buang baris (salinan baris sebelumnya)'],
            11 => ['kind' => ImportErrorKind::InvalidCode, 'column' => 'kode_unit', 'values' => ['kode_unit' => 'POLI ANAK']],
            // Tahun ditulis di depan dengan garis miring: bukan format yang diterima.
            14 => ['kind' => ImportErrorKind::InvalidFormat, 'column' => 'waktu_daftar', 'values' => ['waktu_daftar' => $registered14?->format('Y/m/d H:i') ?? '']],
            18 => ['kind' => ImportErrorKind::OutOfPeriod, 'column' => 'waktu_daftar', 'values' => $wrongYear(18)],
            // Tanggal dilayani mundur satu hari: lebih awal dari tanggal daftar.
            22 => ['kind' => ImportErrorKind::DateOrder, 'column' => 'waktu_dilayani', 'values' => ['waktu_dilayani' => $served22?->subDay()->format(ImportDateTime::FORMAT) ?? '']],
            // Salah ketik No. RM Nur Hidayat (SIM-000014); nama pasien membantu menelusuri.
            27 => ['kind' => ImportErrorKind::BrokenRelation, 'column' => 'no_rm', 'values' => ['no_rm' => 'SIM-000104']],
        ];
    }
}

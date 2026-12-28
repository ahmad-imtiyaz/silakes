<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis laporan U-03.
 */
enum ReportType: string
{
    use HasOptions;

    case Visits = 'visits';
    case WaitTime = 'wait_time';
    case BedIndicators = 'bed_indicators';
    case TopDiagnoses = 'top_diagnoses';
    case Revenue = 'revenue';
    case RecordCompleteness = 'record_completeness';
    case ProgramCoverage = 'program_coverage';

    public function label(): string
    {
        return match ($this) {
            self::Visits => 'Kunjungan',
            self::WaitTime => 'Waktu tunggu',
            self::BedIndicators => 'Indikator tempat tidur (BOR/ALOS/BTO/TOI)',
            self::TopDiagnoses => '10 besar diagnosis',
            self::Revenue => 'Pendapatan',
            self::RecordCompleteness => 'Kelengkapan RME',
            self::ProgramCoverage => 'Cakupan program (U-06)',
        };
    }

    /** Penjelasan singkat untuk pemilih jenis laporan. */
    public function description(): string
    {
        return match ($this) {
            self::Visits => 'Jumlah kunjungan per unit: pasien baru, pasien lama, dan yang dirawat inap.',
            self::WaitTime => 'Median, rata-rata, dan waktu tunggu terlama per poli/IGD.',
            self::BedIndicators => 'BOR, ALOS, BTO, dan TOI beserta angka dasarnya.',
            self::TopDiagnoses => 'Diagnosis utama terbanyak dari RME final.',
            self::Revenue => 'Penerimaan kasir per penjamin dan cara bayar, termasuk koreksi.',
            self::RecordCompleteness => 'Kelengkapan RME saat cek pertama dan persentase RME final per unit.',
            self::ProgramCoverage => 'Laporan bulanan cakupan satu indikator program Puskesmas: pembilang, penyebut, cakupan, target, dan selisih per desa + gabungan.',
        };
    }

    /**
     * Indikator di kamus (IndicatorCatalog) yang dipakai laporan ini.
     *
     * @return list<string>
     */
    public function indicators(): array
    {
        return match ($this) {
            self::Visits => ['visits', 'new_patients'],
            self::WaitTime => ['median_wait'],
            self::BedIndicators => ['bor', 'alos', 'bto', 'toi'],
            self::TopDiagnoses => ['top_diagnoses'],
            self::Revenue => ['revenue'],
            self::RecordCompleteness => ['record_first_pass', 'record_final'],
            self::ProgramCoverage => ['program_coverage'],
        };
    }

    /**
     * Bisa dihitung dari data impor kunjungan (U-03)? Berkas impor hanya memuat kunjungan, waktu,
     * unit, penjamin, dan diagnosis; tidak memuat tempat tidur, pembayaran, atau RME.
     */
    public function supportsImport(): bool
    {
        return in_array($this, [self::Visits, self::WaitTime, self::TopDiagnoses], true);
    }

    /** Penjelasan singkat bila dihitung dari data impor (isi tabelnya berbeda dari transaksi aplikasi). */
    public function importDescription(): string
    {
        return match ($this) {
            self::Visits => 'Jumlah kunjungan per unit, ringkasan per penjamin dan jenis kelamin, dari baris impor yang dipakai.',
            self::WaitTime => 'Median, rata-rata, dan waktu tunggu terlama per poli/IGD dari baris impor yang punya waktu dilayani.',
            self::TopDiagnoses => 'Kode diagnosis terbanyak dari baris impor yang dipakai.',
            default => $this->description(),
        };
    }

    public const IMPORT_UNSUPPORTED = 'Data impor kunjungan tidak memuat tempat tidur, pembayaran, atau RME, jadi rekap ini hanya bisa dihitung dari transaksi aplikasi.';

    /** Apakah saringan unit & penjamin berlaku untuk laporan ini. */
    public function usesUnitAndPayerFilters(): bool
    {
        return $this !== self::BedIndicators && $this !== self::ProgramCoverage;
    }

    /**
     * Jenis laporan yang tersedia menurut jenis fasilitas ruang: indikator tempat tidur hanya di rumah sakit,
     * cakupan program hanya di Puskesmas (docs/erd/14-u06-puskesmas.md).
     */
    public function availableAt(bool $puskesmas): bool
    {
        return match ($this) {
            self::BedIndicators => ! $puskesmas,
            self::ProgramCoverage => $puskesmas,
            default => true,
        };
    }

    /**
     * @return list<self>
     */
    public static function forFacility(bool $puskesmas): array
    {
        return array_values(array_filter(self::cases(), fn (self $type) => $type->availableAt($puskesmas)));
    }
}

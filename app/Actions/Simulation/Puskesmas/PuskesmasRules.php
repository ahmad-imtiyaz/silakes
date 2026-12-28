<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimNetworkUnit;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimRegion;

/**
 * Aturan bersama action Puskesmas U-06. Perapian teks, tanggal, dan angka memakai HrRules
 * (aturan umum yang sama dengan modul SDM).
 */
final class PuskesmasRules
{
    /**
     * Fasilitas ruang simulasi; tindakan U-06 hanya ada di ruang Puskesmas (paket Puskesmas Sukamaju).
     */
    public static function facility(): SimFacility
    {
        $facility = SimFacility::query()->orderBy('id')->first();

        if ($facility === null || ! $facility->isPuskesmas()) {
            throw new BusinessRuleException('Menu Puskesmas hanya tersedia di ruang simulasi Puskesmas. Minta dosen memakai paket data Puskesmas pada skenario.');
        }

        return $facility;
    }

    /** Kode data induk (huruf besar, angka, tanda hubung), mis. DS-A, PSY-A1, PRG-01. */
    public static function code(mixed $value, string $label, string $example): string
    {
        $code = mb_strtoupper(trim((string) $value));

        if (preg_match('/^[A-Z0-9][A-Z0-9-]{1,19}$/', $code) !== 1) {
            throw new BusinessRuleException("Kode {$label} 2–20 karakter: huruf, angka, atau tanda hubung (mis. {$example}).");
        }

        return $code;
    }

    /** Bilangan bulat ≥ 0; kosong = null bila boleh kosong. */
    public static function count(mixed $value, string $label, bool $required = false, int $max = 10_000_000): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            if ($required) {
                throw new BusinessRuleException("Isi {$label}.");
            }

            return null;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 0 || (int) $value > $max) {
            throw new BusinessRuleException("{$label} harus bilangan bulat 0 sampai ".number_format($max, 0, ',', '.').'.');
        }

        return (int) $value;
    }

    /** Pegawai fiktif yang aktif (penanggung jawab, pelaksana); kosong = null. */
    public static function employee(mixed $id, string $label): ?SimEmployee
    {
        if ($id === null || (int) $id === 0) {
            return null;
        }

        $employee = SimEmployee::query()->find((int) $id);

        if ($employee === null || ! $employee->is_active) {
            throw new BusinessRuleException("Pilih {$label} dari pegawai yang aktif.");
        }

        return $employee;
    }

    /** Jenis kegiatan harus salah satu jenis kegiatan program. */
    public static function activityKind(SimProgram $program, mixed $kind): string
    {
        $kind = trim((string) $kind);

        if (! in_array($kind, array_column($program->activity_kinds, 'code'), true)) {
            throw new BusinessRuleException('Pilih jenis kegiatan dari daftar jenis kegiatan program.');
        }

        return $kind;
    }

    /** Desa di dalam wilayah program (kosong = semua desa wilayah kerja); kosong = null bila boleh kosong. */
    public static function programRegion(SimProgram $program, mixed $id, bool $required = false): ?SimRegion
    {
        if ($id === null || (int) $id === 0) {
            if ($required) {
                throw new BusinessRuleException('Pilih desa/kelurahan.');
            }

            return null;
        }

        $region = SimRegion::query()->find((int) $id) ?? throw new BusinessRuleException('Desa/kelurahan tidak ditemukan.');

        if ($program->regionIds() !== [] && ! in_array($region->id, $program->regionIds(), true)) {
            throw new BusinessRuleException("{$region->name} berada di luar wilayah program {$program->code}.");
        }

        return $region;
    }

    /** Jejaring (Posyandu, Pustu, Poskesdes) yang aktif dan berada di desa yang dipilih; kosong = null. */
    public static function network(mixed $id, ?SimRegion $region): ?SimNetworkUnit
    {
        if ($id === null || (int) $id === 0) {
            return null;
        }

        $network = SimNetworkUnit::query()->find((int) $id);

        if ($network === null || $region === null || $network->sim_region_id !== $region->id) {
            throw new BusinessRuleException('Jejaring harus berada di desa yang dipilih.');
        }

        if (! $network->is_active) {
            throw new BusinessRuleException("{$network->name} tidak aktif.");
        }

        return $network;
    }

    /** Rupiah fiktif ≥ 0; kosong = 0. */
    public static function money(mixed $value, string $label): float
    {
        if ($value === null || trim((string) $value) === '') {
            return 0.0;
        }

        // Angka tulisan Indonesia (1.200.000 atau 1.200.000,50) dirapikan dulu: titik = ribuan, koma = desimal.
        if (is_string($value)) {
            $value = trim($value);
            $value = preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $value) === 1
                ? str_replace(['.', ','], ['', '.'], $value)
                : str_replace(',', '.', $value);
        }

        return round(HrRules::number($value, $label, 0, 1_000_000_000_000), 2);
    }
}

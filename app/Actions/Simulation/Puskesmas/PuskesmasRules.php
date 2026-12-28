<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;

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
}

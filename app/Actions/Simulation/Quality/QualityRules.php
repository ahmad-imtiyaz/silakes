<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimQualityUnit;
use BackedEnum;

/**
 * Aturan bersama action Mutu U-04. Menu mutu hanya ada di ruang rumah sakit (master Bu Arum berjudul
 * "Indikator Mutu RS per Unit", rancangan 21 tafsiran 1).
 */
final class QualityRules
{
    public static function facility(): SimFacility
    {
        $facility = SimFacility::query()->orderBy('id')->first();

        if ($facility === null || $facility->isPuskesmas()) {
            throw new BusinessRuleException('Menu Mutu hanya tersedia di ruang simulasi rumah sakit.');
        }

        return $facility;
    }

    /** Angka pembilang/penyebut: ≥ 0, paling banyak dua desimal; koma desimal diterima. Kosong = null. */
    public static function amount(mixed $value, string $label): ?float
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $text = str_replace([' ', ','], ['', '.'], trim((string) $value));

        if (! is_numeric($text) || (float) $text < 0 || (float) $text > 10_000_000) {
            throw new BusinessRuleException("{$label} harus angka 0 atau lebih.");
        }

        if (round((float) $text, 2) !== (float) $text) {
            throw new BusinessRuleException("{$label} paling banyak dua angka di belakang koma.");
        }

        return (float) $text;
    }

    public static function unit(mixed $id): SimQualityUnit
    {
        return SimQualityUnit::query()->find((int) $id) ?? throw new BusinessRuleException('Pilih unit sumber pengukuran.');
    }

    /** Pegawai fiktif yang aktif (penanggung jawab); kosong = null. */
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

    /** Teks wajib dengan panjang minimal (karakter). */
    public static function required(mixed $value, string $label, int $min = 5, int $max = 3000): string
    {
        $text = HrRules::text($value, $max);

        if ($text === null || mb_strlen($text) < $min) {
            throw new BusinessRuleException($min > 1 ? "Isi {$label} (minimal {$min} karakter)." : "Isi {$label}.");
        }

        return $text;
    }

    /**
     * Pilihan enum wajib.
     *
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T
     */
    public static function option(string $enum, mixed $value, string $label): BackedEnum
    {
        return $enum::tryFrom((string) $value) ?? throw new BusinessRuleException("Pilih {$label}.");
    }

    public static function qualityUnit(mixed $id, string $label): SimQualityUnit
    {
        return SimQualityUnit::query()->find((int) $id) ?? throw new BusinessRuleException("Pilih {$label}.");
    }

    /** Skor bilangan bulat dalam batas (skala matriks / FMEA). */
    public static function score(mixed $value, string $label, int $min, int $max): int
    {
        if (! is_numeric($value) || (int) $value != $value || (int) $value < $min || (int) $value > $max) {
            throw new BusinessRuleException("Pilih {$label} {$min}–{$max}.");
        }

        return (int) $value;
    }
}

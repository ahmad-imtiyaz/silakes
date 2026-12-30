<?php

namespace App\Actions\Simulation\Quality;

use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimQualityUnit;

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
}

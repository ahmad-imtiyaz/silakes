<?php

namespace App\Grading;

use App\Enums\SimRole;
use App\Models\Scenario;

/**
 * Saringan kunci jawaban menurut skenario (rancangan 17 bagian A, keputusan user 29 Des 2026):
 *
 * 1. baris tampil bila unit utamanya (U-05A/B/C dihitung U-05) termasuk unit skenario;
 * 2. bila skenario memilih peran simulasi untuk unit itu, salah satu peran pelaku baris harus ada di antaranya;
 * 3. bila skenario tidak memilih peran apa pun untuk unit itu, semua baris unit itu tampil;
 * 4. kode yang tidak dikenal (jebakan baru) disaring menurut unitnya saja.
 *
 * Skenario tanpa unit (data lama/uji) tidak menyaring apa pun.
 */
final class AnswerKeyScope
{
    /**
     * @param  list<string>  $units  kode unit skenario (U-01 … U-06)
     * @param  array<string, list<string>>  $rolesByUnit  kode unit => slug peran skenario untuk unit itu
     */
    public function __construct(private array $units, private array $rolesByUnit) {}

    public static function for(Scenario $scenario): self
    {
        $scenario->loadMissing(['units', 'roleTemplates']);

        $rolesByUnit = [];
        foreach ($scenario->roleTemplates as $template) {
            $role = $template->sim_role;
            $rolesByUnit[$role->unitCode()][] = $role->value;
        }

        return new self($scenario->units->pluck('code')->values()->all(), $rolesByUnit);
    }

    /**
     * @param  array{key?: string, unit: string}  $row
     */
    public function includes(array $row): bool
    {
        if ($this->units === []) {
            return true;
        }

        $unit = AnswerKeyCatalog::mainUnit($row['unit']);
        if (! in_array($unit, $this->units, true)) {
            return false;
        }

        $scenarioRoles = $this->rolesByUnit[$unit] ?? [];
        $rowRoles = array_map(fn (SimRole $role) => $role->value, AnswerKeyCatalog::roles((string) ($row['key'] ?? '')));

        return $scenarioRoles === [] || $rowRoles === [] || array_intersect($scenarioRoles, $rowRoles) !== [];
    }

    /**
     * @template T of array{key?: string, unit: string}
     *
     * @param  list<T>  $rows
     * @return array{0: list<T>, 1: list<T>} [dalam skenario, di luar skenario]
     */
    public function split(array $rows): array
    {
        $in = [];
        $out = [];
        foreach ($rows as $row) {
            if ($this->includes($row)) {
                $in[] = $row;
            } else {
                $out[] = $row;
            }
        }

        return [$in, $out];
    }
}

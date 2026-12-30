<?php

namespace App\Scenarios;

use App\Enums\SimRole;

final class ScenarioOptions
{
    /**
     * Unit yang modul simulasinya sudah tersedia (U-04 dibuka 30 Des 2026, Langkah 27).
     */
    public const UNIT_CODES = ['U-01', 'U-02', 'U-03', 'U-04', 'U-05', 'U-06'];

    /**
     * Peran simulasi dikelompokkan per unit, untuk pilihan di wizard.
     *
     * @return array<string, list<SimRole>>
     */
    public static function rolesByUnit(): array
    {
        $groups = [];
        foreach (SimRole::cases() as $role) {
            $groups[$role->unitCode()][] = $role;
        }
        ksort($groups);

        return $groups;
    }
}

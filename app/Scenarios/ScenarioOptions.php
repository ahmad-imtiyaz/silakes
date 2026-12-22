<?php

namespace App\Scenarios;

use App\Enums\SimRole;

final class ScenarioOptions
{
    /**
     * Unit yang modul simulasinya sudah tersedia. U-04 ditunda (menunggu konfirmasi mitra),
     * U-06 menyusul di Tahap 2.
     */
    public const UNIT_CODES = ['U-01', 'U-02', 'U-03', 'U-05'];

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

<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimOrientation;
use App\Simulation\SimContext;

/**
 * Aturan bersama orientasi (rancangan 19 B): kegiatan umum dikerjakan Bagian SDM, sedangkan pendamping,
 * kegiatan unit, dan evaluasi akhir oleh Kepala Unit. Keduanya memegang izin manage_orientation, jadi
 * pembagiannya dibaca dari peran yang sedang aktif.
 */
final class OrientationRules
{
    public static function requireRole(SimContext $sim, SimRole $role, string $task): void
    {
        $sim->authorize(SimAbility::ManageOrientation);

        if ($sim->current->role() !== $role) {
            throw new BusinessRuleException(ucfirst($task)." dikerjakan oleh {$role->label()}. Ganti peran \"Bertugas sebagai\" ke {$role->label()}.");
        }
    }

    public static function requireInProgress(SimOrientation $orientation): void
    {
        if (! $orientation->isInProgress()) {
            throw new BusinessRuleException("Orientasi {$orientation->orientation_number} sudah selesai.");
        }
    }
}

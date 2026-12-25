<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Models\InventoryItem;
use App\Models\User;

/**
 * Inventaris alat (AGENT.md §4.1): laboran mengelola, Kepala Lab melihat. Kartu alat (hasil pindai QR)
 * boleh dibuka semua pengguna yang sudah masuk agar bisa melaporkan kerusakan.
 */
class InventoryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Laboran->value, AppRole::KepalaLab->value]);
    }

    public function view(User $user, InventoryItem $item): bool
    {
        return true;
    }

    public function manage(User $user): bool
    {
        return $user->hasRole(AppRole::Laboran->value);
    }
}

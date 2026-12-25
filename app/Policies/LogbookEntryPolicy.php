<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Models\LogbookEntry;
use App\Models\User;

/**
 * Logbook lab (Lampiran 3): laboran mengelola dan memaraf; Kepala Lab melihat semua; dosen melihat
 * logbook sesi yang ia ampu.
 */
class LogbookEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Laboran->value, AppRole::KepalaLab->value, AppRole::Dosen->value]);
    }

    public function manage(User $user): bool
    {
        return $user->hasRole(AppRole::Laboran->value);
    }

    public function update(User $user, LogbookEntry $entry): bool
    {
        return $this->manage($user) && ! $entry->isSigned();
    }

    public function sign(User $user, LogbookEntry $entry): bool
    {
        return $this->update($user, $entry);
    }
}

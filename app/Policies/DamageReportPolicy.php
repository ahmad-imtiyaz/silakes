<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Models\DamageReport;
use App\Models\User;

/**
 * Laporan kerusakan (AGENT.md §4.1): semua peran boleh melapor; laboran menangani; Kepala Lab melihat.
 */
class DamageReportPolicy
{
    public function create(User $user): bool
    {
        return $user->hasAnyRole(AppRole::values());
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Laboran->value, AppRole::KepalaLab->value]);
    }

    public function view(User $user, DamageReport $report): bool
    {
        return $report->reporter_id === $user->id || $this->viewAny($user);
    }

    public function handle(User $user, ?DamageReport $report = null): bool
    {
        return $user->hasRole(AppRole::Laboran->value) && ($report === null || $report->status->isOpen());
    }
}

<?php

namespace App\Actions\Classes;

use App\Exceptions\BusinessRuleException;
use App\Models\PracticumGroup;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus kelompok yang belum pernah dipakai sesi. Anggotanya menjadi "belum berkelompok".
 */
class DeleteGroup
{
    public function handle(PracticumGroup $group, User $by): void
    {
        $class = $group->practicumClass;
        Gate::forUser($by)->authorize('manage', $class);

        if ($group->workspaces()->exists()) {
            throw new BusinessRuleException("{$group->name} sudah dipakai di sesi praktikum, jadi tidak bisa dihapus agar nilainya tetap utuh. Kosongkan anggotanya saja: kelompok kosong tidak ikut sesi berikutnya.");
        }

        activity('app')->event('group_deleted')->causedBy($by)->performedOn($class)
            ->withProperties(['group_id' => $group->id])
            ->log("Kelompok dihapus: {$group->name}");

        $group->delete();
    }
}

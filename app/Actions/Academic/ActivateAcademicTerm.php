<?php

namespace App\Actions\Academic;

use App\Models\AcademicTerm;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menjadikan satu semester sebagai semester aktif (tampil di topbar dan menjadi saringan bawaan).
 * Hanya satu semester yang aktif.
 */
class ActivateAcademicTerm
{
    public function handle(AcademicTerm $term, User $by): void
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        if ($term->is_active) {
            return;
        }

        DB::transaction(function () use ($term, $by) {
            AcademicTerm::query()->where('is_active', true)->update(['is_active' => false]);
            $term->update(['is_active' => true]);

            activity('app')->event('term_activated')->causedBy($by)->performedOn($term)->log("Semester aktif diganti menjadi {$term->name}");
        });
    }
}

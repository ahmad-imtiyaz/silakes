<?php

namespace App\Actions\Academic;

use App\Exceptions\BusinessRuleException;
use App\Models\AcademicTerm;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus semester yang tidak aktif dan belum punya kelas.
 */
class DeleteAcademicTerm
{
    public function handle(AcademicTerm $term, User $by): void
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        if ($term->is_active) {
            throw new BusinessRuleException('Semester aktif tidak bisa dihapus. Aktifkan semester lain dulu.');
        }

        $classes = $term->practicumClasses()->withTrashed()->count();
        if ($classes > 0) {
            throw new BusinessRuleException("{$term->name} sudah dipakai {$classes} kelas, jadi tidak bisa dihapus.");
        }

        activity('app')->event('term_deleted')->causedBy($by)->performedOn($term)->log("Semester dihapus: {$term->name}");

        $term->delete();
    }
}

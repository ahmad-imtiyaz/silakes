<?php

namespace App\Actions\Classes;

use App\Exceptions\BusinessRuleException;
use App\Models\PracticumClass;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus kelas yang belum pernah dipakai sesi praktikum.
 */
class DeletePracticumClass
{
    public function handle(PracticumClass $class, User $by): void
    {
        Gate::forUser($by)->authorize('manage', $class);

        if ($class->sessions()->exists()) {
            throw new BusinessRuleException('Kelas ini sudah punya sesi praktikum, jadi tidak bisa dihapus agar riwayat dan nilainya tetap utuh.');
        }

        $class->loadMissing('course');

        activity('app')->event('class_deleted')->causedBy($by)->performedOn($class)
            ->log("Kelas dihapus: {$class->course->code} {$class->name}");

        $class->delete();
    }
}

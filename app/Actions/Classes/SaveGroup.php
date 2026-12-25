<?php

namespace App\Actions\Classes;

use App\Exceptions\BusinessRuleException;
use App\Models\PracticumClass;
use App\Models\PracticumGroup;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Membuat atau mengganti nama kelompok di dalam kelas.
 */
class SaveGroup
{
    public const MAX_GROUPS = 30;

    public function handle(PracticumClass $class, string $name, ?PracticumGroup $group, User $by): PracticumGroup
    {
        Gate::forUser($by)->authorize('manage', $class);

        if ($group !== null && $group->practicum_class_id !== $class->id) {
            throw new BusinessRuleException('Kelompok ini bukan bagian dari kelas tersebut.');
        }

        $name = trim($name);
        Validator::make(['name' => $name], ['name' => ['required', 'string', 'max:50']], [], ['name' => 'nama kelompok'])->validate();

        $taken = $class->groups()->where('name', $name)->when($group !== null, fn ($q) => $q->whereKeyNot($group->id))->exists();
        if ($taken) {
            throw new BusinessRuleException("Nama \"{$name}\" sudah dipakai kelompok lain di kelas ini.");
        }

        if ($group === null) {
            if ($class->groups()->count() >= self::MAX_GROUPS) {
                throw new BusinessRuleException('Satu kelas paling banyak '.self::MAX_GROUPS.' kelompok.');
            }

            $group = $class->groups()->create(['name' => $name]);
            $event = 'group_created';
        } else {
            $group->update(['name' => $name]);
            $event = 'group_renamed';
        }

        activity('app')->event($event)->causedBy($by)->performedOn($class)
            ->withProperties(['group_id' => $group->id])
            ->log(($event === 'group_created' ? 'Kelompok dibuat: ' : 'Kelompok diganti nama: ').$name);

        return $group;
    }
}

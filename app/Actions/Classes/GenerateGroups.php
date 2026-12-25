<?php

namespace App\Actions\Classes;

use App\Exceptions\BusinessRuleException;
use App\Models\PracticumClass;
use App\Models\PracticumGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Membagi seluruh mahasiswa kelas ke kelompok berukuran hampir sama ("Kelompok 1", "Kelompok 2", ...).
 *
 * Susunan lama diganti. Kelompok yang sudah dipakai sesi tidak dihapus (nilainya harus tetap utuh),
 * tetapi dikosongkan atau dipakai ulang namanya; kelompok kosong tidak ikut sesi berikutnya.
 */
class GenerateGroups
{
    public const MIN_SIZE = 2;

    public const MAX_SIZE = 10;

    /**
     * @param  'name'|'random'  $order
     * @return list<PracticumGroup>
     */
    public function handle(PracticumClass $class, int $size, string $order, User $by): array
    {
        Gate::forUser($by)->authorize('manage', $class);

        if ($size < self::MIN_SIZE || $size > self::MAX_SIZE) {
            throw new BusinessRuleException('Ukuran kelompok antara '.self::MIN_SIZE.' sampai '.self::MAX_SIZE.' orang.');
        }

        $students = $class->students()->orderBy('name')->get();
        if ($students->count() < self::MIN_SIZE) {
            throw new BusinessRuleException('Tambahkan minimal '.self::MIN_SIZE.' mahasiswa ke kelas sebelum membagi kelompok.');
        }

        if ($order === 'random') {
            $students = $students->shuffle();
        }

        $count = (int) ceil($students->count() / $size);
        $base = intdiv($students->count(), $count);
        $extra = $students->count() % $count;

        return DB::transaction(function () use ($class, $students, $count, $base, $extra, $size, $order, $by): array {
            $existing = $class->groups()->withCount('workspaces')->get();

            foreach ($existing as $group) {
                $group->members()->detach();
            }
            $existing->where('workspaces_count', 0)->each(fn (PracticumGroup $group) => $group->delete());
            $kept = $existing->where('workspaces_count', '>', 0)->keyBy('name');

            $groups = [];
            $offset = 0;
            for ($i = 1; $i <= $count; $i++) {
                $name = "Kelompok {$i}";
                $group = $kept->get($name) ?? $class->groups()->create(['name' => $name]);
                $take = $base + ($i <= $extra ? 1 : 0);

                $group->members()->sync($students->slice($offset, $take)->pluck('id')->all());
                $offset += $take;
                $groups[] = $group;
            }

            $class->loadMissing('course');
            activity('app')->event('groups_generated')->causedBy($by)->performedOn($class)
                ->withProperties(['size' => $size, 'order' => $order, 'groups' => $count])
                ->log("{$students->count()} mahasiswa {$class->course->code} {$class->name} dibagi menjadi {$count} kelompok");

            return $groups;
        });
    }
}

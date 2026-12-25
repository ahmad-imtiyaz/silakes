<?php

namespace App\Actions\Classes;

use App\Enums\AppRole;
use App\Exceptions\BusinessRuleException;
use App\Models\PracticumClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Menambahkan mahasiswa ke kelas lewat NIM atau email. Bisa satu per satu (dari pencarian) atau
 * banyak sekaligus (daftar NIM yang ditempel dari Excel/SIAKAD).
 */
class AddClassStudents
{
    public const MAX_PER_BATCH = 200;

    /**
     * @param  string|list<string>  $identifiers  NIM/email, dipisah baris baru, koma, titik koma, atau spasi
     * @return array{added: list<string>, already: list<string>, skipped: list<array{value: string, reason: string}>}
     */
    public function handle(PracticumClass $class, string|array $identifiers, User $by): array
    {
        Gate::forUser($by)->authorize('manage', $class);

        $values = collect(is_array($identifiers) ? $identifiers : (preg_split('/[\s,;]+/', $identifiers) ?: []))
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique(fn (string $value) => Str::lower($value))
            ->values();

        if ($values->isEmpty()) {
            throw new BusinessRuleException('Isi minimal satu NIM atau email mahasiswa.');
        }

        if ($values->count() > self::MAX_PER_BATCH) {
            throw new BusinessRuleException('Paling banyak '.self::MAX_PER_BATCH.' mahasiswa sekali tambah. Bagi daftarnya menjadi beberapa bagian.');
        }

        $users = User::query()
            ->with('roles')
            ->where(fn ($q) => $q->whereIn('nim', $values)->orWhereIn('email', $values->map(fn (string $v) => Str::lower($v))))
            ->get();
        $enrolled = $class->students()->pluck('users.id')->all();

        $result = ['added' => [], 'already' => [], 'skipped' => []];
        $toAttach = [];

        foreach ($values as $value) {
            $user = $users->first(fn (User $u) => $u->nim === $value || $u->email === Str::lower($value));

            $reason = match (true) {
                $user === null => 'tidak ditemukan',
                ! $user->hasRole(AppRole::Mahasiswa->value) => 'bukan akun mahasiswa',
                ! $user->is_active => 'akun nonaktif',
                default => null,
            };

            if ($reason !== null) {
                $result['skipped'][] = ['value' => $value, 'reason' => $reason];

                continue;
            }

            /** @var User $user */
            if (in_array($user->id, $enrolled, true) || in_array($user->id, $toAttach, true)) {
                $result['already'][] = $user->name;

                continue;
            }

            $toAttach[] = $user->id;
            $result['added'][] = $user->name;
        }

        if ($toAttach !== []) {
            DB::transaction(function () use ($class, $toAttach, $by) {
                $class->students()->attach($toAttach);
                $class->loadMissing('course');

                activity('app')->event('class_students_added')->causedBy($by)->performedOn($class)
                    ->withProperties(['user_ids' => $toAttach])
                    ->log(count($toAttach)." mahasiswa ditambahkan ke kelas {$class->course->code} {$class->name}");
            });
        }

        return $result;
    }
}

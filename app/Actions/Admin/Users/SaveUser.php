<?php

namespace App\Actions\Admin\Users;

use App\Enums\AppRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Kepala Lab membuat atau mengubah akun (nama, email, NIM/NIDN, peran aplikasi).
 * Akun baru tanpa kata sandi isian mendapat kata sandi sementara yang ditampilkan sekali.
 */
class SaveUser
{
    /**
     * @param  array<string, mixed>  $input  name, email, nim, nidn, roles (list<string>), password (opsional)
     * @return array{user: User, password: string|null} password berisi kata sandi sementara bila dibuat otomatis
     */
    public function handle(array $input, ?User $user, User $actor): array
    {
        $user === null
            ? Gate::forUser($actor)->authorize('create', User::class)
            : Gate::forUser($actor)->authorize('update', $user);

        $data = UserRules::normalize($input);
        $password = blank($input['password'] ?? null) ? null : (string) $input['password'];

        Validator::make(
            [...$data, 'password' => $password],
            [...UserRules::rules($user?->id), 'password' => ['nullable', 'string', 'min:8', 'max:100']],
            UserRules::messages(),
            UserRules::attributes(),
        )->after(fn ($validator) => UserRules::after($validator))->validate();

        if ($user?->is($actor) && ! in_array(AppRole::KepalaLab->value, $data['roles'], true)) {
            throw new BusinessRuleException('Anda tidak bisa melepas peran Kepala Lab dari akun sendiri.');
        }

        $generated = $user === null && $password === null ? TemporaryPassword::make() : null;

        $user = DB::transaction(function () use ($data, $user, $password, $generated, $actor): User {
            $isNew = $user === null;
            $user ??= new User(['is_active' => true]);

            $user->fill(['name' => $data['name'], 'email' => $data['email'], 'nim' => $data['nim'], 'nidn' => $data['nidn']]);

            if ($password !== null || $generated !== null) {
                $user->password = $password ?? $generated;
            }

            $user->save();
            $user->syncRoles($data['roles']);

            activity('app')->event($isNew ? 'user_created' : 'user_updated')->causedBy($actor)->performedOn($user)
                ->withProperties(['roles' => $data['roles'], 'password_changed' => $password !== null || $generated !== null])
                ->log($isNew ? "Akun {$user->name} dibuat" : "Akun {$user->name} diubah");

            return $user;
        });

        return ['user' => $user, 'password' => $generated];
    }
}

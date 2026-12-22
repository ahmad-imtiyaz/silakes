<?php

namespace App\Actions\Admin\Users;

use App\Enums\AppRole;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Aturan isian akun yang dipakai bersama oleh form Kelola Pengguna dan impor Excel.
 */
final class UserRules
{
    public const IDENTITY_PATTERN = '/^[0-9A-Za-z.\-]{5,20}$/';

    /**
     * @return array<string, mixed>
     */
    public static function rules(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($ignoreId)],
            'nim' => ['nullable', 'string', 'regex:'.self::IDENTITY_PATTERN, Rule::unique('users', 'nim')->ignore($ignoreId)],
            'nidn' => ['nullable', 'string', 'regex:'.self::IDENTITY_PATTERN, Rule::unique('users', 'nidn')->ignore($ignoreId)],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::in(AppRole::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'nim.unique' => 'NIM ini sudah dipakai akun lain.',
            'nidn.unique' => 'NIDN ini sudah dipakai akun lain.',
            'nim.regex' => 'NIM berisi 5–20 huruf/angka tanpa spasi.',
            'nidn.regex' => 'NIDN berisi 5–20 huruf/angka tanpa spasi.',
            'roles.required' => 'Pilih minimal satu peran.',
            'roles.min' => 'Pilih minimal satu peran.',
            'roles.*.in' => 'Peran tidak dikenal.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return ['name' => 'nama', 'nim' => 'NIM', 'nidn' => 'NIDN', 'roles' => 'peran'];
    }

    /**
     * Mahasiswa wajib punya NIM karena login mahasiswa memakai NIM.
     */
    public static function after(Validator $validator): void
    {
        $data = $validator->getData();
        $roles = is_array($data['roles'] ?? null) ? $data['roles'] : [];

        if (in_array(AppRole::Mahasiswa->value, $roles, true) && blank($data['nim'] ?? null)) {
            $validator->errors()->add('nim', 'NIM wajib diisi untuk mahasiswa.');
        }
    }

    /**
     * Rapikan isian: spasi dibuang, email huruf kecil, isian kosong menjadi null.
     *
     * @param  array<string, mixed>  $input
     * @return array{name: string, email: string, nim: string|null, nidn: string|null, roles: list<string>}
     */
    public static function normalize(array $input): array
    {
        $clean = fn (mixed $value): ?string => blank($value) ? null : trim((string) $value);
        $roles = is_array($input['roles'] ?? null) ? $input['roles'] : [];

        return [
            'name' => (string) $clean($input['name'] ?? ''),
            'email' => mb_strtolower((string) $clean($input['email'] ?? '')),
            'nim' => $clean($input['nim'] ?? null),
            'nidn' => $clean($input['nidn'] ?? null),
            'roles' => array_values(array_unique(array_map('strval', $roles))),
        ];
    }
}

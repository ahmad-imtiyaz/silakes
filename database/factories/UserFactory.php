<?php

namespace Database\Factories;

use App\Enums\AppRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Akun nonaktif (tidak bisa login).
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    /**
     * Mahasiswa dengan NIM fiktif (berawalan 99).
     */
    public function mahasiswa(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim' => '99'.fake()->unique()->numerify('########'),
        ])->withRole(AppRole::Mahasiswa);
    }

    /**
     * Dosen dengan NIDN fiktif (berawalan 99).
     */
    public function dosen(): static
    {
        return $this->state(fn (array $attributes) => [
            'nidn' => '99'.fake()->unique()->numerify('########'),
        ])->withRole(AppRole::Dosen);
    }

    public function laboran(): static
    {
        return $this->withRole(AppRole::Laboran);
    }

    public function kepalaLab(): static
    {
        return $this->withRole(AppRole::KepalaLab);
    }

    /**
     * Berikan peran aplikasi setelah akun dibuat (peran dibuat bila belum ada).
     */
    public function withRole(AppRole $role): static
    {
        return $this->afterCreating(function (User $user) use ($role): void {
            $user->assignRole(Role::findOrCreate($role->value, 'web'));
        });
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}

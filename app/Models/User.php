<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Akun pengguna: mahasiswa (NIM), dosen (NIDN), laboran, kepala lab.
 * Peran aplikasi lewat spatie/laravel-permission (enum App\Enums\AppRole).
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $nim
 * @property string|null $nidn
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $avatar_path
 * @property bool $is_active
 * @property Carbon|null $last_login_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'email', 'nim', 'nidn', 'password', 'avatar_path', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * Kelas praktikum yang diampu (dosen).
     *
     * @return HasMany<PracticumClass, $this>
     */
    public function taughtClasses(): HasMany
    {
        return $this->hasMany(PracticumClass::class, 'lecturer_id');
    }

    /**
     * Kelas praktikum yang diikuti (mahasiswa).
     *
     * @return BelongsToMany<PracticumClass, $this>
     */
    public function enrolledClasses(): BelongsToMany
    {
        return $this->belongsToMany(PracticumClass::class, 'practicum_class_student', 'user_id', 'practicum_class_id');
    }

    /**
     * @return BelongsToMany<PracticumGroup, $this>
     */
    public function practicumGroups(): BelongsToMany
    {
        return $this->belongsToMany(PracticumGroup::class, 'practicum_group_user', 'user_id', 'practicum_group_id');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<SimRoleAssignment, $this>
     */
    public function simRoleAssignments(): HasMany
    {
        return $this->hasMany(SimRoleAssignment::class);
    }
}

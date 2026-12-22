<?php

namespace Database\Seeders;

use App\Enums\AppRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Empat peran aplikasi (AGENT.md §4.1).
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AppRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data dasar selalu diisi; data demo (akun & kelas fiktif) hanya di lokal/testing.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UnitSeeder::class,
            CourseSeeder::class,
            AcademicTermSeeder::class,
            RoomSeeder::class,
            ChecklistTemplateSeeder::class,
            InventorySeeder::class,
            ReferenceCodeSeeder::class,
            SimDatasetSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoSeeder::class);
        }
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data dasar selalu diisi. Data demo (akun & kelas fiktif) diisi di lokal/testing, atau di server
     * bila SILAKES_DEMO=true (lihat config/silakes.php dan docs/hosting.md).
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
            GalleryItemSeeder::class,
            LabQualitySeeder::class,
        ]);

        if (DemoSeeder::shouldRun()) {
            $this->call(DemoSeeder::class);
        }
    }
}

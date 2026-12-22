<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

/**
 * Ruang lab (Panduan Bab 3.2 & 3.3): ruang praktik terpadu minimal 50 m² untuk 20 mahasiswa
 * (2,5 m²/mahasiswa), area komputer, dan area pengelola/penyimpanan.
 */
class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            ['Ruang Praktik Terpadu', 'Zona U-01, U-02, U-04, U-05, U-06', 20, 50, 'Satu ruang multifungsi dengan zona yang ditandai (Bab 3.3).'],
            ['Area Komputer', 'Zona U-03 (dapat dipakai bergantian semua unit)', 20, 50, 'Perangkat bersama dipakai bergantian sesuai jadwal (Bab 4.1).'],
            ['Area Pengelola & Penyimpanan', 'Pengelola, persiapan dosen, lemari/rak terkunci', 4, 15, 'Bukan ruang praktik; tidak untuk booking praktikum.'],
        ];

        foreach ($rooms as [$name, $zone, $capacity, $area, $notes]) {
            Room::query()->updateOrCreate(['name' => $name], [
                'zone' => $zone,
                'capacity' => $capacity,
                'area_m2' => $area,
                'notes' => $notes,
            ]);
        }
    }
}

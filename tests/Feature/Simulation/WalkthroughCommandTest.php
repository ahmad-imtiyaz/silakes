<?php

use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

it('menjalankan alur demo U-01 dan bisa diulang', function () {
    $this->seed(DatabaseSeeder::class);

    $this->artisan('sim:walkthrough')
        ->expectsOutputToContain('Ditolak sistem')
        ->expectsOutputToContain('Rp650.000')
        ->assertSuccessful();

    // Diulang: tempat tidur sudah ditandai siap, jadi alurnya tetap jalan.
    $this->artisan('sim:walkthrough')->assertSuccessful();

    $workspace = SimWorkspace::query()->orderBy('id')->firstOrFail();
    // 13 kunjungan riwayat bawaan paket (latihan U-02 & U-05B, termasuk 7 kunjungan klaim) + 2 kunjungan demo.
    expect(SimVisit::query()->forWorkspace($workspace)->count())->toBe(15);
});

it('mengarsipkan lalu me-reset workspace demo', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);
    $this->artisan('sim:walkthrough')->assertSuccessful();

    $this->artisan('sim:walkthrough --reset')->expectsOutputToContain('Arsip disimpan')->assertSuccessful();

    $workspace = SimWorkspace::query()->orderBy('id')->firstOrFail();
    // Setelah reset hanya tersisa 13 kunjungan riwayat bawaan paket data.
    expect(SimVisit::query()->forWorkspace($workspace)->count())->toBe(13)
        ->and(SimPatient::query()->forWorkspace($workspace)->count())->toBe(20);
});

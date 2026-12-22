<?php

use App\Enums\SessionStatus;
use App\Models\PracticumSession;
use App\Models\Scenario;
use App\Models\User;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Hash;

test('data demo memuat skenario U-03 dengan paket data sebulan', function () {
    $this->seed(DatabaseSeeder::class);

    $scenario = Scenario::query()->with('dataset', 'course')->where('title', 'like', 'Membaca dasbor%')->sole();

    expect($scenario->course->code)->toBe('ADK-204')
        ->and($scenario->dataset->name)->toBe(RsuSehatBersamaDataset::MONTH_NAME)
        ->and(PracticumSession::query()->count())->toBe(3)
        ->and(User::query()->role('mahasiswa')->count())->toBe(40);
});

test('data demo aman dijalankan ulang tanpa mengubah sesi dan akun yang ada', function () {
    $this->seed(DatabaseSeeder::class);

    $session = PracticumSession::query()->firstOrFail();
    $session->update(['status' => SessionStatus::Running]);
    $student = User::query()->where('email', 'mhs01@silakes.test')->firstOrFail();
    $student->update(['password' => 'rahasia-baru']);
    $scenarios = Scenario::query()->count();

    $this->seed(DemoSeeder::class);

    expect($session->fresh()->status)->toBe(SessionStatus::Running)
        ->and(Hash::check('rahasia-baru', $student->fresh()->password))->toBeTrue()
        ->and(Scenario::query()->count())->toBe($scenarios)
        ->and(PracticumSession::query()->count())->toBe(3);
});

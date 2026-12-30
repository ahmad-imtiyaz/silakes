<?php

use App\Enums\SessionStatus;
use App\Models\InventoryItem;
use App\Models\PracticumSession;
use App\Models\SimRoleAssignment;
use App\Models\User;
use Database\Seeders\DemoReadySeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<int, string>
 */
function demoRolesOf(string $nim, string $courseCode): array
{
    $session = PracticumSession::query()->whereHas('practicumClass.course', fn ($q) => $q->where('code', $courseCode))->sole();
    $user = User::query()->where('nim', $nim)->sole();

    return SimRoleAssignment::query()
        ->whereIn('sim_workspace_id', $session->workspaces()->pluck('id'))
        ->where('user_id', $user->id)
        ->get()->map(fn (SimRoleAssignment $assignment) => $assignment->sim_role->value)->sort()->values()->all();
}

function demoSessionStatus(string $courseCode): SessionStatus
{
    return PracticumSession::query()->whereHas('practicumClass.course', fn ($q) => $q->where('code', $courseCode))->sole()->status;
}

it('memasang data dasar, data demo, dan sesi demo sesuai modul dalam satu perintah', function () {
    Storage::fake('local');

    $this->artisan('silakes:install', ['--no-optimize' => true])->assertSuccessful();

    expect(demoSessionStatus('ADK-202'))->toBe(SessionStatus::Running)
        ->and(demoSessionStatus('ADK-204'))->toBe(SessionStatus::Running)
        ->and(demoSessionStatus('ADK-203'))->toBe(SessionStatus::Planned)
        ->and(demoRolesOf('9926010003', 'ADK-202'))->toBe(['admission', 'ancillary', 'care_provider', 'front_desk'])
        ->and(demoRolesOf('9926010021', 'ADK-204'))->toBe(['analyst', 'data_operator', 'executive']);

    // Sesi demo modul Tahap 2 (Modul Cara Pakai Tahap 2, Lampiran B).
    foreach (['ADK-208', 'ADK-207', 'ADK-206', 'ADK-209'] as $course) {
        expect(demoSessionStatus($course))->toBe(SessionStatus::Running);
    }
    expect(demoRolesOf('9926010001', 'ADK-208'))->toBe(['approver', 'general_warehouse', 'pharmacy_warehouse', 'procurement', 'requesting_unit'])
        ->and(demoRolesOf('9926010001', 'ADK-207'))->toBe(['approver', 'cashier', 'finance_officer', 'general_warehouse', 'pharmacy_warehouse', 'procurement'])
        ->and(demoRolesOf('9926010001', 'ADK-206'))->toBe(['employee', 'executive', 'hr_officer', 'unit_head'])
        ->and(demoRolesOf('9926010022', 'ADK-209'))->toBe(['data_manager', 'program_pic', 'puskesmas_head', 'puskesmas_officer']);

    $document = InventoryItem::query()->where('code', DemoReadySeeder::DOCUMENT_ITEM)->sole()->documents()->sole();
    expect($document->title)->toBe(DemoReadySeeder::DOCUMENT_TITLE)
        ->and($document->mime)->toBe('application/pdf');
    Storage::disk('local')->assertExists($document->path);
});

it('aman dijalankan ulang setiap kali kode diperbarui', function () {
    Storage::fake('local');

    $this->artisan('silakes:install', ['--no-optimize' => true])->assertSuccessful();
    $assignments = SimRoleAssignment::query()->count();

    $this->artisan('silakes:install', ['--no-optimize' => true])->assertSuccessful();

    expect(SimRoleAssignment::query()->count())->toBe($assignments)
        ->and(PracticumSession::query()->count())->toBe(8)
        ->and(InventoryItem::query()->where('code', DemoReadySeeder::DOCUMENT_ITEM)->sole()->documents()->count())->toBe(1)
        ->and(demoRolesOf('9926010003', 'ADK-202'))->toHaveCount(4);
});

it('mode --check hanya memeriksa server tanpa mengisi basis data', function () {
    $this->artisan('silakes:install', ['--check' => true])
        ->expectsOutputToContain('Server siap')
        ->assertSuccessful();

    expect(User::query()->count())->toBe(0);
});

it('tidak mengisi data demo di server kecuali SILAKES_DEMO=true', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(DemoSeeder::shouldRun())->toBeFalse();

    config(['silakes.demo.enabled' => true]);

    expect(DemoSeeder::shouldRun())->toBeTrue();
});

it('menolak kata sandi demo yang lemah di server', function (?string $password) {
    app()->detectEnvironment(fn () => 'production');
    config(['silakes.demo.password' => $password]);

    DemoSeeder::password();
})->with([
    'kosong' => [null],
    'bawaan' => ['password'],
    'terlalu pendek' => ['Abc12345'],
])->throws(RuntimeException::class, 'DEMO_PASSWORD');

it('memakai DEMO_PASSWORD di server dan "password" di lokal', function () {
    expect(DemoSeeder::password())->toBe('password');

    app()->detectEnvironment(fn () => 'production');
    config(['silakes.demo.password' => 'Periksa-Silakes-2026']);

    expect(DemoSeeder::password())->toBe('Periksa-Silakes-2026');
});

it('menyamakan kata sandi akun demo saja dengan DEMO_PASSWORD', function () {
    $demo = User::factory()->create(['email' => 'dosen9@silakes.test']);
    $real = User::factory()->create(['email' => 'pengguna@kampus.ac.id', 'password' => 'Tetap-Sama-123']);
    config(['silakes.demo.password' => 'Sandi-Demo-Baru-1']);

    $this->artisan('silakes:demo-password')->assertSuccessful();

    expect(Hash::check('Sandi-Demo-Baru-1', $demo->fresh()->password))->toBeTrue()
        ->and(Hash::check('Tetap-Sama-123', $real->fresh()->password))->toBeTrue();
});

it('menyiapkan PDF contoh yang sah untuk dokumen pengadaan', function () {
    $pdf = DemoReadySeeder::samplePdf();

    expect($pdf)->toStartWith('%PDF-1.4')
        ->toContain('CONTOH DOKUMEN FIKTIF - DATA SIMULASI')
        ->toEndWith("%%EOF\n");
});

it('membuat akun Kepala Lab pertama untuk server tanpa data demo', function () {
    $this->seed(RoleSeeder::class);

    $this->artisan('silakes:admin', ['--name' => 'Kepala Lab Prodi', '--email' => 'Kalab@Kampus.ac.id', '--password' => 'Sandi-Kalab-2026', '--no-interaction' => true])
        ->assertSuccessful();

    $user = User::query()->where('email', 'kalab@kampus.ac.id')->sole();
    expect($user->hasRole('kepala_lab'))->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('Sandi-Kalab-2026', $user->password))->toBeTrue();
});

it('menolak akun Kepala Lab dengan kata sandi pendek atau email ganda', function () {
    $this->seed(RoleSeeder::class);
    User::factory()->create(['email' => 'ada@kampus.ac.id']);

    $this->artisan('silakes:admin', ['--name' => 'A', '--email' => 'ada@kampus.ac.id', '--password' => 'pendek', '--no-interaction' => true])
        ->expectsOutputToContain('Kata sandi minimal 10 karakter')
        ->assertFailed();

    expect(User::query()->count())->toBe(1);
});

<?php

use App\Actions\Admin\Users\ImportUsers;
use App\Actions\Admin\Users\IssueTemporaryPassword;
use App\Actions\Admin\Users\SaveUser;
use App\Actions\Admin\Users\SetUserActive;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Admin\Users\UserImport;
use App\Livewire\Admin\Users\UserIndex;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => $this->seed(RoleSeeder::class));

function headOfLab(): User
{
    return User::factory()->kepalaLab()->create(['name' => 'Kepala Uji']);
}

function loginWith(string $login, string $password): TestResponse
{
    auth()->logout();

    return test()->post(route('login.store'), ['email' => $login, 'password' => $password]);
}

it('hanya kepala lab yang bisa membuka Kelola Pengguna', function () {
    $this->actingAs(User::factory()->dosen()->create())->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs(User::factory()->laboran()->create())->get(route('admin.users.import'))->assertForbidden();
    $this->actingAs(headOfLab())->get(route('admin.users.index'))->assertOk()->assertSee('Kelola Pengguna')->assertSee('Kepala Uji');
});

it('membuat akun mahasiswa dengan kata sandi sementara yang bisa dipakai login memakai NIM', function () {
    $head = headOfLab();

    $result = app(SaveUser::class)->handle(['name' => 'Rani Mahasiswa', 'email' => 'Rani@Example.com', 'nim' => '2601000123', 'roles' => ['mahasiswa']], null, $head);

    expect($result['password'])->toHaveLength(10)
        ->and($result['user']->email)->toBe('rani@example.com')
        ->and($result['user']->hasRole('mahasiswa'))->toBeTrue()
        ->and(Activity::query()->where('event', 'user_created')->where('log_name', 'app')->exists())->toBeTrue();

    loginWith('2601000123', $result['password'])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($result['user']);
});

it('memakai kata sandi isian bila diisi dan tidak menampilkan kata sandi sementara', function () {
    $result = app(SaveUser::class)->handle(['name' => 'Dosen Baru', 'email' => 'dosen.baru@example.com', 'nidn' => '0611223344', 'roles' => ['dosen'], 'password' => 'rahasia-panjang'], null, headOfLab());

    expect($result['password'])->toBeNull()
        ->and(Hash::check('rahasia-panjang', $result['user']->password))->toBeTrue();
});

it('menolak mahasiswa tanpa NIM, email/NIM ganda, dan peran tidak dikenal', function () {
    $head = headOfLab();
    User::factory()->mahasiswa()->create(['email' => 'ada@example.com', 'nim' => '2601000001']);

    $errors = function (array $input) use ($head): array {
        try {
            app(SaveUser::class)->handle($input, null, $head);
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    };

    expect($errors(['name' => 'A', 'email' => 'a@example.com', 'roles' => ['mahasiswa']]))->toContain('nim')
        ->and($errors(['name' => 'B', 'email' => 'ADA@example.com', 'nim' => '2601000002', 'roles' => ['mahasiswa']]))->toContain('email')
        ->and($errors(['name' => 'C', 'email' => 'c@example.com', 'nim' => '2601000001', 'roles' => ['mahasiswa']]))->toContain('nim')
        ->and($errors(['name' => 'D', 'email' => 'd@example.com', 'roles' => ['dekan']]))->toContain('roles.0')
        ->and($errors(['name' => 'E', 'email' => 'e@example.com', 'roles' => []]))->toContain('roles');
});

it('mengubah peran akun, tetapi kepala lab tidak bisa melepas peran kepala lab dari akunnya sendiri', function () {
    $head = headOfLab();
    $lecturer = User::factory()->dosen()->create();

    app(SaveUser::class)->handle(['name' => $lecturer->name, 'email' => $lecturer->email, 'roles' => ['dosen', 'kepala_lab']], $lecturer, $head);
    expect($lecturer->fresh()->hasRole('kepala_lab'))->toBeTrue();

    expect(fn () => app(SaveUser::class)->handle(['name' => $head->name, 'email' => $head->email, 'roles' => ['dosen']], $head, $head))
        ->toThrow(BusinessRuleException::class, 'melepas peran Kepala Lab');
});

it('akun nonaktif tidak bisa masuk dan sesi yang terbuka ikut diakhiri', function () {
    $head = headOfLab();
    $student = User::factory()->mahasiswa()->create(['nim' => '2601000555', 'password' => 'password']);

    $this->actingAs($student)->get(route('student.home'))->assertOk();

    app(SetUserActive::class)->handle($student, false, $head);

    $this->get(route('student.home'))->assertRedirect(route('login'));
    $this->assertGuest();
    loginWith('2601000555', 'password')->assertSessionHasErrors('email');

    app(SetUserActive::class)->handle($student->fresh(), true, $head);
    loginWith('2601000555', 'password')->assertRedirect(route('dashboard'));
});

it('kepala lab tidak bisa menonaktifkan akunnya sendiri', function () {
    $head = headOfLab();

    expect(fn () => app(SetUserActive::class)->handle($head, false, $head))->toThrow(BusinessRuleException::class);
});

it('kata sandi baru menggantikan kata sandi lama', function () {
    $head = headOfLab();
    $laboran = User::factory()->laboran()->create(['email' => 'laboran.uji@example.com', 'password' => 'password']);

    $new = app(IssueTemporaryPassword::class)->handle($laboran, $head);

    loginWith('laboran.uji@example.com', 'password')->assertSessionHasErrors('email');
    loginWith('laboran.uji@example.com', $new)->assertRedirect(route('dashboard'));
});

it('selain kepala lab tidak bisa memakai aksi kelola pengguna', function () {
    $lecturer = User::factory()->dosen()->create();

    expect(fn () => app(SaveUser::class)->handle(['name' => 'X', 'email' => 'x@example.com', 'roles' => ['dosen']], null, $lecturer))
        ->toThrow(AuthorizationException::class);
});

it('form tambah pengguna menampilkan kata sandi sementara sekali, lalu bisa diubah dan dinonaktifkan', function () {
    $head = headOfLab();
    $this->actingAs($head);

    $component = Livewire::test(UserIndex::class)
        ->call('openCreate')
        ->set('name', 'Bima Laboran')
        ->set('email', 'bima@example.com')
        ->set('roles', ['laboran'])
        ->call('save')
        ->assertHasNoErrors();

    $issued = $component->get('issued');
    $bima = User::query()->where('email', 'bima@example.com')->firstOrFail();
    expect($issued['login'])->toBe('bima@example.com')->and(Hash::check($issued['password'], $bima->password))->toBeTrue();

    $component->call('closeIssued')->assertSet('issued', null)
        ->call('openEdit', $bima->id)->assertSet('roles', ['laboran'])
        ->set('roles', ['laboran', 'dosen'])->call('save')->assertHasNoErrors()
        ->call('toggleActive', $bima->id);

    expect($bima->fresh()->hasRole('dosen'))->toBeTrue()->and($bima->fresh()->is_active)->toBeFalse();

    $component->set('filter', 'nonaktif')->assertSee('Bima Laboran')
        ->set('filter', 'mahasiswa')->assertDontSee('Bima Laboran')
        ->set('filter', '')->set('search', 'bima@')->assertSee('Bima Laboran')->assertDontSee('Kepala Uji');
});

it('form menampilkan kesalahan validasi di kolomnya', function () {
    $this->actingAs(headOfLab());

    Livewire::test(UserIndex::class)
        ->call('openCreate')
        ->set('name', 'Tanpa NIM')->set('email', 'tanpa-nim@example.com')->set('roles', ['mahasiswa'])
        ->call('save')
        ->assertHasErrors(['nim'])
        ->assertSet('issued', null);
});

it('impor CSV: memeriksa setiap baris, melewati yang bermasalah, dan membuat akun yang lolos', function () {
    $this->actingAs(headOfLab());
    User::factory()->mahasiswa()->create(['nim' => '2601000900']);

    $csv = implode("\n", [
        'nama;email;nim;nidn;peran',
        'Ayu Lestari;ayu@example.com;2601000901;;Mahasiswa',
        'Budi Santoso;budi@example.com;2601000900;;mahasiswa',          // NIM sudah dipakai
        'Citra Dewi;citra@example.com;;;Mahasiswa',                     // NIM kosong
        'Dodi Pratama;dodi@example.com;;0612345678;Dosen, Kepala Lab',
        'Eka Putri;AYU@example.com;2601000902;;Mahasiswa',              // email sama dengan baris 2
        'Fajar;fajar@example.com;;;Dekan',                              // peran tidak dikenal
        'Gita Ananda;gita@example.com;2601000903;;',                    // peran kosong + NIM → mahasiswa
    ]);

    $component = Livewire::test(UserImport::class)
        ->set('file', UploadedFile::fake()->createWithContent('angkatan-2026.csv', $csv))
        ->assertHasNoErrors()
        ->assertSee('3 siap diimpor')
        ->assertSee('4 bermasalah')
        ->assertSee('NIM ini sudah dipakai akun lain.')
        ->assertSee('NIM wajib diisi untuk mahasiswa.')
        ->assertSee('Email sama dengan baris 2.')
        ->assertSee('Peran tidak dikenal.');

    $component->call('import');

    expect($component->get('credentials'))->toHaveCount(3)
        ->and(User::query()->whereIn('email', ['ayu@example.com', 'dodi@example.com', 'gita@example.com'])->count())->toBe(3)
        ->and(User::query()->where('email', 'dodi@example.com')->first()->getRoleNames()->sort()->values()->all())->toBe(['dosen', 'kepala_lab'])
        ->and(User::query()->where('email', 'gita@example.com')->first()->hasRole('mahasiswa'))->toBeTrue()
        ->and(User::query()->where('email', 'budi@example.com')->exists())->toBeFalse();

    $first = $component->get('credentials')[0];
    loginWith($first['login'], $first['password'])->assertRedirect(route('dashboard'));
});

it('impor membaca berkas Excel (.xlsx) dan hanya lembar pertama', function () {
    $head = headOfLab();
    $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';

    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(['Nama', 'Email', 'NIM', 'NIDN', 'Peran']));
    $writer->addRow(Row::fromValues(['Hana Wijaya', 'hana@example.com', 2601000777, '', 'Mahasiswa']));
    $writer->addNewSheetAndMakeItCurrent();
    $writer->addRow(Row::fromValues(['nama', 'email', 'nim', 'nidn', 'peran']));
    $writer->addRow(Row::fromValues(['Bukan Data', 'bukan@example.com', '2601000778', '', 'Mahasiswa']));
    $writer->close();

    $rows = app(ImportUsers::class)->preview($path, 'xlsx', $head);
    @unlink($path);

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['nim'])->toBe('2601000777')
        ->and($rows[0]['row'])->toBe(2)
        ->and($rows[0]['errors'])->toBe([]);
});

it('impor menolak berkas tanpa kolom wajib', function () {
    $this->actingAs(headOfLab());

    Livewire::test(UserImport::class)
        ->set('file', UploadedFile::fake()->createWithContent('salah.csv', "nama,telepon\nAyu,0812"))
        ->assertHasErrors(['file'])
        ->assertSee('Kolom wajib tidak ditemukan')
        ->assertSet('rows', []);
});

it('template impor bisa diunduh sebagai Excel', function () {
    $response = $this->actingAs(headOfLab())->get(route('admin.users.template'));

    $response->assertOk()->assertDownload('template-impor-pengguna.xlsx');
});

it('daftar kata sandi hasil impor bisa diunduh sebagai CSV', function () {
    $this->actingAs(headOfLab());

    Livewire::test(UserImport::class)
        ->set('file', UploadedFile::fake()->createWithContent('a.csv', "nama,email,nim,peran\nIra,ira@example.com,2601000111,Mahasiswa"))
        ->call('import')
        ->call('downloadCredentials')
        ->assertFileDownloaded();
});

<?php

use App\Enums\AppRole;
use App\Models\User;

/*
 * Login memakai satu isian: email, NIM (mahasiswa), atau NIDN (dosen).
 * Nama field tetap "email" karena mengikuti Fortify::username().
 */

it('bisa login dengan NIM', function () {
    $student = User::factory()->mahasiswa()->create(['nim' => '9926019999']);

    $this->post(route('login.store'), ['email' => '9926019999', 'password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($student);
});

it('bisa login dengan NIDN', function () {
    $lecturer = User::factory()->dosen()->create(['nidn' => '9900009999']);

    $this->post(route('login.store'), ['email' => '9900009999', 'password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($lecturer);
});

it('tetap bisa login dengan email dan mencatat waktu login terakhir', function () {
    $user = User::factory()->create(['email' => 'laboran@silakes.test', 'last_login_at' => null]);

    $this->post(route('login.store'), ['email' => '  laboran@silakes.test ', 'password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('menolak akun yang dinonaktifkan', function () {
    User::factory()->mahasiswa()->inactive()->create(['nim' => '9926018888']);

    $this->post(route('login.store'), ['email' => '9926018888', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('menolak NIM dengan kata sandi salah', function () {
    User::factory()->mahasiswa()->create(['nim' => '9926017777']);

    $this->post(route('login.store'), ['email' => '9926017777', 'password' => 'salah'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('memberi peran lewat state factory', function () {
    expect(User::factory()->mahasiswa()->create()->hasRole(AppRole::Mahasiswa->value))->toBeTrue()
        ->and(User::factory()->dosen()->create()->hasRole(AppRole::Dosen->value))->toBeTrue()
        ->and(User::factory()->laboran()->create()->hasRole(AppRole::Laboran->value))->toBeTrue()
        ->and(User::factory()->kepalaLab()->create()->hasRole(AppRole::KepalaLab->value))->toBeTrue();
});

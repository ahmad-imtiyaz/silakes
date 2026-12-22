<?php

use App\Enums\AppRole;
use App\Models\User;
use App\Support\ActiveRole;

it('mengarahkan tamu ke halaman login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get('/')->assertRedirect(route('login'));
});

it('menolak akun yang belum punya peran', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertForbidden();
});

it('mengarahkan setiap peran ke berandanya dan menampilkan beranda itu', function (string $state, string $route, string $text) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route($route));
    $this->actingAs($user)->get(route($route))->assertOk()->assertSee($text)->assertSee($user->name);
})->with([
    'mahasiswa' => ['mahasiswa', 'student.home', 'Praktikum mendatang'],
    'dosen' => ['dosen', 'lecturer.home', 'Kelas diampu'],
    'laboran' => ['laboran', 'lab.home', 'Alat perlu perhatian'],
    'kepala lab' => ['kepalaLab', 'admin.home', 'Pengguna aktif'],
]);

it('menolak membuka area peran lain', function () {
    $student = User::factory()->mahasiswa()->create();

    $this->actingAs($student)->get(route('lecturer.home'))->assertForbidden();
    $this->actingAs($student)->get(route('admin.home'))->assertForbidden();
});

it('bisa berganti peran lewat "Masuk sebagai" bila memegang lebih dari satu peran', function () {
    $user = User::factory()->dosen()->kepalaLab()->create();

    // Prioritas bawaan: Kepala Lab.
    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('admin.home'));

    $this->actingAs($user)->post(route('role.switch', 'dosen'))->assertRedirect(route('lecturer.home'));
    expect(session(ActiveRole::SESSION_KEY))->toBe(AppRole::Dosen->value);
    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('lecturer.home'));

    $this->actingAs($user)->post(route('role.switch', 'mahasiswa'))->assertForbidden();
});

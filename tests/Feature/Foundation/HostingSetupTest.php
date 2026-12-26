<?php

use App\Models\User;
use App\Support\HostingSetup;
use Illuminate\Support\Facades\Route;

it('membuat semua tautan https di produksi bila APP_URL https', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.url' => 'https://silakes.contoh.id']);

    HostingSetup::apply();

    expect(url('/login'))->toStartWith('https://');
});

it('tidak memaksa https di lokal', function () {
    config(['app.url' => 'https://silakes.contoh.id']);

    HostingSetup::apply();

    expect(url('/login'))->toStartWith('http://');
});

it('membaca HTTPS dari proxy hanya bila TRUSTED_PROXIES diisi', function () {
    Route::get('/_uji-https', fn () => request()->isSecure() ? 'aman' : 'biasa');

    $this->get('/_uji-https', ['X-Forwarded-Proto' => 'https'])->assertSee('biasa');

    config(['silakes.trusted_proxies' => '*']);
    HostingSetup::apply();

    $this->get('/_uji-https', ['X-Forwarded-Proto' => 'https'])->assertSee('aman');
});

it('menambahkan header noindex hanya bila SILAKES_NOINDEX=true', function () {
    $this->get('/login')->assertOk()->assertHeaderMissing('X-Robots-Tag');

    config(['silakes.noindex' => true]);

    $this->get('/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('membatasi percobaan login per akun walau alamat IP berganti', function () {
    $user = User::factory()->create();

    foreach (range(1, 20) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
            ->post('/login', ['email' => $user->email, 'password' => 'salah-'.$i])
            ->assertStatus(302);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
        ->post('/login', ['email' => $user->email, 'password' => 'salah'])
        ->assertStatus(429);
});

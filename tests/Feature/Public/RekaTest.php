<?php

use App\Actions\Admin\SaveSiteImage;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\SimRole;
use App\Models\User;
use App\Support\RekaTips;
use App\Support\SiteImages;
use Database\Seeders\UnitSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * REKA, maskot Adminkes (Langkah 26): bagian kenalan di beranda + video jargon, pemandu mengambang di halaman publik.
 */
beforeEach(function () {
    $this->seed(UnitSeeder::class);
});

it('beranda memuat bagian kenalan REKA dengan video jargon yang bisa dinyalakan suaranya', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee(['KENALAN DENGAN REKA', 'Hai, aku REKA, pemandumu di lab!', 'images/reka/reka.webp', 'videos/reka-jargon.mp4', 'rekaVideo', 'Dengarkan REKA'], false);

    foreach (['images/reka/reka.webp', 'images/reka/reka-kecil.webp', 'images/reka/reka-wajah.webp', 'images/reka/reka-jargon-sampul.jpg', 'videos/reka-jargon.mp4'] as $file) {
        expect(is_file(public_path($file)))->toBeTrue("Berkas {$file} tidak ada.");
    }
});

it('pemandu REKA ada di setiap halaman publik dengan tips sesuai halaman dan tanpa tautan ke halaman itu sendiri', function () {
    $this->get(route('public.gallery'))->assertOk()
        ->assertSee(['rekaGuide', 'Buka pemandu REKA', 'Klik foto atau video untuk melihat lebih besar', 'Masuk ke SILAKES'], false)
        ->assertDontSee('Galeri kegiatan</a>', false);

    $this->get(route('public.rules'))->assertOk()->assertSee('Baca tata tertib sebelum praktik');
    $this->get(route('public.unit', 'u-01'))->assertOk()->assertSee('Di bawah ada kegiatan di unit ini');

    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('public.schedule'))->assertOk()
        ->assertSee(['Ke beranda akunku', 'Pakai tombol panah untuk pindah minggu'])->assertDontSee('Masuk ke SILAKES');
});

it('REKA menyapa di halaman login dan menemani halaman kesalahan', function () {
    $this->get(route('login'))->assertOk()->assertSee(['images/reka/reka.webp', 'Hai, aku REKA!', 'Masuk pakai NIM, NIDN, atau email'], false);

    $this->get('/halaman-yang-tidak-ada')->assertNotFound()
        ->assertSee(['images/reka/reka-kecil.webp', 'Hmm, halamannya tidak ketemu', 'Halaman tidak ditemukan'], false);
});

it('banner beranda tiap peran memuat tips harian REKA; gambar sambutan unggahan menggantikannya', function () {
    $this->travelTo(now()->setDate(2027, 2, 15));
    $tip = RekaTips::forToday('kepala_lab');
    expect($tip)->toBe(RekaTips::TIPS['kepala_lab'][now()->dayOfYear % 4])
        ->and(RekaTips::forToday('tamu'))->toBeNull();

    $head = User::factory()->kepalaLab()->create();
    $this->actingAs($head)->get(route('admin.home'))->assertOk()->assertSee(['TIPS DARI REKA', 'images/reka/reka-kecil.webp'], false)->assertSee($tip);

    Storage::fake('local');
    app(SaveSiteImage::class)->handle('sambutan-kepala_lab', UploadedFile::fake()->image('s.png', 480, 320), 'Sambutan', $head);
    SiteImages::forget();
    $this->actingAs($head)->get(route('admin.home'))->assertOk()->assertDontSee('TIPS DARI REKA');
});

it('REKA tidak muncul di layar simulasi praktik', function () {
    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::FrontDesk, SimRole::MedicalRecords]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);
    $ws = $session->workspaces()->firstOrFail();
    $this->actingAs($ws->members()->firstOrFail());

    foreach (['sim.home', 'sim.registration', 'sim.queue', 'sim.records.index'] as $route) {
        $this->get(route($route, $ws))->assertOk()->assertDontSee('images/reka/', false);
    }
});

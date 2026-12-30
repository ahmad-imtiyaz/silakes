<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Models\SiteImage;
use App\Models\Unit;
use App\Models\User;
use App\Support\SiteImages;
use Database\Seeders\CourseSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([UnitSeeder::class, CourseSeeder::class]);
});

it('beranda publik bisa dibuka tamu dan memuat enam unit', function () {
    $response = $this->get('/')->assertOk()
        ->assertSee('dari loket sampai laporan')
        ->assertSee('Masuk ke SILAKES')
        ->assertSee(route('public.unit', 'u-01'));

    Unit::query()->get()->each(fn (Unit $unit) => $response->assertSee($unit->name));

    // Diorama 3D: panggung, label gedung yang menaut ke unit, dan gambar pengganti tetap ada di HTML.
    $response->assertSee('data-hero-scene', false)
        ->assertSee('data-scene-poster', false)
        ->assertSee('RSU Sehat Bersama')
        ->assertSee('Puskesmas Sukamaju')
        ->assertSee(route('public.unit', 'u-06'))
        ->assertSee('data-count-to="6"', false)
        ->assertSee('images/hero-foto.jpg', false);

    // Pengguna yang sudah masuk diarahkan ke dasbornya.
    $this->actingAs(User::factory()->dosen()->create())->get('/')->assertOk()->assertSee('Buka dasbor');
});

it('halaman unit menampilkan status, mata kuliah, dan alat tanpa penanggung jawab', function () {
    $unit = Unit::query()->where('code', 'U-01')->firstOrFail();
    $room = Room::query()->create(['name' => 'Ruang Praktik Terpadu', 'capacity' => 20, 'area_m2' => 50]);
    $pic = User::factory()->laboran()->create(['name' => 'Laboran Rahasia']);
    InventoryItem::query()->create(['code' => 'U01-001', 'name' => 'Meja loket pendaftaran', 'unit_id' => $unit->id, 'room_id' => $room->id, 'quantity' => 2, 'condition' => 'good', 'pic_id' => $pic->id]);

    $this->get(route('public.units'))->assertOk()->assertSee('Siap dipakai')->assertDontSee('Ditunda');

    $this->get('/unit/u-01')->assertOk()
        ->assertSee($unit->name)
        ->assertSee('Siap dipakai')
        ->assertSee('Administrasi Pelayanan Kesehatan')
        ->assertSee('Meja loket pendaftaran')
        ->assertDontSee('Laboran Rahasia');

    $this->get('/unit/u-04')->assertOk()->assertSee('Siap dipakai')->assertDontSee('ditunda');
    $this->get('/unit/u-09')->assertNotFound();
});

it('jadwal publik memuat sesi berruang dan pemesanan disetujui saja, tanpa nama pemohon', function () {
    $room = Room::query()->create(['name' => 'Area Komputer', 'capacity' => 20, 'area_m2' => 50]);
    $session = createPracticumSession();
    $date = now()->startOfWeek()->addDays(2);
    $session->update(['room_id' => $room->id, 'starts_at' => $date->setTime(8, 0), 'ends_at' => $date->setTime(9, 40)]);

    $requester = User::factory()->dosen()->create(['name' => 'Pemohon Tersembunyi']);
    $book = fn (string $title, BookingStatus $status, int $hour) => Booking::query()->create([
        'room_id' => $room->id, 'requester_id' => $requester->id, 'title' => $title, 'purpose' => 'research',
        'starts_at' => $date->setTime($hour, 0), 'ends_at' => $date->setTime($hour + 1, 0), 'attendees' => 5, 'status' => $status,
    ]);
    $book('Pengolahan data penelitian', BookingStatus::Approved, 13);
    $book('Usulan yang belum disetujui', BookingStatus::Pending, 15);

    $this->get(route('public.schedule'))->assertOk()
        ->assertSee('Area Komputer')
        ->assertSee('Mata Kuliah Uji')
        ->assertSee('Kelas Kelas Uji')
        ->assertSee('Pengolahan data penelitian')
        ->assertDontSee('Usulan yang belum disetujui')
        ->assertDontSee('Pemohon Tersembunyi');

    // Minggu lain kosong.
    $this->get(route('public.schedule', ['minggu' => $date->addWeeks(3)->toDateString()]))->assertOk()
        ->assertDontSee('Pengolahan data penelitian')
        ->assertSee('Belum ada kegiatan di lab pada minggu ini');
});

it('tata tertib memuat label simulasi dan nomor darurat', function () {
    $this->get(route('public.rules'))->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSee('112')
        ->assertSee('Batas kegiatan klinis');
});

it('gambar slot memakai unggahan bila ada, lalu foto bawaan, lalu SVG cadangan', function () {
    Storage::fake('local');

    expect(site_image('unit-u01'))->toBe(asset('images/unit-u01.jpg'))
        ->and(site_image('login'))->toBe(asset('images/login.svg'))
        ->and(SiteImages::has('tata-tertib'))->toBeFalse()
        ->and(SiteImages::available('tata-tertib'))->toBeTrue()
        ->and(SiteImages::isRaster('unit-u01'))->toBeTrue()
        ->and(SiteImages::isRaster('login'))->toBeFalse()
        ->and(site_image('logo-prodi'))->toBe(asset('images/logo-prodi.png'))
        ->and(SiteImages::isRaster('logo-prodi'))->toBeTrue()
        ->and(site_image('login-foto'))->toBe(asset('images/login-foto.jpg'));

    Storage::disk('local')->put('site-images/abc-123.jpg', 'isi');
    SiteImage::query()->create(['slot' => 'unit-u01', 'path' => 'site-images/abc-123.jpg', 'alt_text' => 'Foto meja loket lab']);
    SiteImages::forget();

    expect(site_image('unit-u01'))->toBe(route('site-image', ['file' => 'abc-123.jpg']))
        ->and(SiteImages::alt('unit-u01', 'bawaan'))->toBe('Foto meja loket lab');

    $this->get(route('site-image', ['file' => 'abc-123.jpg']))->assertOk();
    $this->get('/gambar/tidak-ada.jpg')->assertNotFound();
    $this->get('/gambar/..%2F.env')->assertNotFound();
});

it('logo Prodi & Fakultas tampil di halaman publik dan login, foto kegiatan jadi latar panel login', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee(['images/logo-prodi.png', 'images/logo-fakultas.png', 'Fakultas Ilmu Kesehatan'], false);

    $this->get(route('login'))->assertOk()
        ->assertSee(['images/login-foto.jpg', 'images/logo-prodi.png', 'images/logo-fakultas.png'], false)
        ->assertDontSee('images/login.svg', false);
});

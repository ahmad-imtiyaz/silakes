<?php

use App\Models\User;
use Database\Seeders\UnitSeeder;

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

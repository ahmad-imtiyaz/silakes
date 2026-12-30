<?php

use App\Actions\Admin\DeleteGalleryItem;
use App\Actions\Admin\SaveGalleryItem;
use App\Enums\GalleryKind;
use App\Livewire\Admin\GalleryManager;
use App\Livewire\Public\Gallery;
use App\Models\GalleryItem;
use App\Models\Unit;
use App\Models\User;
use App\Support\GalleryFiles;
use Database\Seeders\GalleryItemSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;

/*
 * Galeri kegiatan (Langkah 25b): foto & video bawaan, beranda, /galeri dengan saringan unit, galeri per unit,
 * lightbox, dan pengelolaan oleh Kepala Lab.
 */
beforeEach(function () {
    Storage::fake('local');
    $this->seed(UnitSeeder::class);
    $this->seed(GalleryItemSeeder::class);
    $this->head = User::factory()->kepalaLab()->create();
});

/** Isi minimal berkas MP4 (kotak ftyp) agar dikenali sebagai video/mp4. */
function galleryFakeVideo(): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'vid');
    file_put_contents($path, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 64));

    return new UploadedFile($path, 'kegiatan.mp4', 'video/mp4', null, true);
}

it('seeder mengisi galeri bawaan sekali saja; semua berkas bawaan benar-benar ada', function () {
    $count = count(GalleryItemSeeder::ITEMS);
    expect(GalleryItem::query()->count())->toBe($count)
        ->and(GalleryItem::query()->where('kind', GalleryKind::Video->value)->count())->toBe(2);

    GalleryItem::query()->first()->update(['title' => 'Judul diubah Kepala Lab']);
    $this->seed(GalleryItemSeeder::class);
    expect(GalleryItem::query()->count())->toBe($count)
        ->and(GalleryItem::query()->where('title', 'Judul diubah Kepala Lab')->exists())->toBeTrue();

    foreach (GalleryItem::query()->get() as $item) {
        foreach (array_filter([$item->path, $item->thumb_path, $item->poster_path]) as $file) {
            expect(is_file(public_path($file)))->toBeTrue("Berkas {$file} tidak ada.");
        }
    }
});

it('beranda menampilkan foto & video pilihan; /galeri bisa disaring per unit; tersembunyi tidak tampil', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee(['KEGIATAN DI LAB', 'videos/galeri/rekam-medis-mengetik.mp4', 'silakesGallery', 'Lihat semua kegiatan'], false);

    $this->get(route('public.gallery'))->assertOk()
        ->assertSee(['Galeri', 'Kunjungan lapangan Puskesmas Kagok', 'Simulasi meja pendaftaran pasien', 'Kegiatan umum']);

    Livewire::test(Gallery::class)->set('unit', 'u-06')
        ->assertSee('Kunjungan lapangan Puskesmas Kagok')
        ->assertDontSee('Simulasi meja pendaftaran pasien');

    GalleryItem::query()->where('title', 'Kunjungan lapangan Puskesmas Kagok')->update(['is_published' => false]);
    $this->get(route('public.gallery'))->assertDontSee('Kunjungan lapangan Puskesmas Kagok');
});

it('halaman unit memuat galeri unitnya (U-02 dengan video), U-04 tanpa galeri', function () {
    $this->get(route('public.unit', 'u-02'))->assertOk()
        ->assertSee(['Kegiatan di unit ini', 'videos/galeri/rekam-medis-mengetik.mp4', 'Mengisi rekam medis elektronik latihan'], false)
        ->assertDontSee('Kunjungan lapangan Puskesmas');

    $this->get(route('public.unit', 'u-04'))->assertOk()->assertDontSee('Kegiatan di unit ini');
});

it('Kepala Lab menambah foto (diperkecil + versi kecil), video MP4, mengubah, menyembunyikan, dan menghapus', function () {
    $unit = Unit::query()->where('code', 'U-03')->first();
    $photo = app(SaveGalleryItem::class)->handle(null, ['kind' => 'photo', 'title' => 'Rapat evaluasi data praktik', 'unit_id' => $unit->id, 'is_featured' => true],
        UploadedFile::fake()->image('rapat.jpg', 3000, 2000), null, $this->head);

    expect($photo->source)->toBe(GalleryItem::UPLOADED)->and($photo->is_featured)->toBeTrue();
    Storage::disk('local')->assertExists([$photo->path, $photo->thumb_path]);
    expect(getimagesizefromstring(Storage::disk('local')->get($photo->path))[0])->toBe(1400)
        ->and(getimagesizefromstring(Storage::disk('local')->get($photo->thumb_path))[0])->toBe(640);
    $this->get(route('gallery.file', basename($photo->path)))->assertOk();
    $this->get(route('public.gallery', ['unit' => 'u-03']))->assertSee('Rapat evaluasi data praktik');

    $video = app(SaveGalleryItem::class)->handle(null, ['kind' => 'video', 'title' => 'Video praktik loket'], galleryFakeVideo(),
        UploadedFile::fake()->image('sampul.jpg', 800, 1200), $this->head);
    expect($video->kind)->toBe(GalleryKind::Video)->and($video->path)->toEndWith('.mp4')->and($video->poster_path)->not->toBeNull();

    expect(fn () => app(SaveGalleryItem::class)->handle(null, ['kind' => 'video', 'title' => 'Bukan video'], UploadedFile::fake()->image('x.jpg'), null, $this->head))
        ->toThrow(ValidationException::class);

    Livewire::actingAs($this->head)->test(GalleryManager::class)
        ->call('edit', $photo->id)->set('title', 'Rapat evaluasi data')->call('save')->assertHasNoErrors()
        ->call('toggle', $photo->id, 'is_published');
    expect($photo->refresh()->title)->toBe('Rapat evaluasi data')->and($photo->is_published)->toBeFalse();

    app(DeleteGalleryItem::class)->handle($photo, $this->head);
    Storage::disk('local')->assertMissing([$photo->path, $photo->thumb_path]);

    // Barang bawaan: baris dihapus, berkas di public/ tetap ada.
    $bundled = GalleryItem::query()->where('source', GalleryItem::BUNDLED)->first();
    app(DeleteGalleryItem::class)->handle($bundled, $this->head);
    expect(is_file(public_path($bundled->path)))->toBeTrue();
});

it('hanya Kepala Lab yang bisa mengelola galeri', function () {
    $this->actingAs($this->head)->get(route('admin.gallery'))->assertOk()->assertSee(['Galeri Kegiatan', 'Tambah foto', 'Tambah video']);

    foreach ([User::factory()->dosen()->create(), User::factory()->laboran()->create(), User::factory()->mahasiswa()->create()] as $other) {
        $this->actingAs($other)->get(route('admin.gallery'))->assertForbidden();
        expect(fn () => app(SaveGalleryItem::class)->handle(null, ['kind' => 'photo', 'title' => 'Foto kegiatan'], UploadedFile::fake()->image('a.jpg'), null, $other))
            ->toThrow(AuthorizationException::class);
    }
});

test('unggahan sementara Livewire menerima video galeri sampai 20 MB', function () {
    expect(FileUploadConfiguration::rules())->toContain('max:20480')
        ->and(GalleryFiles::VIDEO_RULES)->toContain('max:'.GalleryFiles::MAX_UPLOAD_KB);
});

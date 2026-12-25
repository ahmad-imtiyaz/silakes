<?php

use App\Actions\Admin\ResetSiteImage;
use App\Actions\Admin\SaveSiteImage;
use App\Livewire\Admin\Appearance;
use App\Models\SiteImage;
use App\Models\User;
use App\Support\SiteImages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Storage::fake('local');
    $this->head = User::factory()->kepalaLab()->create();
});

it('hanya kepala lab yang bisa membuka dan mengganti gambar tampilan', function () {
    $this->actingAs($this->head)->get(route('admin.appearance'))->assertOk()
        ->assertSee('Pengaturan Tampilan')->assertSee('Ilustrasi beranda')->assertSee('Unit U-01 Administrasi Pelayanan');

    foreach ([User::factory()->dosen()->create(), User::factory()->laboran()->create(), User::factory()->mahasiswa()->create()] as $other) {
        $this->actingAs($other)->get(route('admin.appearance'))->assertForbidden();
        expect(fn () => app(SaveSiteImage::class)->handle('unit-u01', UploadedFile::fake()->image('a.jpg'), 'Foto meja loket', $other))
            ->toThrow(AuthorizationException::class);
    }
});

it('mengunggah foto: diperkecil ke 1600px, disimpan, dipakai halaman publik, lalu bisa dikembalikan', function () {
    $image = app(SaveSiteImage::class)->handle('unit-u01', UploadedFile::fake()->image('loket.jpg', 2400, 1500), 'Meja loket pendaftaran di lab', $this->head);

    expect($image->path)->toStartWith('site-images/')->toEndWith('.jpg')
        ->and($image->updated_by)->toBe($this->head->id);
    Storage::disk('local')->assertExists($image->path);
    [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($image->path));
    expect([$width, $height])->toBe([1600, 1000]);

    expect(site_image('unit-u01'))->toBe(route('site-image', ['file' => basename($image->path)]));
    $this->get(route('site-image', ['file' => basename($image->path)]))->assertOk()->assertHeader('Cache-Control');

    // Mengganti lagi menghapus berkas lama.
    $old = $image->path;
    $new = app(SaveSiteImage::class)->handle('unit-u01', UploadedFile::fake()->image('baru.png', 800, 500), 'Foto meja loket baru', $this->head);
    Storage::disk('local')->assertMissing($old);
    expect(SiteImage::query()->count())->toBe(1);

    // Hanya mengubah keterangan, tanpa berkas baru.
    app(SaveSiteImage::class)->handle('unit-u01', null, 'Keterangan yang diperbarui', $this->head);
    expect($new->fresh()->alt_text)->toBe('Keterangan yang diperbarui')->and($new->fresh()->path)->toBe($new->path);

    app(ResetSiteImage::class)->handle('unit-u01', $this->head);
    SiteImages::forget();
    expect(SiteImage::query()->count())->toBe(0)
        ->and(site_image('unit-u01'))->toBe(asset('images/unit-u01.jpg'));
    Storage::disk('local')->assertMissing($new->path);

    expect(Activity::query()->where('log_name', 'app')->whereIn('event', ['site_image_updated', 'site_image_reset'])->count())->toBe(4);
});

it('ilustrasi berlatar transparan disimpan sebagai PNG', function () {
    $image = app(SaveSiteImage::class)->handle('sambutan-dosen', UploadedFile::fake()->image('sambutan.png', 480, 320), 'Ilustrasi sambutan dosen', $this->head);

    expect($image->path)->toEndWith('.png');
});

it('menolak berkas bukan gambar, SVG, slot tak dikenal, dan keterangan kosong', function () {
    $save = fn (string $slot, ?UploadedFile $file, string $alt) => app(SaveSiteImage::class)->handle($slot, $file, $alt, $this->head);

    expect(fn () => $save('unit-u01', UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf'), 'Keterangan cukup'))->toThrow(ValidationException::class)
        ->and(fn () => $save('unit-u01', UploadedFile::fake()->createWithContent('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), 'Keterangan cukup'))->toThrow(ValidationException::class)
        ->and(fn () => $save('slot-palsu', UploadedFile::fake()->image('a.jpg'), 'Keterangan cukup'))->toThrow(ValidationException::class)
        ->and(fn () => $save('unit-u01', UploadedFile::fake()->image('a.jpg'), ''))->toThrow(ValidationException::class)
        ->and(fn () => $save('unit-u01', null, 'Keterangan cukup'))->toThrow(ValidationException::class);

    expect(SiteImage::query()->count())->toBe(0);
});

it('halaman tampilan bisa mengunggah lewat Livewire', function () {
    Livewire::actingAs($this->head)->test(Appearance::class)
        ->call('edit', 'hero-beranda')
        ->set('file', UploadedFile::fake()->image('beranda.png', 1920, 1440))
        ->set('altText', 'Suasana praktik di ruang lab terpadu')
        ->call('save')
        ->assertHasNoErrors();

    expect(SiteImages::has('hero-beranda'))->toBeTrue();
    $this->get('/')->assertOk()->assertSee(SiteImages::url('hero-beranda'));

    Livewire::actingAs($this->head)->test(Appearance::class)->call('restore', 'hero-beranda');
    expect(SiteImage::query()->where('slot', 'hero-beranda')->exists())->toBeFalse();
});

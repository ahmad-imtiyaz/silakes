<?php

use App\Actions\Lab\AddInventoryDocument;
use App\Actions\Lab\RemoveInventoryDocument;
use App\Enums\InventoryDocumentType;
use App\Enums\ItemCondition;
use App\Livewire\Lab\InventoryShow;
use App\Models\InventoryDocument;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
 * Dokumen pengadaan alat (Panduan Bab VII 7.1): dokumen penerimaan & berita acara pemeriksaan fungsi.
 */

beforeEach(function () {
    Storage::fake('local');
    $this->lab = User::factory()->laboran()->create(['name' => 'Laboran Satu']);
    $this->item = InventoryItem::query()->create([
        'code' => 'U03-001', 'name' => 'Komputer', 'quantity' => 10, 'condition' => ItemCondition::Good, 'qr_label' => 'U03-001',
    ]);
});

function pdfUpload(string $name = 'bast.pdf', int $kb = 120): UploadedFile
{
    return UploadedFile::fake()->create($name, $kb, 'application/pdf');
}

it('menyimpan dokumen penerimaan di disk privat dan mencatatnya di riwayat alat', function () {
    $document = app(AddInventoryDocument::class)->handle($this->item, [
        'type' => 'receipt', 'title' => 'BAST pengadaan komputer 2026', 'document_number' => '012/BAST/LAB/2026', 'document_date' => '2026-03-02',
    ], pdfUpload(), $this->lab);

    expect($document->type)->toBe(InventoryDocumentType::Receipt)
        ->and($document->path)->toStartWith('lab/dokumen/alat-'.$this->item->id.'/')
        ->and($document->original_name)->toBe('bast.pdf')
        ->and($document->uploaded_by)->toBe($this->lab->id);
    Storage::disk('local')->assertExists($document->path);

    $log = Activity::query()->where('event', 'inventory_document_added')->sole();
    expect($log->subject_id)->toBe($this->item->id)
        ->and($log->description)->toContain('BAST pengadaan komputer 2026');
});

it('menolak jenis berkas lain, berkas terlalu besar, dan tanggal di masa depan', function () {
    $add = fn (array $input, UploadedFile $file) => app(AddInventoryDocument::class)->handle($this->item, [
        'type' => 'function_check', 'title' => 'Uji fungsi komputer', ...$input,
    ], $file, $this->lab);

    expect(fn () => $add([], UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream')))->toThrow(ValidationException::class, 'PDF, JPG, atau PNG');
    expect(fn () => $add([], pdfUpload(kb: 6000)))->toThrow(ValidationException::class, '5 MB');
    expect(fn () => $add(['document_date' => now()->addDay()->toDateString()], pdfUpload()))->toThrow(ValidationException::class, 'masa depan');
    expect(fn () => $add(['type' => 'invoice'], pdfUpload()))->toThrow(ValidationException::class);

    expect(InventoryDocument::query()->count())->toBe(0);
});

it('hanya laboran yang boleh mengunggah dan menghapus dokumen', function () {
    $head = User::factory()->kepalaLab()->create();

    expect(fn () => app(AddInventoryDocument::class)->handle($this->item, ['type' => 'receipt', 'title' => 'BAST'], pdfUpload(), $head))
        ->toThrow(AuthorizationException::class);

    $document = app(AddInventoryDocument::class)->handle($this->item, ['type' => 'receipt', 'title' => 'BAST komputer'], pdfUpload(), $this->lab);

    expect(fn () => app(RemoveInventoryDocument::class)->handle($document, 'Salah unggah', $head))->toThrow(AuthorizationException::class);
    expect(fn () => app(RemoveInventoryDocument::class)->handle($document, ' ', $this->lab))->toThrow(ValidationException::class, 'alasan');

    app(RemoveInventoryDocument::class)->handle($document, 'Salah unggah, milik alat lain', $this->lab);

    expect(InventoryDocument::query()->count())->toBe(0)
        ->and(Activity::query()->where('event', 'inventory_document_removed')->sole()->properties['reason'])->toBe('Salah unggah, milik alat lain');
    Storage::disk('local')->assertMissing($document->path);
});

it('membuka berkas hanya untuk laboran dan Kepala Lab', function () {
    $document = app(AddInventoryDocument::class)->handle($this->item, ['type' => 'receipt', 'title' => 'BAST komputer'], pdfUpload(), $this->lab);
    $url = route('inventory.documents.show', $document);

    $this->actingAs($this->lab)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs(User::factory()->kepalaLab()->create())->get($url)->assertOk();
    $this->actingAs(User::factory()->dosen()->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->mahasiswa()->create())->get($url)->assertForbidden();
});

it('menampilkan kelengkapan dokumen dan mengunggah lewat halaman detail alat', function () {
    $page = Livewire::actingAs($this->lab)->test(InventoryShow::class, ['item' => $this->item])
        ->assertSee('Dokumen pengadaan')
        ->assertSee('Penerimaan: belum ada')
        ->assertSee('Pemeriksaan fungsi: belum ada');

    $page->call('openDocumentForm', 'function_check')
        ->assertSet('docType', 'function_check')
        ->set('docTitle', 'Berita acara uji fungsi komputer')
        ->set('docFile', pdfUpload('uji-fungsi.pdf'))
        ->call('addDocument')
        ->assertHasNoErrors()
        ->assertSee('Berita acara uji fungsi komputer')
        ->assertSee('Pemeriksaan fungsi: ada')
        ->assertSee('Penerimaan: belum ada');

    $document = InventoryDocument::query()->sole();
    $page->call('confirmRemoveDocument', $document->id)
        ->set('documentReason', 'Berkas salah alat')
        ->call('removeDocument')
        ->assertHasNoErrors()
        ->assertSee('Pemeriksaan fungsi: belum ada')
        ->assertSee('dihapus dari alat U03-001: Berkas salah alat'); // riwayat perubahan

    expect(InventoryDocument::query()->count())->toBe(0);
});

it('menampilkan tombol unggah hanya untuk laboran', function () {
    Livewire::actingAs(User::factory()->kepalaLab()->create())->test(InventoryShow::class, ['item' => $this->item])
        ->assertSee('Dokumen pengadaan')
        ->assertDontSee('Unggah dokumen');
});

<?php

namespace App\Livewire\Admin;

use App\Actions\Admin\DeleteGalleryItem;
use App\Actions\Admin\SaveGalleryItem;
use App\Enums\GalleryKind;
use App\Models\GalleryItem;
use App\Models\Unit;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * /admin/galeri (Langkah 25b): Kepala Lab mengelola foto & video kegiatan untuk beranda, /galeri, dan halaman unit.
 */
#[Title('Galeri Kegiatan')]
class GalleryManager extends Component
{
    use WithFileUploads;

    #[Url(as: 'unit', except: '')]
    public string $unitFilter = '';

    #[Locked]
    public ?int $editingId = null;

    public string $kind = 'photo';

    public string $title = '';

    public string $unitId = '';

    public string $position = '';

    public bool $isFeatured = false;

    public bool $isPublished = true;

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    /** @var TemporaryUploadedFile|null */
    public $poster = null;

    public function mount(): void
    {
        Gate::authorize('manage-site-images');
    }

    public function create(string $kind): void
    {
        $this->resetForm();
        $this->kind = GalleryKind::tryFrom($kind)?->value ?? GalleryKind::Photo->value;
        $this->unitId = $this->unitFilter !== '' && $this->unitFilter !== 'umum' ? $this->unitFilter : '';

        Flux::modal('gallery-form')->show();
    }

    public function edit(int $id): void
    {
        $item = GalleryItem::query()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $item->id;
        $this->kind = $item->kind->value;
        $this->title = $item->title;
        $this->unitId = (string) ($item->unit_id ?? '');
        $this->position = (string) $item->position;
        $this->isFeatured = $item->is_featured;
        $this->isPublished = $item->is_published;

        Flux::modal('gallery-form')->show();
    }

    public function save(SaveGalleryItem $save): void
    {
        $item = $this->editingId !== null ? GalleryItem::query()->findOrFail($this->editingId) : null;

        $save->handle($item, [
            'kind' => $this->kind,
            'title' => $this->title,
            'unit_id' => $this->unitId,
            'position' => $this->position,
            'is_featured' => $this->isFeatured,
            'is_published' => $this->isPublished,
        ], $this->file, $this->poster, $this->actor());

        Flux::modal('gallery-form')->close();
        Flux::toast($item === null ? 'Ditambahkan ke galeri.' : 'Perubahan galeri tersimpan.', variant: 'success');
        $this->resetForm();
    }

    public function toggle(int $id, string $field): void
    {
        abort_unless(in_array($field, ['is_featured', 'is_published'], true), 404);
        $item = GalleryItem::query()->findOrFail($id);

        app(SaveGalleryItem::class)->handle($item, [
            'title' => $item->title,
            'unit_id' => $item->unit_id,
            'position' => $item->position,
            'is_featured' => $field === 'is_featured' ? ! $item->is_featured : $item->is_featured,
            'is_published' => $field === 'is_published' ? ! $item->is_published : $item->is_published,
        ], null, null, $this->actor());
    }

    public function delete(int $id, DeleteGalleryItem $delete): void
    {
        $delete->handle(GalleryItem::query()->findOrFail($id), $this->actor());
        Flux::toast('Dihapus dari galeri.');
    }

    public function render(): View
    {
        $items = GalleryItem::query()->with('unit:id,code,name')
            ->when($this->unitFilter === 'umum', fn ($q) => $q->whereNull('unit_id'))
            ->when($this->unitFilter !== '' && $this->unitFilter !== 'umum', fn ($q) => $q->where('unit_id', (int) $this->unitFilter))
            ->orderBy('position')->orderBy('id')->get();
        $all = GalleryItem::query()->get(['id', 'is_featured', 'is_published', 'kind']);

        return view('livewire.admin.gallery-manager', [
            'items' => $items,
            'units' => Unit::query()->orderBy('code')->get(['id', 'code', 'name']),
            'stats' => [
                'total' => $all->count(),
                'published' => $all->where('is_published', true)->count(),
                'featured' => $all->where('is_featured', true)->where('is_published', true)->count(),
                'videos' => $all->where('kind', GalleryKind::Video)->count(),
            ],
            'editing' => $this->editingId !== null ? GalleryItem::query()->find($this->editingId) : null,
        ]);
    }

    public function previewUrl(): ?string
    {
        if (! $this->file instanceof TemporaryUploadedFile || ! $this->file->isPreviewable()) {
            return null;
        }

        try {
            return $this->file->temporaryUrl();
        } catch (\Throwable) {
            return null;
        }
    }

    private function resetForm(): void
    {
        $this->resetErrorBag();
        $this->reset('editingId', 'kind', 'title', 'unitId', 'position', 'isFeatured', 'isPublished', 'file', 'poster');
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

<?php

namespace App\Livewire\Admin;

use App\Actions\Admin\ResetSiteImage;
use App\Actions\Admin\SaveSiteImage;
use App\Models\SiteImage;
use App\Models\User;
use App\Support\SiteImages;
use App\Support\SiteImageSlots;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * /admin/tampilan (AGENT.md §8.4): Kepala Lab mengganti gambar bawaan per slot tanpa mengubah kode.
 */
#[Title('Pengaturan Tampilan')]
class Appearance extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $slot = '';

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    public string $altText = '';

    public function mount(): void
    {
        Gate::authorize('manage-site-images');
    }

    public function edit(string $slot): void
    {
        abort_unless(SiteImageSlots::exists($slot), 404);

        $this->resetErrorBag();
        $this->reset('file');
        $this->slot = $slot;
        $this->altText = SiteImage::query()->where('slot', $slot)->value('alt_text') ?? '';

        Flux::modal('image-form')->show();
    }

    public function save(SaveSiteImage $save): void
    {
        $this->resetErrorBag();
        $save->handle($this->slot, $this->file, $this->altText, $this->actor());

        $this->reset('file', 'altText', 'slot');
        Flux::modal('image-form')->close();
        Flux::toast('Gambar tersimpan dan langsung dipakai.', variant: 'success');
    }

    public function restore(string $slot, ResetSiteImage $reset): void
    {
        abort_unless(SiteImageSlots::exists($slot), 404);
        $reset->handle($slot, $this->actor());

        Flux::toast('Gambar dikembalikan ke bawaan.');
    }

    public function render(): View
    {
        $uploads = SiteImage::query()->with('updatedBy:id,name')->get()->keyBy('slot');

        return view('livewire.admin.appearance', [
            'groups' => collect(SiteImageSlots::ALL)->map(fn (array $meta, string $slot) => [...$meta, 'slot' => $slot])->groupBy('group'),
            'uploads' => $uploads,
            'current' => $this->slot !== '' ? [...SiteImageSlots::ALL[$this->slot], 'slot' => $this->slot] : null,
            'currentUpload' => $uploads->get($this->slot),
        ]);
    }

    /**
     * URL pratinjau berkas yang baru dipilih (sebelum disimpan).
     */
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

    public function imageUrl(string $slot): ?string
    {
        return SiteImages::available($slot) ? SiteImages::url($slot) : null;
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

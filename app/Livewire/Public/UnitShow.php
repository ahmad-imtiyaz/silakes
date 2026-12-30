<?php

namespace App\Livewire\Public;

use App\Models\GalleryItem;
use App\Models\Unit;
use App\Support\UnitCatalog;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman satu unit praktik: fokus kompetensi, yang bisa dipraktikkan, mata kuliah terkait, dan alat yang tersedia.
 */
#[Layout('layouts::public')]
class UnitShow extends Component
{
    #[Locked]
    public int $unitId;

    public function mount(string $code): void
    {
        $this->unitId = Unit::query()->where('code', strtoupper($code))->firstOrFail()->id;
    }

    public function render(): View
    {
        $unit = Unit::query()->with(['courses' => fn ($q) => $q->orderBy('code')])->findOrFail($this->unitId);

        return view('livewire.public.unit-show', [
            'unit' => $unit,
            'catalog' => UnitCatalog::for($unit->code),
            // Galeri unit: video lebih dulu (kotak tinggi), lalu foto; maks. 7 butir.
            'gallery' => GalleryItem::query()->published()->where('unit_id', $unit->id)->with('unit:id,code')->get()
                ->sortBy(fn (GalleryItem $item) => $item->isVideo() ? 0 : 1)->take(7)->values(),
            'galleryTotal' => GalleryItem::query()->where('is_published', true)->where('unit_id', $unit->id)->count(),
            'items' => $unit->inventoryItems()->with('room:id,name')->orderBy('code')->get(),
            'others' => Unit::query()->whereKeyNot($unit->id)->orderBy('code')->get(['id', 'code', 'name', 'color']),
        ])->title($unit->code.' '.$unit->name);
    }
}

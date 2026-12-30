<?php

namespace App\Livewire\Public;

use App\Models\GalleryItem;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * /galeri (Langkah 25b): foto & video kegiatan lab, bisa disaring per unit atau kegiatan umum.
 */
#[Layout('layouts::public')]
#[Title('Galeri Kegiatan')]
class Gallery extends Component
{
    #[Url(as: 'unit', except: '')]
    public string $unit = '';

    public function render(): View
    {
        $all = GalleryItem::query()->published()->with('unit:id,code,name')->get();
        $units = Unit::query()->orderBy('code')->get(['id', 'code', 'name']);
        $code = strtoupper($this->unit);

        $items = match (true) {
            $code === '' => $all,
            $code === 'UMUM' => $all->whereNull('unit_id')->values(),
            default => $all->filter(fn (GalleryItem $item) => $item->unit?->code === $code)->values(),
        };

        $chips = collect([['value' => '', 'label' => 'Semua', 'count' => $all->count()]])
            ->concat($units->map(fn (Unit $unit) => ['value' => strtolower($unit->code), 'label' => $unit->code, 'title' => $unit->name, 'count' => $all->where('unit_id', $unit->id)->count()])
                ->filter(fn (array $chip) => $chip['count'] > 0))
            ->push(['value' => 'umum', 'label' => 'Kegiatan umum', 'count' => $all->whereNull('unit_id')->count()]);

        return view('livewire.public.gallery', [
            'items' => $items,
            'chips' => $chips,
            'active' => strtolower($this->unit),
            'activeUnit' => $units->firstWhere('code', $code),
        ]);
    }
}

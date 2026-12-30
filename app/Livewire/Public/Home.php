<?php

namespace App\Livewire\Public;

use App\Lab\PublicSchedule;
use App\Models\Course;
use App\Models\GalleryItem;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Beranda publik (AGENT.md §6, deck hal. 7): profil lab, enam unit praktik, jadwal terdekat, ajakan masuk.
 */
#[Layout('layouts::public')]
#[Title('Laboratorium Simulasi Administrasi Kesehatan')]
class Home extends Component
{
    public function render(): View
    {
        $now = CarbonImmutable::now();

        // Galeri beranda: maks. 2 video (kotak tinggi) + 5 foto pilihan Kepala Lab, urutan tampil = urutan lightbox.
        $featured = GalleryItem::query()->published()->where('is_featured', true)->with('unit:id,code')->get();
        $videos = $featured->filter->isVideo()->take(2)->values();
        $photos = $featured->reject->isVideo()->take(5)->values();

        return view('livewire.public.home', [
            'gallery' => collect([$videos->get(0), $photos->get(0), $videos->get(1)])->filter()->concat($photos->slice(1))->values(),
            'galleryCount' => GalleryItem::query()->where('is_published', true)->count(),
            'units' => Unit::query()->orderBy('code')->get(),
            'stats' => [
                'units' => Unit::query()->count(),
                'courses' => Course::query()->count(),
                'items' => InventoryItem::query()->count(),
                'rooms' => Room::query()->count(),
            ],
            'upcoming' => PublicSchedule::between($now, $now->addDays(14)->endOfDay())->take(4),
            'rooms' => Room::query()->pluck('name', 'id'),
        ]);
    }
}

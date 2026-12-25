<?php

namespace App\Livewire\Public;

use App\Lab\PublicSchedule;
use App\Models\Course;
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

        return view('livewire.public.home', [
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

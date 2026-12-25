<?php

namespace App\Livewire\Public;

use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Daftar enam unit praktik (Panduan Bab II 2.3) dengan status ketersediaannya di aplikasi.
 */
#[Layout('layouts::public')]
#[Title('Unit Praktik')]
class UnitIndex extends Component
{
    public function render(): View
    {
        return view('livewire.public.unit-index', [
            'units' => Unit::query()->withCount(['courses', 'inventoryItems'])->orderBy('code')->get(),
        ]);
    }
}

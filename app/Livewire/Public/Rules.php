<?php

namespace App\Livewire\Public;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Tata tertib, keselamatan, dan etika lab (Panduan Bab 3.1, 6.2, 8.1–8.4) untuk umum.
 */
#[Layout('layouts::public')]
#[Title('Tata Tertib Lab')]
class Rules extends Component
{
    public function render(): View
    {
        return view('livewire.public.rules');
    }
}

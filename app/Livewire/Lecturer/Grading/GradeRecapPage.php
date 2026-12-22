<?php

namespace App\Livewire\Lecturer\Grading;

use App\Grading\GradeRecap;
use App\Models\PracticumSession;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Rekap nilai satu sesi: satu baris per mahasiswa, siap diekspor ke Excel/CSV atau dicetak.
 */
class GradeRecapPage extends Component
{
    public PracticumSession $session;

    public function mount(PracticumSession $session): void
    {
        Gate::authorize('manage', $session);

        $this->session = $session;
    }

    public function render(): View
    {
        return view('livewire.lecturer.grading.grade-recap-page', [
            'recap' => GradeRecap::for($this->session),
        ])->title('Rekap nilai · Kelas '.$this->session->practicumClass->name);
    }
}

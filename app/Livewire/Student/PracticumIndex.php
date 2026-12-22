<?php

namespace App\Livewire\Student;

use App\Support\PracticumSessions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Praktikum')]
class PracticumIndex extends Component
{
    use WithPagination;

    public function render(): View
    {
        return view('livewire.student.practicum-index', [
            'sessions' => PracticumSessions::forStudent(auth()->user())->orderByDesc('starts_at')->paginate(12),
        ]);
    }
}

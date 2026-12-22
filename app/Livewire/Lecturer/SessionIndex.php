<?php

namespace App\Livewire\Lecturer;

use App\Support\PracticumSessions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Sesi Praktikum')]
class SessionIndex extends Component
{
    use WithPagination;

    public function render(): View
    {
        return view('livewire.lecturer.session-index', [
            'sessions' => PracticumSessions::forLecturer(auth()->user())->orderByDesc('starts_at')->paginate(15),
        ]);
    }
}

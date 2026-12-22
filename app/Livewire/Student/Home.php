<?php

namespace App\Livewire\Student;

use App\Enums\SessionStatus;
use App\Models\PracticumSession;
use App\Support\PracticumSessions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read Collection<int, PracticumSession> $upcoming
 */
#[Title('Beranda Mahasiswa')]
class Home extends Component
{
    /**
     * Sesi yang sedang berjalan atau akan datang.
     *
     * @return Collection<int, PracticumSession>
     */
    #[Computed]
    public function upcoming(): Collection
    {
        return PracticumSessions::forStudent(auth()->user())
            ->whereIn('status', [SessionStatus::Planned->value, SessionStatus::Ready->value, SessionStatus::Running->value])
            ->orderByRaw("CASE WHEN status = 'running' THEN 0 ELSE 1 END")
            ->orderBy('starts_at')
            ->limit(6)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.student.home', [
            'running' => $this->upcoming->firstWhere('status', SessionStatus::Running),
        ]);
    }
}

<?php

namespace App\Livewire\Lecturer;

use App\Enums\SessionStatus;
use App\Models\PracticumSession;
use App\Practicum\SessionMonitor;
use App\Support\PracticumSessions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Menu "Pantau Sesi" (deck hal. 8): sesi yang sedang berjalan atau siap dibuka, plus sesi yang baru ditutup.
 */
#[Title('Pantau Sesi')]
class MonitorIndex extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        $live = PracticumSessions::forLecturer($user)
            ->whereIn('status', [SessionStatus::Running->value, SessionStatus::Ready->value])
            ->orderByRaw("case when status = 'running' then 0 else 1 end")->orderBy('starts_at')
            ->get();
        $recent = PracticumSessions::forLecturer($user)
            ->where('status', SessionStatus::Closed->value)
            ->where('ends_at', '>=', now()->subDays(7))
            ->orderByDesc('starts_at')->limit(6)->get();

        return view('livewire.lecturer.monitor-index', [
            'live' => $live,
            'recent' => $recent,
            'totals' => $live->filter(fn (PracticumSession $s) => $s->status === SessionStatus::Running)
                ->mapWithKeys(fn (PracticumSession $s) => [$s->id => (new SessionMonitor($s))->totals()])->all(),
        ]);
    }
}

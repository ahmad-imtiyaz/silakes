<?php

namespace App\Livewire\Student;

use App\Actions\Practicum\CheckInAttendance;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use App\Models\PracticumSession;
use App\Models\SimWorkspace;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * @property-read ?SimWorkspace $workspace
 * @property-read ?Attendance $attendance
 */
class PracticumShow extends Component
{
    public PracticumSession $session;

    public string $code = '';

    public function mount(PracticumSession $session): void
    {
        Gate::authorize('view', $session);

        $this->session = $session->load(['scenario.steps', 'scenario.course', 'practicumClass.lecturer', 'room']);
    }

    #[Computed]
    public function workspace(): ?SimWorkspace
    {
        return $this->session->workspaces()
            ->with(['owner', 'roleAssignments'])
            ->get()
            ->first(fn (SimWorkspace $workspace) => $workspace->hasMember(auth()->user()));
    }

    #[Computed]
    public function attendance(): ?Attendance
    {
        return $this->session->attendances()->where('user_id', auth()->id())->first();
    }

    public function checkIn(CheckInAttendance $checkIn): void
    {
        $this->validate(['code' => ['required', 'string', 'max:12']], attributes: ['code' => 'kode presensi']);

        try {
            $checkIn->handle($this->session->refresh(), auth()->user(), $this->code);
        } catch (BusinessRuleException $e) {
            $this->addError('code', $e->getMessage());

            return;
        }

        $this->reset('code');
        unset($this->attendance);
        Flux::toast('Presensi tercatat. Selamat praktik!', variant: 'success');
    }

    public function render(): View
    {
        $this->session->refresh();

        return view('livewire.student.practicum-show', [
            'canEnter' => $this->session->status === SessionStatus::Running
                && $this->workspace !== null
                && $this->workspace->rolesFor(auth()->user()) !== [],
        ])->title($this->session->scenario->title);
    }
}

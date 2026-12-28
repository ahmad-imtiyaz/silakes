<?php

namespace App\Livewire\Lecturer;

use App\Actions\Practicum\DeleteSessionObservation;
use App\Actions\Practicum\RecordSessionObservation;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PracticumSession;
use App\Models\SessionObservation;
use App\Practicum\SessionMonitor;
use Flux\Flux;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pantau Sesi langsung (docs/erd/15-pantau-sesi.md): progres setiap kelompok diperbarui tiap 10 detik
 * selama sesi berjalan, plus catatan observasi dosen.
 *
 * @property-read SessionMonitor $monitor
 */
class SessionMonitorPage extends Component
{
    public PracticumSession $session;

    /** Saringan aliran aktivitas: id ruang simulasi, kosong = semua kelompok. */
    #[Url(as: 'kelompok')]
    public string $feedGroup = '';

    public bool $paused = false;

    public string $obsNote = '';

    /** Kelompok catatan observasi, kosong = seluruh kelas. */
    public string $obsWorkspace = '';

    public function mount(PracticumSession $session): void
    {
        Gate::authorize('manage', $session);

        $this->session = $session;
    }

    #[Computed]
    public function monitor(): SessionMonitor
    {
        return new SessionMonitor($this->session);
    }

    public function togglePause(): void
    {
        $this->paused = ! $this->paused;
    }

    public function canObserve(): bool
    {
        return in_array($this->session->status, [SessionStatus::Ready, SessionStatus::Running, SessionStatus::Closed], true);
    }

    public function openObservation(?int $workspaceId = null): void
    {
        $this->obsNote = '';
        $this->obsWorkspace = $workspaceId !== null ? (string) $workspaceId : '';
        $this->resetValidation();
        Flux::modal('observation')->show();
    }

    public function saveObservation(RecordSessionObservation $record): void
    {
        $this->attempt(function () use ($record) {
            $record->handle($this->session, auth()->user(), $this->obsNote, ctype_digit($this->obsWorkspace) ? (int) $this->obsWorkspace : null);
            $this->obsNote = '';
            Flux::modal('observation')->close();
            Flux::toast('Catatan observasi disimpan.', variant: 'success');
        });
    }

    public function deleteObservation(int $id, DeleteSessionObservation $delete): void
    {
        $observation = SessionObservation::query()->whereKey($id)->where('practicum_session_id', $this->session->id)->first();
        if ($observation === null) {
            return;
        }

        $this->attempt(function () use ($delete, $observation) {
            $delete->handle($observation, auth()->user());
            Flux::toast('Catatan observasi dihapus.');
        });
    }

    public function render(): View
    {
        $feedGroup = ctype_digit($this->feedGroup) ? (int) $this->feedGroup : null;
        $names = $this->monitor->groupNames();
        if ($feedGroup !== null && ! isset($names[$feedGroup])) {
            $feedGroup = null;
        }

        return view('livewire.lecturer.session-monitor', [
            'totals' => $this->monitor->totals(),
            'groups' => $this->monitor->groups(),
            'stepSummary' => $this->monitor->stepSummary(),
            'outputs' => $this->monitor->outputs(),
            'feed' => $this->monitor->feed($feedGroup),
            'groupNames' => $names,
            'observations' => $this->monitor->observations(),
            'live' => $this->monitor->isLive(),
            'refreshedAt' => now(),
        ])->title('Pantau Sesi');
    }

    private function attempt(callable $action): void
    {
        try {
            $action();
        } catch (BusinessRuleException|AuthorizationException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');
        }
    }
}

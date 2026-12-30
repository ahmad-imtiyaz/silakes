<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\RecordQualityActionEvidence;
use App\Actions\Simulation\Quality\VerifyQualityAction;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Quality\Concerns\CreatesQualityActions;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityUnit;
use App\Models\SimWorkspace;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityActionSources;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-04 "Tindak Lanjut Perbaikan" (Bu Arum: "Menetapkan penanggung jawab dan tenggat, mencatat bukti
 * pelaksanaan, lalu menilai efektivitas tindakan"). Satu daftar untuk semua sumber: indikator, insiden,
 * RCA, temuan audit, risiko, FMEA, manual.
 */
class ActionIndex extends Component
{
    use CreatesQualityActions;
    use InteractsWithSimulation;
    use WithPagination;

    public const STATUS_FILTERS = ['' => 'Semua status', 'aktif' => 'Belum ditutup', 'terlambat' => 'Lewat tenggat', 'open' => 'Dikerjakan', 'awaiting_verification' => 'Menunggu verifikasi', 'closed' => 'Ditutup efektif'];

    #[Url(as: 'status')]
    public string $status = 'aktif';

    #[Url(as: 'sumber')]
    public string $source = '';

    #[Url(as: 'unit')]
    public string $unit = '';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $selectedId = null;

    public string $evidence = '';

    public string $evidenceDoc = '';

    public string $verdict = '1';

    public string $verifyNote = '';

    public string $newDue = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensure();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'source', 'unit', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function createManual(): void
    {
        $this->startAction(QualityActionSource::Manual);
    }

    public function openEvidence(int $action): void
    {
        $this->selectedId = SimQualityAction::query()->findOrFail($action)->id;
        $this->resetValidation();
        $this->evidence = '';
        $this->evidenceDoc = '';
        Flux::modal('action-evidence')->show();
    }

    public function saveEvidence(RecordQualityActionEvidence $record): void
    {
        $action = SimQualityAction::query()->findOrFail($this->selectedId);
        if ($this->attempt(fn () => $record->handle($action, $this->evidence, $this->evidenceDoc)) !== null) {
            Flux::modal('action-evidence')->close();
            Flux::toast('Menunggu penilaian efektivitas.', heading: "Bukti {$action->action_number} dicatat", variant: 'success');
        }
    }

    public function openVerify(int $action): void
    {
        $this->selectedId = SimQualityAction::query()->findOrFail($action)->id;
        $this->resetValidation();
        $this->verdict = '1';
        $this->verifyNote = '';
        $this->newDue = today()->addDays(14)->toDateString();
        Flux::modal('action-verify')->show();
    }

    public function saveVerify(VerifyQualityAction $verify): void
    {
        $action = SimQualityAction::query()->findOrFail($this->selectedId);
        $effective = $this->verdict === '1';
        if ($this->attempt(fn () => $verify->handle($action, $effective, $this->verifyNote, $this->newDue)) !== null) {
            Flux::modal('action-verify')->close();
            Flux::toast($effective ? 'Tindakan ditutup efektif.' : 'Tindakan kembali dikerjakan dengan tenggat baru.', heading: $action->action_number, variant: 'success');
        }
    }

    public function openHistory(int $action): void
    {
        $this->selectedId = SimQualityAction::query()->findOrFail($action)->id;
        Flux::modal('action-history')->show();
    }

    public function render(): View
    {
        $base = SimQualityAction::query();
        $actions = SimQualityAction::query()->with(['pic:id,name', 'unit:id,name'])
            ->when($this->status === 'aktif', fn ($q) => $q->where('status', '!=', QualityActionStatus::Closed->value))
            ->when($this->status === 'terlambat', fn ($q) => $q->overdue())
            ->when(QualityActionStatus::tryFrom($this->status), fn ($q, QualityActionStatus $s) => $q->where('status', $s->value))
            ->when(QualityActionSource::tryFrom($this->source), fn ($q, QualityActionSource $s) => $q->where('source_type', $s->value))
            ->when($this->unit !== '', fn ($q) => $q->where('sim_quality_unit_id', (int) $this->unit))
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w->where('action_number', 'like', '%'.trim($this->search).'%')->orWhere('title', 'like', '%'.trim($this->search).'%')->orWhere('source_label', 'like', '%'.trim($this->search).'%')))
            ->orderByRaw("case status when 'awaiting_verification' then 0 when 'open' then 1 else 2 end")->orderBy('due_on')->orderBy('id')
            ->paginate(20);

        $selected = $this->selectedId !== null ? SimQualityAction::query()->with(['events.user:id,name', 'pic:id,name', 'unit:id,name'])->find($this->selectedId) : null;

        return $this->simView('livewire.simulation.quality.action-index', 'Tindak Lanjut Perbaikan', [
            'actions' => $actions,
            'sourceUrls' => $actions->getCollection()->mapWithKeys(fn (SimQualityAction $a) => [$a->id => QualityActionSources::url($a, $this->workspace)]),
            'canVerify' => $actions->getCollection()->mapWithKeys(fn (SimQualityAction $a) => [$a->id => QualityActionSources::canVerify($a)]),
            'canVerifyAny' => QualityAccess::allows(SimAbility::VerifyQualityActions) || QualityAccess::allows(SimAbility::ManageAudits),
            'canEvidence' => QualityAccess::allows(SimAbility::RecordActionEvidence),
            'canCreateManual' => QualityActionSources::canCreate(QualityActionSource::Manual),
            'selected' => $selected,
            'counts' => [
                'all' => (clone $base)->count(),
                'open' => (clone $base)->where('status', QualityActionStatus::Open->value)->count(),
                'awaiting' => (clone $base)->where('status', QualityActionStatus::AwaitingVerification->value)->count(),
                'overdue' => (clone $base)->overdue()->count(),
                'closed' => (clone $base)->where('status', QualityActionStatus::Closed->value)->count(),
            ],
            'sources' => QualityActionSource::cases(),
            'units' => SimQualityUnit::query()->orderBy('position')->get(['id', 'name']),
            ...$this->actionFormData(),
        ]);
    }
}

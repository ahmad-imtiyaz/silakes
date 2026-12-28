<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Puskesmas\RecordVisitToProgram;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimProgram;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\Examiners;
use App\Simulation\Puskesmas\PuskesmasAccess;
use App\Simulation\Puskesmas\VisitRegister;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu "Pendaftaran & Pelayanan Dasar" (dokumen Bu Arum U-06: "Catat kunjungan fiktif, jenis pelayanan,
 * petugas, status, dan rujukan keluar. Hubungkan kunjungan pasien dengan catatan program bila relevan."
 * Keluaran: "Register kunjungan dan rujukan"). Pendaftaran dan pelayanan memakai halaman U-01
 * (keputusan user 29 Des 2026); halaman ini register-nya beserta tombol "Catat ke program".
 */
class ServiceRegister extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = ['kunjungan' => 'Register kunjungan', 'rujukan' => 'Rujukan keluar'];

    #[Url(as: 'tab')]
    public string $tab = 'kunjungan';

    #[Url(as: 'mulai')]
    public string $from = '';

    #[Url(as: 'sampai')]
    public string $to = '';

    #[Url(as: 'poli')]
    public string $unit = '';

    #[Url(as: 'petugas')]
    public string $examiner = '';

    #[Url(as: 'status')]
    public string $status = '';

    #[Locked]
    public ?int $recordVisitId = null;

    public string $recordProgram = '';

    public string $recordKind = '';

    public string $recordNote = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure(services: true);

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'kunjungan';
        }

        [$from, $to] = VisitRegister::period($this->from, $this->to);
        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'from', 'to', 'unit', 'examiner', 'status'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Program yang cocok untuk pasien kunjungan (kelompok sasaran pasien = kelompok sasaran program).
     *
     * @return Collection<int, SimProgram>
     */
    private function programsFor(?SimVisit $visit): Collection
    {
        if ($visit === null) {
            return collect();
        }

        $groups = SimProgramTarget::query()->active()->where('sim_patient_id', $visit->sim_patient_id)->pluck('target_group');

        return SimProgram::query()->where('is_active', true)->whereIn('target_group', $groups)->orderBy('code')->get();
    }

    public function openRecordForm(int $visit): void
    {
        if (! PuskesmasAccess::allows(SimAbility::RecordProgramActivities)) {
            return;
        }

        $model = SimVisit::query()->findOrFail($visit);
        $programs = $this->programsFor($model);
        $this->resetValidation();
        $this->recordVisitId = $model->id;
        $first = $programs->first();
        $this->recordProgram = (string) $first?->id;
        $this->recordKind = (string) ($first?->activity_kinds[0]['code'] ?? '');
        $this->recordNote = '';

        Flux::modal('record-to-program')->show();
    }

    public function updatedRecordProgram(): void
    {
        $program = SimProgram::query()->find((int) $this->recordProgram);
        $this->recordKind = (string) ($program?->activity_kinds[0]['code'] ?? '');
    }

    public function recordToProgram(RecordVisitToProgram $record): void
    {
        $visit = SimVisit::query()->findOrFail((int) $this->recordVisitId);
        $program = SimProgram::query()->find((int) $this->recordProgram);

        if ($program === null) {
            $this->addError('recordProgram', 'Pilih program.');

            return;
        }

        $participant = $this->attempt(fn () => $record->handle($visit, $program, $this->recordKind, $this->recordNote));

        if ($participant instanceof SimActivityParticipant) {
            Flux::modal('record-to-program')->close();
            Flux::toast("Kunjungan {$visit->visit_number} dicatat ke {$program->activityKindName($this->recordKind)} ({$participant->activity->activity_number}).", variant: 'success');
        }
    }

    public function render(): View
    {
        PuskesmasAccess::ensure(services: true);
        [$from, $to] = VisitRegister::period($this->from, $this->to);
        $canRecord = PuskesmasAccess::allows(SimAbility::RecordProgramActivities);

        $visits = $this->tab === 'kunjungan' ? VisitRegister::visits($from, $to, $this->unit, $this->examiner, $this->status)->paginate(20) : null;
        $referrals = $this->tab === 'rujukan' ? VisitRegister::referrals($from, $to, $this->unit, $this->examiner)->paginate(20) : null;
        $pageVisits = $visits !== null ? collect($visits->items()) : collect();
        $all = VisitRegister::visits($from, $to)->get();
        $targetsByPatient = VisitRegister::targetsByPatient($all);
        $recordVisit = $this->recordVisitId !== null ? SimVisit::query()->with('patient')->find($this->recordVisitId) : null;

        return $this->simView('livewire.simulation.puskesmas.service-register', 'Pendaftaran & Pelayanan Dasar', [
            'tabs' => self::TABS,
            'visits' => $visits,
            'referrals' => $referrals,
            'targets' => $targetsByPatient,
            'recorded' => VisitRegister::recordedByVisit($pageVisits),
            'units' => SimServiceUnit::query()->whereHas('visits')->orderBy('code')->get(),
            'examiners' => Examiners::constrain(SimEmployee::query(), $this->workspace)->orderBy('name')->get(),
            'statuses' => VisitStatus::cases(),
            'period' => [$from, $to],
            'stats' => [
                'visits' => $all->where('status', '!=', VisitStatus::Cancelled)->count(),
                'done' => $all->where('status', VisitStatus::Done)->count(),
                'referred' => $all->filter(fn (SimVisit $visit) => $visit->referrals->isNotEmpty())->count(),
                'program' => $all->filter(fn (SimVisit $visit) => $targetsByPatient->has($visit->sim_patient_id))->count(),
            ],
            'canRecord' => $canRecord,
            'canRegister' => PuskesmasAccess::allows(SimAbility::RegisterVisit),
            'canServe' => PuskesmasAccess::allows(SimAbility::ServeVisit),
            'recordVisit' => $recordVisit,
            'recordPrograms' => $canRecord ? $this->programsFor($recordVisit) : collect(),
        ]);
    }
}

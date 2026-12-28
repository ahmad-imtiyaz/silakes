<?php

namespace App\Livewire\Simulation\Puskesmas;

use App\Actions\Simulation\Puskesmas\CreateProgramEvaluation;
use App\Enums\FollowUpStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimFollowUpAction;
use App\Models\Simulation\SimProgramEvaluation;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\SimWorkspace;
use App\Simulation\Puskesmas\PuskesmasAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Evaluasi & Tindak Lanjut" (dokumen Bu Arum U-06: "Bandingkan capaian dengan target, analisis kendala
 * per wilayah, susun RTL, penanggung jawab, batas waktu, dan status." Keluaran: "Lembar evaluasi dan RTL").
 * Tab Lembar evaluasi = daftar EVL- per indikator + bulan; tab RTL = semua RTL dengan status dan batas waktu.
 */
class EvaluationIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['lembar' => 'Lembar evaluasi', 'rtl' => 'Rencana tindak lanjut (RTL)'];

    #[Url(as: 'tab')]
    public string $tab = 'lembar';

    #[Url(as: 'status')]
    public string $status = '';

    public string $newIndicator = '';

    public string $newMonth = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        PuskesmasAccess::ensure();

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'lembar';
        }
    }

    public function openCreate(): void
    {
        if (! PuskesmasAccess::allows(SimAbility::ManageProgramEvaluations)) {
            return;
        }

        $this->resetValidation();
        $this->newIndicator = (string) SimProgramIndicator::query()->where('is_active', true)->orderBy('code')->value('id');
        $this->newMonth = now()->subMonthNoOverflow()->format('Y-m');

        Flux::modal('evaluation-create')->show();
    }

    public function create(CreateProgramEvaluation $create): void
    {
        $indicator = SimProgramIndicator::query()->find((int) $this->newIndicator);
        $evaluation = $this->attempt(function () use ($create, $indicator): SimProgramEvaluation {
            if ($indicator === null) {
                throw new BusinessRuleException('Pilih indikator yang dievaluasi.');
            }

            return $create->handle($indicator, $this->newMonth);
        });

        if ($evaluation instanceof SimProgramEvaluation) {
            Flux::modal('evaluation-create')->close();
            Flux::toast("Lembar {$evaluation->evaluation_number} disusun. Tulis kendala per desa dan RTL.", variant: 'success');
            $this->redirectRoute('sim.puskesmas.evaluation', [$this->workspace, $evaluation->id], navigate: true);
        }
    }

    public function render(): View
    {
        PuskesmasAccess::ensure();
        $data = [
            'tabs' => self::TABS,
            'canManage' => PuskesmasAccess::allows(SimAbility::ManageProgramEvaluations),
            'indicators' => SimProgramIndicator::query()->with('program')->where('is_active', true)->orderBy('code')->get(),
        ];

        if ($this->tab === 'lembar') {
            $data['evaluations'] = SimProgramEvaluation::query()->with(['indicator.program', 'preparer:id,name'])->withCount('followUps')
                ->orderByDesc('period_start')->orderByDesc('id')->get();
        } else {
            $actions = SimFollowUpAction::query()->with(['evaluation.indicator', 'region', 'pic'])
                ->when(FollowUpStatus::tryFrom($this->status) !== null, fn ($q) => $q->where('status', $this->status))
                ->orderBy('due_on')->get();
            $data += [
                'actions' => $actions,
                'statuses' => FollowUpStatus::cases(),
                'overdue' => $actions->filter(fn (SimFollowUpAction $action) => $action->isOverdue())->count(),
            ];
        }

        return $this->simView('livewire.simulation.puskesmas.evaluation-index', 'Evaluasi & Tindak Lanjut', $data);
    }
}

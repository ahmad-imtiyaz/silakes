<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\DeleteFmeaMode;
use App\Actions\Simulation\Quality\FinalizeFmeaSheet;
use App\Actions\Simulation\Quality\RescoreFmeaMode;
use App\Actions\Simulation\Quality\SaveFmeaMode;
use App\Actions\Simulation\Quality\SaveFmeaSheet;
use App\Enums\FmeaStatus;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Quality\Concerns\CreatesQualityActions;
use App\Models\Simulation\SimFmeaMode;
use App\Models\Simulation\SimFmeaSheet;
use App\Models\Simulation\SimQualityAction;
use App\Models\SimWorkspace;
use App\Simulation\Quality\FmeaPriority;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityActionSources;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Lembar FMEA: langkah proses, mode kegagalan dengan S × O × D = RPN, prioritas (RPN ≥ 100 atau S ≥ 9) wajib
 * punya tindakan mitigasi sebelum final, lalu skor ulang setelah tindakan ditutup efektif.
 */
class FmeaShow extends Component
{
    use CreatesQualityActions;
    use InteractsWithSimulation;

    #[Locked]
    public int $sheetId;

    /** @var array<string, string> */
    public array $sheet = [];

    #[Locked]
    public ?int $modeId = null;

    /** @var array<string, string> */
    public array $mode = [];

    /** @var array<string, string> */
    public array $rescore = [];

    public function mount(SimWorkspace $workspace, int $fmea): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensure();
        $this->sheetId = SimFmeaSheet::query()->findOrFail($fmea)->id;
    }

    private function model(): SimFmeaSheet
    {
        return SimFmeaSheet::query()->with('modes')->findOrFail($this->sheetId);
    }

    public function editSheet(): void
    {
        $sheet = $this->model();
        $this->resetValidation();
        $this->sheet = [
            'process' => $sheet->process,
            'scope' => (string) $sheet->scope,
            'team' => (string) $sheet->team,
            'steps' => implode("\n", $sheet->steps ?? []),
            'change_effective_on' => (string) $sheet->change_effective_on?->toDateString(),
        ];
        Flux::modal('fmea-sheet')->show();
    }

    public function saveSheet(SaveFmeaSheet $save): void
    {
        if ($this->attempt(fn () => $save->handle($this->model(), $this->sheet), 'Lembar FMEA diperbarui.') !== null) {
            Flux::modal('fmea-sheet')->close();
        }
    }

    public function addMode(int $step = 0): void
    {
        $steps = $this->model()->steps ?? [];
        $this->modeId = null;
        $this->resetValidation();
        $this->mode = ['process_step' => $steps[$step] ?? ($steps[0] ?? ''), 'failure_mode' => '', 'effect' => '', 'cause' => '', 'controls' => '', 'severity' => '', 'occurrence' => '', 'detection' => ''];
        Flux::modal('fmea-mode')->show();
    }

    public function editMode(int $mode): void
    {
        $model = $this->model()->modes->firstWhere('id', $mode) ?? abort(404);
        $this->modeId = $model->id;
        $this->resetValidation();
        $this->mode = [
            'process_step' => $model->process_step,
            'failure_mode' => $model->failure_mode,
            'effect' => $model->effect,
            'cause' => $model->cause,
            'controls' => (string) $model->controls,
            'severity' => (string) $model->severity,
            'occurrence' => (string) $model->occurrence,
            'detection' => (string) $model->detection,
        ];
        Flux::modal('fmea-mode')->show();
    }

    public function saveMode(SaveFmeaMode $save): void
    {
        $sheet = $this->model();
        $mode = $this->attempt(fn () => $save->handle($sheet, $this->modeId ? $sheet->modes->firstWhere('id', $this->modeId) : null, $this->mode));
        if ($mode instanceof SimFmeaMode) {
            Flux::modal('fmea-mode')->close();
            Flux::toast(FmeaPriority::requiresAction($mode->severity, $mode->rpn) ? 'Prioritas: buat tindakan mitigasi sebelum lembar difinalkan.' : 'Di bawah ambang prioritas.', heading: "Mode #{$mode->position}: RPN {$mode->severity} × {$mode->occurrence} × {$mode->detection} = {$mode->rpn}", variant: 'success');
        }
    }

    public function deleteMode(int $mode, DeleteFmeaMode $delete): void
    {
        $model = $this->model()->modes->firstWhere('id', $mode);
        if ($model !== null) {
            $this->attempt(fn () => $delete->handle($model) ?? true, 'Mode kegagalan dihapus.');
        }
    }

    public function actionForMode(int $mode): void
    {
        $model = $this->model()->modes->firstWhere('id', $mode);
        if ($model !== null) {
            $this->startAction(QualityActionSource::FmeaMode, $model->id);
        }
    }

    public function openRescore(int $mode): void
    {
        $model = $this->model()->modes->firstWhere('id', $mode) ?? abort(404);
        $this->modeId = $model->id;
        $this->resetValidation();
        $this->rescore = ['severity' => (string) ($model->after_severity ?? $model->severity), 'occurrence' => (string) ($model->after_occurrence ?? ''), 'detection' => (string) ($model->after_detection ?? '')];
        Flux::modal('fmea-rescore')->show();
    }

    public function saveRescore(RescoreFmeaMode $rescore): void
    {
        $model = $this->model()->modes->firstWhere('id', $this->modeId);
        $done = $model ? $this->attempt(fn () => $rescore->handle($model, $this->rescore['severity'] ?? null, $this->rescore['occurrence'] ?? null, $this->rescore['detection'] ?? null)) : null;
        if ($done instanceof SimFmeaMode) {
            Flux::modal('fmea-rescore')->close();
            Flux::toast("RPN {$done->rpn} → {$done->after_rpn}", heading: "Skor ulang mode #{$done->position}", variant: 'success');
        }
    }

    public function finalize(FinalizeFmeaSheet $finalize): void
    {
        $this->attempt(fn () => $finalize->handle($this->model()), 'Lembar FMEA final. Pantau tindakan mitigasinya di Tindak Lanjut Perbaikan, lalu skor ulang.');
    }

    public function render(): View
    {
        $sheet = $this->model();
        $modes = $sheet->modes->sortByDesc('rpn')->values();
        $actions = SimQualityAction::query()->with('pic:id,name')->fromSource(QualityActionSource::FmeaMode, $modes->modelKeys())->orderBy('id')->get()->groupBy('source_id');

        return $this->simView('livewire.simulation.quality.fmea-show', $sheet->fmea_number.' · FMEA', [
            'fmea' => $sheet,
            'modes' => $modes,
            'actionsByMode' => $actions,
            'rescorable' => $modes->mapWithKeys(fn (SimFmeaMode $m) => [$m->id => ($actions[$m->id] ?? collect())->isNotEmpty() && ($actions[$m->id])->every(fn (SimQualityAction $a) => $a->status === QualityActionStatus::Closed)]),
            'isDraft' => $sheet->status === FmeaStatus::Draft,
            'canManage' => QualityAccess::allows(SimAbility::ManageFmea),
            'canAct' => QualityActionSources::canCreate(QualityActionSource::FmeaMode),
            'scales' => ['severity' => FmeaPriority::SEVERITY, 'occurrence' => FmeaPriority::OCCURRENCE, 'detection' => FmeaPriority::DETECTION],
            'threshold' => FmeaPriority::RPN_THRESHOLD,
            'severityThreshold' => FmeaPriority::SEVERITY_THRESHOLD,
            ...$this->actionFormData(),
        ]);
    }
}

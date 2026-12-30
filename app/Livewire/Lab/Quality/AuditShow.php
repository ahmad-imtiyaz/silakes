<?php

namespace App\Livewire\Lab\Quality;

use App\Actions\Lab\Quality\FinalizeLabAudit;
use App\Actions\Lab\Quality\RecordLabAuditItem;
use App\Actions\Lab\Quality\SaveLabAudit;
use App\Enums\LabActionSource;
use App\Lab\Quality\LabQualityDefaults;
use App\Livewire\Lab\Quality\Concerns\RunsLabQualityActions;
use App\Models\LabActionPlan;
use App\Models\LabAudit;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Lembar audit kelayakan (Lampiran 1): butir per aspek A–G dengan status Sesuai/Belum/N/A, bukti, risiko,
 * rekomendasi; finalisasi membuat RTL untuk butir Belum.
 */
class AuditShow extends Component
{
    use RunsLabQualityActions;
    use WithFileUploads;

    public LabAudit $audit;

    #[Locked]
    public ?int $itemId = null;

    public string $iStatus = '';

    public string $iEvidence = '';

    public string $iRisk = '';

    public string $iRecommendation = '';

    /** @var UploadedFile|null */
    public $iFile = null;

    public string $conclusion = '';

    public string $hAuditedOn = '';

    public string $hAuditorName = '';

    public string $hScope = '';

    public function mount(LabAudit $audit): void
    {
        Gate::authorize('manage-lab-quality');
        $this->audit = $audit;
    }

    public function openItem(int $id): void
    {
        abort_if($this->audit->isFinal(), 403);
        $item = $this->audit->items()->findOrFail($id);
        $this->resetErrorBag();
        $this->itemId = $item->id;
        $this->iStatus = (string) $item->status?->value;
        $this->iEvidence = (string) $item->evidence;
        $this->iRisk = (string) $item->risk;
        $this->iRecommendation = (string) $item->recommendation;
        $this->iFile = null;
        Flux::modal('lab-audit-item')->show();
    }

    public function saveItem(RecordLabAuditItem $record): void
    {
        $item = $this->audit->items()->findOrFail($this->itemId);
        $file = $this->iFile instanceof UploadedFile ? $this->iFile : null;
        $saved = $this->attempt(fn () => $record->handle($item, [
            'status' => $this->iStatus ?: null, 'evidence' => $this->iEvidence, 'risk' => $this->iRisk, 'recommendation' => $this->iRecommendation,
        ], $file, $this->actor()), "Butir {$item->aspect}{$item->position} disimpan.", 'i');
        if ($saved !== null) {
            Flux::modal('lab-audit-item')->close();
            $this->iFile = null;
        }
    }

    public function openHeader(): void
    {
        abort_if($this->audit->isFinal(), 403);
        $this->resetErrorBag();
        $this->hAuditedOn = $this->audit->audited_on->toDateString();
        $this->hAuditorName = $this->audit->auditor_name;
        $this->hScope = (string) $this->audit->scope;
        Flux::modal('lab-audit-header')->show();
    }

    public function saveHeader(SaveLabAudit $save): void
    {
        $saved = $this->attempt(fn () => $save->handle($this->audit, [
            'academic_term_id' => $this->audit->academic_term_id, 'audited_on' => $this->hAuditedOn,
            'auditor_name' => $this->hAuditorName, 'scope' => $this->hScope,
        ], $this->actor()), 'Data audit disimpan.', 'h');
        if ($saved !== null) {
            Flux::modal('lab-audit-header')->close();
        }
    }

    public function openFinalize(): void
    {
        abort_if($this->audit->isFinal(), 403);
        $this->conclusion = (string) $this->audit->conclusion;
        Flux::modal('lab-audit-finalize')->show();
    }

    public function finalize(FinalizeLabAudit $finalize): void
    {
        $count = $this->audit->items()->where('status', 'nonconforming')->count();
        if ($this->attempt(fn () => $finalize->handle($this->audit, $this->conclusion, $this->actor()),
            $count > 0 ? "Audit final. {$count} butir belum sesuai masuk ke RTL Temuan; tetapkan PIC dan targetnya." : 'Audit final. Semua butir sesuai.') !== null) {
            Flux::modal('lab-audit-finalize')->close();
        }
    }

    public function render(): View
    {
        $this->audit->load(['items', 'term:id,name', 'finalizer:id,name']);
        $plans = LabActionPlan::query()->with('pic:id,name')->fromSource(LabActionSource::AuditItem, $this->audit->items->modelKeys())->get()->keyBy('source_id');

        return view('livewire.lab.quality.audit-show', [
            'groups' => $this->audit->items->groupBy('aspect'),
            'tally' => $this->audit->tally(),
            'plans' => $plans,
            'editing' => $this->itemId ? $this->audit->items->firstWhere('id', $this->itemId) : null,
            'aspectTitle' => fn (string $a) => LabQualityDefaults::aspectTitle($a),
        ])->title($this->audit->number.' · Audit Kelayakan');
    }
}

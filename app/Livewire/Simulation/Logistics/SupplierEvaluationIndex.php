<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\PrepareSupplierEvaluation;
use App\Enums\SimAbility;
use App\Enums\SupplierEvaluationStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimSupplierEvaluation;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\SupplierEvaluationSettings;
use App\Simulation\Logistics\SupplierEvaluator;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * U-05C "Evaluasi pemasok" (Tahap 3, rancangan 18 bagian C): pratinjau nilai tiap pemasok untuk periode
 * bawaan, daftar lembar evaluasi `EVP-`, dan formulir susun evaluasi (pemasok + periode).
 */
class SupplierEvaluationIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    #[Url(as: 'status')]
    public string $status = '';

    public string $formSupplier = '';

    public string $formStart = '';

    public string $formEnd = '';

    public string $formNotes = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function openForm(?int $supplierId = null): void
    {
        $this->resetValidation();
        $days = SupplierEvaluationSettings::for($this->workspace)->defaultPeriodDays;
        $this->formSupplier = (string) ($supplierId ?? SimSupplier::query()->orderBy('code')->value('id'));
        $this->formStart = today()->subDays($days)->toDateString();
        $this->formEnd = today()->toDateString();
        $this->formNotes = '';
        Flux::modal('evaluation-form')->show();
    }

    public function prepare(PrepareSupplierEvaluation $prepare): void
    {
        $this->validate([
            'formSupplier' => ['required', 'integer'],
            'formStart' => ['required', 'date_format:Y-m-d'],
            'formEnd' => ['required', 'date_format:Y-m-d'],
            'formNotes' => ['nullable', 'string', 'max:500'],
        ], attributes: ['formSupplier' => 'pemasok', 'formStart' => 'awal periode', 'formEnd' => 'akhir periode', 'formNotes' => 'catatan']);

        $evaluation = $this->attempt(fn () => $prepare->handle(
            SimSupplier::query()->findOrFail((int) $this->formSupplier),
            CarbonImmutable::parse($this->formStart),
            CarbonImmutable::parse($this->formEnd),
            $this->formNotes,
        ));

        if ($evaluation instanceof SimSupplierEvaluation) {
            Flux::modal('evaluation-form')->close();
            Flux::toast('Periksa rincian kriteria, isi catatan dan rekomendasi, lalu ajukan.', heading: "Evaluasi {$evaluation->evaluation_number} disusun dari transaksi", variant: 'success');
            $this->redirectRoute('sim.logistics.evaluation', [$this->workspace, $evaluation->id], navigate: true);
        }
    }

    public function render(SupplierEvaluator $evaluator): View
    {
        $settings = SupplierEvaluationSettings::for($this->workspace);
        $start = today()->subDays($settings->defaultPeriodDays);
        $suppliers = SimSupplier::query()->orderBy('code')->get();

        $latest = SimSupplierEvaluation::query()
            ->where('status', SupplierEvaluationStatus::Approved->value)
            ->latest('decided_at')
            ->latest('id')
            ->get()
            ->unique('sim_supplier_id')
            ->keyBy('sim_supplier_id');

        return $this->simView('livewire.simulation.logistics.supplier-evaluation-index', 'Evaluasi Pemasok', [
            'settings' => $settings,
            'previewStart' => $start,
            'previews' => $suppliers->map(fn (SimSupplier $supplier) => [
                'supplier' => $supplier,
                'result' => $evaluator->evaluate($supplier, $start, today(), $settings),
                'latest' => $latest->get($supplier->id),
            ]),
            'evaluations' => SimSupplierEvaluation::query()
                ->with(['supplier', 'preparer:id,name', 'decider:id,name'])
                ->when(SupplierEvaluationStatus::tryFrom($this->status), fn ($q, SupplierEvaluationStatus $status) => $q->where('status', $status->value))
                ->latest('id')
                ->paginate(15),
            'statuses' => SupplierEvaluationStatus::cases(),
            'suppliers' => $suppliers,
            'canManage' => LogisticsAccess::allows(SimAbility::ManageSupplierEvaluations),
        ]);
    }
}

<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\DecideSupplierEvaluation;
use App\Actions\Simulation\Logistics\ReviseSupplierEvaluation;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\SupplierEvaluationStatus;
use App\Enums\SupplierRecommendation;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimSupplierEvaluation;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu lembar evaluasi pemasok: rincian E-1–E-4 beserta dokumen asal angkanya, catatan & rekomendasi,
 * hitung ulang dan ajukan (Petugas Pengadaan), setujui/tolak (Pemberi Persetujuan), cetak.
 */
class SupplierEvaluationShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $evaluationId;

    public string $recommendation = '';

    public string $reason = '';

    public string $notes = '';

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace, int $evaluation): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');
        $this->evaluationId = SimSupplierEvaluation::query()->findOrFail($evaluation)->id;
        $this->fillForm();
    }

    private function fillForm(): void
    {
        $evaluation = $this->evaluation();
        $this->recommendation = (string) $evaluation->recommendation?->value;
        $this->reason = (string) $evaluation->recommendation_reason;
        $this->notes = (string) $evaluation->notes;
    }

    public function save(ReviseSupplierEvaluation $revise): void
    {
        if ($this->saveForm($revise) instanceof SimSupplierEvaluation) {
            Flux::toast('Catatan dan rekomendasi disimpan.', variant: 'success');
        }
    }

    private function saveForm(ReviseSupplierEvaluation $revise): ?SimSupplierEvaluation
    {
        $this->validate([
            'recommendation' => ['nullable', 'string'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], attributes: ['recommendation' => 'rekomendasi', 'reason' => 'alasan', 'notes' => 'catatan']);

        return $this->attempt(fn () => $revise->update($this->evaluation(), $this->recommendation, $this->reason, $this->notes));
    }

    public function recalculate(ReviseSupplierEvaluation $revise): void
    {
        if ($this->attempt(fn () => $revise->recalculate($this->evaluation())) instanceof SimSupplierEvaluation) {
            $this->fillForm();
            Flux::toast('Kriteria dihitung ulang dari transaksi terbaru.', variant: 'success');
        }
    }

    public function submit(ReviseSupplierEvaluation $revise): void
    {
        if (! $this->saveForm($revise) instanceof SimSupplierEvaluation) {
            return;
        }

        if ($this->attempt(fn () => $revise->submit($this->evaluation())) instanceof SimSupplierEvaluation) {
            $this->fillForm();
            Flux::toast('Evaluasi diajukan. Angkanya kini dibekukan dan menunggu keputusan Pemberi Persetujuan.', variant: 'success');
        }
    }

    public function openDecision(string $modal): void
    {
        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal($modal === 'reject' ? 'reject-evaluation' : 'approve-evaluation')->show();
    }

    public function approve(DecideSupplierEvaluation $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $decide->approve($this->evaluation(), $this->decisionNote)) instanceof SimSupplierEvaluation) {
            Flux::modal('approve-evaluation')->close();
            Flux::toast('Evaluasi pemasok disetujui.', variant: 'success');
        }
    }

    public function reject(DecideSupplierEvaluation $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->evaluation(), $this->decisionNote)) instanceof SimSupplierEvaluation) {
            Flux::modal('reject-evaluation')->close();
            Flux::toast('Evaluasi ditolak. Petugas Pengadaan bisa menyusun evaluasi baru.', variant: 'success');
        }
    }

    private function evaluation(): SimSupplierEvaluation
    {
        return SimSupplierEvaluation::query()->with(['supplier', 'preparer:id,name', 'decider:id,name'])->findOrFail($this->evaluationId);
    }

    public function render(): View
    {
        $evaluation = $this->evaluation();
        $status = $evaluation->status;
        $suggested = $evaluation->rating?->suggestedRecommendation();

        return $this->simView('livewire.simulation.logistics.supplier-evaluation-show', 'Evaluasi '.$evaluation->evaluation_number, [
            'evaluation' => $evaluation,
            'suggested' => $suggested,
            'recommendations' => SupplierRecommendation::cases(),
            'recalls' => self::recallsInPeriod($this->workspace, $evaluation),
            'preparerRole' => SimRole::tryFrom((string) $evaluation->preparer_sim_role)?->label(),
            'canEdit' => $status === SupplierEvaluationStatus::Draft && LogisticsAccess::allows(SimAbility::ManageSupplierEvaluations),
            'canDecide' => $status === SupplierEvaluationStatus::Submitted && LogisticsAccess::allows(SimAbility::ApproveLogistics),
            'nextStep' => match ($status) {
                SupplierEvaluationStatus::Draft => 'Periksa rincian kriteria dan dokumen asalnya, isi catatan dan rekomendasi, lalu ajukan. Selama draf, angka bisa dihitung ulang.',
                SupplierEvaluationStatus::Submitted => 'Menunggu keputusan Pemberi Persetujuan. Angka sudah dibekukan saat diajukan.',
                SupplierEvaluationStatus::Approved => 'Disetujui. Rekomendasi menjadi dasar kerja sama dengan pemasok ini.',
                SupplierEvaluationStatus::Rejected => 'Ditolak. Lembar ini tidak bisa diubah; susun evaluasi baru bila diperlukan.',
            },
        ]);
    }

    /**
     * Pemberitahuan penarikan bets dari pemasok ini dalam periode evaluasi (informasi, tidak dinilai).
     *
     * @return list<array<string, mixed>>
     */
    public static function recallsInPeriod(SimWorkspace $workspace, SimSupplierEvaluation $evaluation): array
    {
        return array_values(array_filter(HoldIndex::recallNotices($workspace), fn (array $notice) => $notice['supplier']?->id === $evaluation->sim_supplier_id
            && $notice['date']->betweenIncluded($evaluation->period_start->copy()->startOfDay(), $evaluation->period_end->copy()->endOfDay())));
    }
}

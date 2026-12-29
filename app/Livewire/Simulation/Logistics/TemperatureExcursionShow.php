<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\HandleTemperatureExcursion;
use App\Actions\Simulation\Logistics\VerifyTemperatureExcursion;
use App\Enums\ExcursionBatchDecision;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\TemperatureExcursionStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\TemperatureMonitor;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail penyimpangan suhu `PSU-` (Tahap 3, rancangan 18 bagian D): grafik sekitar kejadian, bets terdampak dengan
 * catatan stabilitas, tindak lanjut per bets (tahan / tetap dipakai) oleh Petugas Gudang Farmasi, lalu verifikasi
 * Pemberi Persetujuan.
 */
class TemperatureExcursionShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $excursionId;

    public string $cause = '';

    public string $action = '';

    /** @var array<int|string, array{decision: string, reason: string}> */
    public array $decisions = [];

    public string $verifyNote = '';

    public function mount(SimWorkspace $workspace, int $excursion): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');

        $this->excursionId = $excursion;
        $model = $this->excursion();
        $this->cause = (string) $model->suspected_cause;
        $this->action = (string) $model->immediate_action;
        $previous = collect((array) $model->batch_decisions)->keyBy('batch_id');

        foreach ((array) $model->affected_batches as $batch) {
            $earlier = $previous->get($batch['batch_id']);
            $this->decisions[$batch['batch_id']] = ['decision' => (string) ($earlier['decision'] ?? ''), 'reason' => (string) ($earlier['reason'] ?? '')];
        }
    }

    private function excursion(): SimTemperatureExcursion
    {
        return SimTemperatureExcursion::query()->with(['point.location', 'handler:id,name', 'verifier:id,name'])->findOrFail($this->excursionId);
    }

    public function handle(HandleTemperatureExcursion $handle): void
    {
        $this->validate([
            'cause' => ['required', 'string', 'max:500'],
            'action' => ['required', 'string', 'max:500'],
            'decisions.*.decision' => ['nullable', 'string'],
            'decisions.*.reason' => ['nullable', 'string', 'max:255'],
        ], attributes: ['cause' => 'dugaan penyebab', 'action' => 'tindakan segera']);

        $result = $this->attempt(fn () => $handle->handle($this->excursion(), $this->cause, $this->action, $this->decisions));

        if ($result instanceof SimTemperatureExcursion) {
            $held = collect((array) $result->batch_decisions)->pluck('hold_number')->filter()->implode(', ');
            Flux::toast(($held !== '' ? "Stok tertahan: {$held}. " : '').'Menunggu verifikasi Pemberi Persetujuan.', heading: "Tindak lanjut {$result->excursion_number} disimpan", variant: 'success');
        }
    }

    public function approve(VerifyTemperatureExcursion $verify): void
    {
        $result = $this->attempt(fn () => $verify->approve($this->excursion(), trim($this->verifyNote) !== '' ? $this->verifyNote : null));

        if ($result instanceof SimTemperatureExcursion) {
            Flux::modal('verify-excursion')->close();
            Flux::toast('Penanganan penyimpangan sudah diverifikasi.', heading: "{$result->excursion_number} terverifikasi", variant: 'success');
        }
    }

    public function sendBack(VerifyTemperatureExcursion $verify): void
    {
        $result = $this->attempt(fn () => $verify->return($this->excursion(), $this->verifyNote));

        if ($result instanceof SimTemperatureExcursion) {
            Flux::modal('verify-excursion')->close();
            Flux::toast('Petugas Gudang Farmasi perlu memperbaiki tindak lanjut.', heading: "{$result->excursion_number} dikembalikan", variant: 'warning');
        }
    }

    public function render(TemperatureMonitor $monitor): View
    {
        $excursion = $this->excursion();
        $point = $excursion->point;
        $from = CarbonImmutable::instance($excursion->started_at)->subHours(6);
        $to = ($excursion->ended_at ? CarbonImmutable::instance($excursion->ended_at)->addHours(6) : CarbonImmutable::now())->min(CarbonImmutable::now());
        $readings = $monitor->readings($point, $from, $to);
        $open = $excursion->status === TemperatureExcursionStatus::Open;

        return $this->simView('livewire.simulation.logistics.temperature-excursion-show', 'Penyimpangan Suhu '.$excursion->excursion_number, [
            'excursion' => $excursion,
            'point' => $point,
            'from' => $from,
            'to' => $to,
            'chartPoints' => TemperatureMonitor::chartPoints($readings),
            'batches' => TemperatureMonitor::affectedBatches($excursion),
            'decisionOptions' => ExcursionBatchDecision::cases(),
            'canHandle' => $open && ! $excursion->isOngoing() && LogisticsAccess::allows(SimAbility::MonitorTemperature),
            'canVerify' => $excursion->status === TemperatureExcursionStatus::Handled && LogisticsAccess::allows(SimAbility::ApproveLogistics),
            'handlerRole' => SimRole::tryFrom((string) $excursion->handler_sim_role)?->label(),
            'nextStep' => match (true) {
                $excursion->status === TemperatureExcursionStatus::Verified => 'Selesai: tindak lanjut sudah diverifikasi Pemberi Persetujuan.',
                $excursion->status === TemperatureExcursionStatus::Handled => 'Menunggu verifikasi Pemberi Persetujuan (setujui atau kembalikan).',
                $excursion->isOngoing() => 'Masih berlangsung: belum ada bacaan yang kembali normal. Ambil data sensor atau catat suhu manual lebih dulu.',
                $excursion->verification_note !== null => 'Dikembalikan Pemberi Persetujuan. Perbaiki tindak lanjut lalu simpan lagi.',
                default => 'Petugas Gudang Farmasi mengisi dugaan penyebab, tindakan segera, dan keputusan setiap bets terdampak.',
            },
        ]);
    }
}

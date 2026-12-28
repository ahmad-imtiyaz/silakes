<?php

namespace App\Livewire\Simulation\Exchange;

use App\Actions\Simulation\Exchange\SendVisitData;
use App\Enums\ExchangeType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\Exchange\ExchangeOverview;
use App\Simulation\Exchange\VisitMessageMapper;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Pemetaan satu kunjungan (pasien, kunjungan, diagnosis), contoh pesan, tombol kirim ke penerima
 * tiruan, hasil per bagian, dan riwayat percobaan (dokumen Bu Arum: "Tampilkan pemetaan data
 * pasien, kunjungan dan diagnosis simulasi serta status kirim atau gagal").
 */
class ExchangeShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $visitId;

    public function mount(SimWorkspace $workspace, int $visit): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(ExchangeIndex::canSeeDetails(), 403, 'Pemetaan memuat data tingkat pasien, hanya untuk Operator Data dan Analis. Pimpinan melihat jumlahnya di halaman Pertukaran Data.');
        $this->visitId = SimVisit::query()->findOrFail($visit)->id;
    }

    public function send(SendVisitData $action): void
    {
        $log = $this->attempt(fn () => $action->handle(SimVisit::query()->findOrFail($this->visitId)));

        if ($log instanceof SimExchangeLog) {
            $log->succeeded()
                ? Flux::toast($log->summary, heading: 'Terkirim ke penerima tiruan', variant: 'success')
                : Flux::toast('Perbaiki data di sumbernya (lihat alasan di bagian Hasil), lalu kirim lagi.', heading: 'Gagal: ditolak penerima tiruan', variant: 'danger');
        }
    }

    public function render(): View
    {
        $visit = SimVisit::query()->with(['patient', 'serviceUnit', 'doctor', 'facility', 'payer', 'medicalRecord.codes.referenceCode'])->findOrFail($this->visitId);
        $logs = SimExchangeLog::query()
            ->with('sender:id,name')
            ->where('sim_visit_id', $visit->id)
            ->where('type', ExchangeType::VisitBundle->value)
            ->latest('id')
            ->get();
        $sent = $logs->first(fn (SimExchangeLog $log) => $log->succeeded());

        return $this->simView('livewire.simulation.exchange.exchange-show', 'Pemetaan '.$visit->visit_number, [
            'visit' => $visit,
            'mapped' => app(VisitMessageMapper::class)->map($visit),
            'logs' => $logs,
            'latest' => $sent ?? $logs->first(),
            'sent' => $sent,
            'state' => ExchangeOverview::stateOf($logs),
            'sendable' => VisitMessageMapper::sendable($visit),
            'canSend' => $this->allows(SimAbility::ExchangeData),
        ]);
    }
}

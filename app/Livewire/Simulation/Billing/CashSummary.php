<?php

namespace App\Livewire\Simulation\Billing;

use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\SimWorkspace;
use App\Simulation\Billing\CashReport;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Date;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * Rekap kas harian kasir: jumlah kuitansi dan penerimaan per cara bayar, termasuk koreksi.
 */
class CashSummary extends Component
{
    use InteractsWithSimulation;

    #[Url(as: 'tanggal')]
    public string $date = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(BillIndex::canOpen(), 403, 'Halaman ini untuk Kasir dan Pimpinan.');

        if ($this->date === '') {
            $this->date = now()->toDateString();
        }
    }

    public function render(CashReport $report): View
    {
        return $this->simView('livewire.simulation.billing.cash-summary', 'Rekap Kas', [
            'report' => $report->for(self::parseDate($this->date)),
        ]);
    }

    /**
     * Tanggal dari URL (?tanggal=YYYY-MM-DD); bila tidak valid, pakai hari ini.
     */
    public static function parseDate(string $value): CarbonInterface
    {
        try {
            return Date::createFromFormat('Y-m-d', $value) ?: now();
        } catch (Throwable) {
            return now();
        }
    }
}

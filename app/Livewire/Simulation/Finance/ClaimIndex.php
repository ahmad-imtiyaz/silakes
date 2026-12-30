<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Claims\SaveClaimDraft;
use App\Enums\ClaimKind;
use App\Enums\ClaimResult;
use App\Enums\ClaimStatus;
use App\Enums\FacilityType;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimClaimTariff;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPayer;
use App\Models\SimWorkspace;
use App\Simulation\Claims\ClaimAccess;
use App\Simulation\Claims\ClaimReadiness;
use App\Simulation\Claims\ReadyClaimVisit;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Klaim Penjamin" (rancangan 20 bagian F): tagihan siap diklaim per penjamin + bulan pelayanan, berkas KLM-,
 * dan tabel tarif paket latihan JKN tiruan (bukan INA-CBG).
 */
class ClaimIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['siap' => 'Siap diklaim', 'berkas' => 'Berkas klaim', 'tarif' => 'Tarif paket latihan'];

    #[Url(as: 'tab')]
    public string $tab = 'siap';

    #[Url(as: 'status')]
    public string $status = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(ClaimAccess::canOpen(), 403, 'Halaman ini untuk Bagian Keuangan, Pemberi Persetujuan, dan Pimpinan (U-05B).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'siap';
        }

        if (ClaimStatus::tryFrom($this->status) === null) {
            $this->status = '';
        }
    }

    /**
     * Susun draf berkas klaim berisi semua kunjungan yang siap untuk penjamin + bulan + jenis itu. Daftar kunjungan
     * masih bisa dikurangi di halaman berkas sebelum diajukan.
     */
    public function prepare(int $payerId, string $month, string $kind, SaveClaimDraft $save, ClaimReadiness $readiness): void
    {
        if (! ClaimAccess::allows(SimAbility::ManageClaims)) {
            return;
        }

        $payer = SimPayer::query()->find($payerId);
        $claimKind = ClaimKind::tryFrom($kind);
        if ($payer === null || $claimKind === null || preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            return;
        }

        $ready = $readiness->ready($payer, CarbonImmutable::createFromFormat('!Y-m', $month), $claimKind);
        $claim = $this->attempt(fn () => $save->handle([
            'sim_payer_id' => $payer->id,
            'service_month' => $month,
            'kind' => $claimKind->value,
            'visit_ids' => $ready->map(fn (ReadyClaimVisit $row) => $row->visit->id)->all(),
        ]));

        if ($claim instanceof SimClaim) {
            Flux::toast("Draf berkas klaim {$claim->claim_number} disusun ({$ready->count()} kunjungan). Periksa pratinjau VK-1–VK-5, lalu ajukan.", variant: 'success');
            $this->redirectRoute('sim.finance.claim', [$this->workspace, $claim->id], navigate: true);
        }
    }

    public function render(ClaimReadiness $readiness): View
    {
        $hospital = SimFacility::query()->where('type', FacilityType::Hospital->value)->exists();
        $ready = $hospital && SimClaimTariff::query()->exists();
        $claims = SimClaim::query()->with('payer:id,code,name')->withCount('items')->orderByDesc('id')->get();
        $statusFilter = ClaimStatus::tryFrom($this->status);

        return $this->simView('livewire.simulation.finance.claim-index', 'Klaim Penjamin', [
            'ready' => $ready,
            'canManage' => ClaimAccess::allows(SimAbility::ManageClaims),
            'canTransfer' => ClaimAccess::allows(SimAbility::ApprovePaymentCorrection),
            'summary' => $ready && $this->tab === 'siap' ? $readiness->summary() : [],
            'claims' => $statusFilter ? $claims->where('status', $statusFilter)->values() : $claims,
            'statuses' => ClaimStatus::cases(),
            'tariffs' => $this->tab === 'tarif' ? SimClaimTariff::query()->orderBy('care_type')->orderBy('code')->orderBy('bed_class')->get() : collect(),
            'stats' => [
                'drafts' => $claims->where('status', ClaimStatus::Draft)->count(),
                'unpaid' => round((float) $claims->where('status', ClaimStatus::Verified)->sum(fn (SimClaim $claim) => (float) $claim->approved_amount), 2),
                'paid' => round((float) $claims->whereIn('status', [ClaimStatus::Paid, ClaimStatus::Closed])->whereNotNull('receipt_number')->sum(fn (SimClaim $claim) => (float) $claim->approved_amount), 2),
                'follow_up' => $ready ? SimClaimItem::query()
                    ->whereIn('result', [ClaimResult::Pending->value, ClaimResult::Rejected->value])->whereNull('follow_up')
                    ->whereHas('claim', fn ($query) => $query->where('status', '!=', ClaimStatus::Draft->value))
                    ->count() : 0,
            ],
        ]);
    }
}

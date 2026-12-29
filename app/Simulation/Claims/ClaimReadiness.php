<?php

namespace App\Simulation\Claims;

use App\Enums\BillStatus;
use App\Enums\ClaimKind;
use App\Enums\ClaimResult;
use App\Enums\ClaimStatus;
use App\Enums\PayerType;
use App\Enums\PaymentMethod;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimPayment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Kunjungan siap diklaim (rancangan 20 bagian F): tagihan final/lunas bulan pelayanan itu dengan pembayaran cara
 * penjamin bersih > 0, penjamin bukan Umum. Berkas reguler = kunjungan yang belum pernah masuk berkas klaim;
 * berkas susulan = kunjungan yang hasilnya pending dan belum ditindaklanjuti. Kunjungan di berkas draf lain tidak
 * ditawarkan lagi.
 */
final class ClaimReadiness
{
    /** Bagian penjamin bersih satu tagihan (pembayaran cara penjamin dikurangi koreksinya). */
    public static function guarantorShare(SimBill $bill): float
    {
        return round((float) $bill->payments
            ->filter(fn (SimPayment $payment) => $payment->method === PaymentMethod::Guarantor)
            ->sum(fn (SimPayment $payment) => (float) $payment->amount), 2);
    }

    /**
     * @return Collection<int, ReadyClaimVisit>
     */
    public function ready(SimPayer $payer, CarbonImmutable $month, ClaimKind $kind, ?SimClaim $except = null): Collection
    {
        if ($payer->type === PayerType::SelfPay) {
            return collect();
        }

        $bills = $this->bills($month)->where('sim_payer_id', $payer->id)->values();
        $items = $this->items($bills->pluck('sim_visit_id')->all(), $except);

        return $bills->map(function (SimBill $bill) use ($kind, $items): ?ReadyClaimVisit {
            $share = self::guarantorShare($bill);
            if ($share <= 0) {
                return null;
            }

            $own = $items->get($bill->sim_visit_id, collect());
            if ($own->contains(fn (SimClaimItem $item) => $item->claim?->status === ClaimStatus::Draft)) {
                return null; // sedang di berkas draf lain
            }

            if ($kind === ClaimKind::Regular) {
                return $own->isEmpty() ? new ReadyClaimVisit($bill->visit, $bill, $share) : null;
            }

            /** @var SimClaimItem|null $latest */
            $latest = $own->sortBy('id')->last();

            return $latest !== null && $latest->result === ClaimResult::Pending && $latest->follow_up === null
                ? new ReadyClaimVisit($bill->visit, $bill, $share, $latest)
                : null;
        })->filter()->values();
    }

    /**
     * Ringkasan siap diklaim per penjamin + bulan pelayanan (tab "Siap diklaim").
     *
     * @return list<array{payer: SimPayer, month: CarbonImmutable, regular: int, resubmission: int, share: float}>
     */
    public function summary(): array
    {
        $rows = [];

        foreach (SimPayer::query()->where('type', '!=', PayerType::SelfPay->value)->orderBy('id')->get() as $payer) {
            $months = $this->months($payer);
            foreach ($months as $month) {
                $regular = $this->ready($payer, $month, ClaimKind::Regular);
                $resubmission = $this->ready($payer, $month, ClaimKind::Resubmission);

                if ($regular->isEmpty() && $resubmission->isEmpty()) {
                    continue;
                }

                $rows[] = [
                    'payer' => $payer,
                    'month' => $month,
                    'regular' => $regular->count(),
                    'resubmission' => $resubmission->count(),
                    'share' => round($regular->sum(fn (ReadyClaimVisit $ready) => $ready->guarantorShare) + $resubmission->sum(fn (ReadyClaimVisit $ready) => $ready->guarantorShare), 2),
                ];
            }
        }

        return $rows;
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function months(SimPayer $payer): array
    {
        return SimBill::query()
            ->join('sim_visits', 'sim_visits.id', '=', 'sim_bills.sim_visit_id')
            ->where('sim_bills.sim_payer_id', $payer->id)
            ->whereIn('sim_bills.status', self::statuses())
            ->orderBy('sim_visits.registered_at')
            ->pluck('sim_visits.registered_at')
            ->map(fn ($date) => CarbonImmutable::parse($date)->startOfMonth())
            ->unique(fn (CarbonImmutable $month) => $month->format('Y-m'))
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, SimBill>
     */
    private function bills(CarbonImmutable $month): Collection
    {
        $start = $month->startOfMonth();

        return SimBill::query()
            ->with(['visit.patient', 'visit.payer', 'visit.serviceUnit', 'visit.medicalRecord', 'payments'])
            ->whereIn('status', self::statuses())
            ->whereHas('visit', fn ($query) => $query
                ->where('registered_at', '>=', $start)
                ->where('registered_at', '<', $start->addMonthNoOverflow()))
            ->orderBy('finalized_at')->orderBy('id')
            ->get();
    }

    /**
     * @param  list<int>  $visitIds
     * @return Collection<int, Collection<int, SimClaimItem>>
     */
    private function items(array $visitIds, ?SimClaim $except): Collection
    {
        return SimClaimItem::query()->with('claim')
            ->whereIn('sim_visit_id', $visitIds)
            ->when($except !== null, fn ($query) => $query->where('sim_claim_id', '!=', $except?->id))
            ->get()
            ->groupBy('sim_visit_id');
    }

    /**
     * @return list<string>
     */
    private static function statuses(): array
    {
        return [BillStatus::Final->value, BillStatus::PartiallyPaid->value, BillStatus::Paid->value];
    }
}

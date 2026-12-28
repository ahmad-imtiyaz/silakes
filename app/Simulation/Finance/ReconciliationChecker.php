<?php

namespace App\Simulation\Finance;

use App\Actions\Simulation\Billing\GenerateBill;
use App\Enums\BillStatus;
use App\Enums\PaymentMethod;
use App\Enums\VisitServiceStatus;
use App\Enums\VisitStatus;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimVisit;
use App\Simulation\Billing\CashReport;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Rekonsiliasi kasir, tagihan, dan pembayaran per periode (dokumen Bu Arum: "Cocokkan kasir,
 * tagihan, dan pembayaran serta periksa transaksi ganda atau kosong").
 *
 * Cakupan: tagihan milik kunjungan yang selesai dalam periode; kas kasir = kuitansi bertanggal
 * dalam periode. Pemeriksaan:
 * R-1 pembayaran ganda (jumlah & cara bayar sama, selang ≤ 10 menit, belum dikoreksi) ·
 * R-2 tagihan tanpa rincian atau Rp0 · R-3 layanan selesai belum ditagih · R-4 kelebihan bayar ·
 * R-5 kolom "sudah dibayar" ≠ jumlah baris pembayaran · R-6 rekap kas harian ≠ jumlah kuitansi.
 */
class ReconciliationChecker
{
    public const DUPLICATE_WINDOW_SECONDS = 600;

    public function __construct(private CashReport $cash) {}

    public function check(CarbonInterface $start, CarbonInterface $end): ReconciliationResult
    {
        $from = CarbonImmutable::instance($start)->startOfDay();
        $to = CarbonImmutable::instance($end)->endOfDay();

        $bills = SimBill::query()
            ->with(['visit.patient', 'payer', 'payments'])
            ->withCount('items')
            ->where('status', '!=', BillStatus::Cancelled->value)
            ->whereHas('visit', fn ($q) => $q->whereBetween('finished_at', [$from, $to]))
            ->orderBy('id')
            ->get();

        $findings = [];
        $balances = [];

        foreach ($bills as $bill) {
            $label = $this->label($bill);
            array_push($findings, ...$this->duplicates($bill, $label));

            if ($bill->items_count === 0 || (float) $bill->total_amount == 0.0) {
                $findings[] = new ReconciliationFinding('R-2', $bill->items_count === 0
                    ? "Tagihan {$label} tidak punya rincian layanan."
                    : "Tagihan {$label} bertotal Rp0.", [$bill->bill_number]);
            }

            if ($bill->isOverpaid()) {
                $findings[] = new ReconciliationFinding('R-4', "Tagihan {$label} dibayar ".rupiah((float) $bill->paid_amount).' padahal totalnya '.rupiah((float) $bill->total_amount).'; kelebihan '.rupiah(-$bill->balance()).'.', [$bill->bill_number], -$bill->balance());
            }

            $sum = round((float) $bill->payments->sum(fn (SimPayment $payment) => (float) $payment->amount), 2);
            if ($sum != round((float) $bill->paid_amount, 2)) {
                $findings[] = new ReconciliationFinding('R-5', "Tagihan {$label}: kolom sudah dibayar ".rupiah((float) $bill->paid_amount).' tetapi jumlah kuitansinya '.rupiah($sum).'.', [$bill->bill_number], round((float) $bill->paid_amount - $sum, 2));
            }

            $balances[] = new VisitBalance(
                (string) $bill->visit?->visit_number,
                $bill->bill_number,
                (string) $bill->visit?->patient?->rm_number,
                (string) $bill->visit?->patient?->name,
                (string) $bill->payer?->name,
                $bill->status->label(),
                round((float) $bill->total_amount, 2),
                round((float) $bill->paid_amount, 2),
            );
        }

        array_push($findings, ...$this->unbilled($from, $to));

        $payments = SimPayment::query()->whereBetween('paid_at', [$from, $to])->get(['amount', 'method', 'paid_at']);
        array_push($findings, ...$this->cashDays($payments, $from, $to));

        $cashIn = $payments->filter(fn (SimPayment $p) => $p->method !== PaymentMethod::Guarantor)->sum(fn (SimPayment $p) => (float) $p->amount);
        $guarantorIn = $payments->filter(fn (SimPayment $p) => $p->method === PaymentMethod::Guarantor)->sum(fn (SimPayment $p) => (float) $p->amount);

        $summary = [
            'bills' => $bills->count(),
            'billed' => round((float) $bills->sum(fn (SimBill $b) => (float) $b->total_amount), 2),
            'paid' => round((float) $bills->sum(fn (SimBill $b) => (float) $b->paid_amount), 2),
            'outstanding' => round((float) $bills->sum(fn (SimBill $b) => max(0, $b->balance())), 2),
            'overpaid' => round((float) $bills->sum(fn (SimBill $b) => max(0, -$b->balance())), 2),
            'cash_in' => round((float) $cashIn, 2),
            'guarantor_in' => round((float) $guarantorIn, 2),
            'receipts' => $payments->where('amount', '>', 0)->count(),
            'visits_done' => SimVisit::query()->where('status', VisitStatus::Done->value)->whereBetween('finished_at', [$from, $to])->count(),
        ];

        return new ReconciliationResult($from, $to, $summary, $findings, $balances);
    }

    private function label(SimBill $bill): string
    {
        $patient = $bill->visit?->patient;

        return $bill->bill_number.($patient !== null ? " ({$patient->rm_number} {$patient->name})" : '');
    }

    /**
     * R-1: pasangan pembayaran pada tagihan yang sama dengan jumlah dan cara bayar sama dalam selang
     * ≤ 10 menit, yang keduanya belum dikoreksi.
     *
     * @return list<ReconciliationFinding>
     */
    private function duplicates(SimBill $bill, string $label): array
    {
        $corrected = $bill->payments->pluck('corrects_payment_id')->filter()->map(fn ($id) => (int) $id)->all();
        $payments = $bill->payments
            ->filter(fn (SimPayment $p) => (float) $p->amount > 0 && $p->corrects_payment_id === null && ! in_array($p->id, $corrected, true))
            ->sortBy(fn (SimPayment $p) => $p->paid_at->getTimestamp())
            ->values();

        $findings = [];
        foreach ($payments as $i => $first) {
            foreach ($payments->slice($i + 1) as $second) {
                $gap = abs($second->paid_at->getTimestamp() - $first->paid_at->getTimestamp());

                if ($gap <= self::DUPLICATE_WINDOW_SECONDS && $first->method === $second->method && (float) $first->amount == (float) $second->amount) {
                    $minutes = max(1, (int) round($gap / 60));
                    $findings[] = new ReconciliationFinding('R-1',
                        "Tagihan {$label}: kuitansi {$first->receipt_number} dan {$second->receipt_number} sama-sama ".rupiah((float) $first->amount)." {$first->method->label()}, selang {$minutes} menit.",
                        [$bill->bill_number, $first->receipt_number, $second->receipt_number], (float) $second->amount);
                }
            }
        }

        return $findings;
    }

    /**
     * R-3: kunjungan selesai dalam periode yang masih punya layanan selesai di luar tagihan.
     *
     * @return list<ReconciliationFinding>
     */
    private function unbilled(CarbonInterface $from, CarbonInterface $to): array
    {
        $visits = SimVisit::query()
            ->with('patient')
            ->where('status', VisitStatus::Done->value)
            ->whereBetween('finished_at', [$from, $to])
            ->whereHas('services', fn ($q) => $q->where('status', VisitServiceStatus::Done->value)->whereDoesntHave('billItem'))
            ->orderBy('finished_at')
            ->get();

        $findings = [];
        foreach ($visits as $visit) {
            $services = GenerateBill::unbilledServices($visit);
            $amount = round((float) $services->sum(fn ($service) => (float) $service->amount), 2);
            $findings[] = new ReconciliationFinding('R-3',
                "Kunjungan {$visit->visit_number} ({$visit->patient?->rm_number} {$visit->patient?->name}) punya {$services->count()} layanan selesai senilai ".rupiah($amount).' yang belum masuk tagihan.',
                [$visit->visit_number], $amount);
        }

        return $findings;
    }

    /**
     * R-6: penerimaan per hari di rekap kas harus sama dengan jumlah kuitansi hari itu.
     *
     * @param  Collection<int, SimPayment>  $payments
     * @return list<ReconciliationFinding>
     */
    private function cashDays(Collection $payments, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $findings = [];

        foreach ($payments->groupBy(fn (SimPayment $p) => $p->paid_at->toDateString()) as $day => $rows) {
            $date = CarbonImmutable::parse((string) $day);
            if ($date->lessThan($from->startOfDay()) || $date->greaterThan($to)) {
                continue;
            }

            $receipts = round((float) $rows->sum(fn (SimPayment $p) => (float) $p->amount), 2);
            $report = $this->cash->for($date)['net'];

            if ($receipts != $report) {
                $findings[] = new ReconciliationFinding('R-6', "Rekap kas {$date->translatedFormat('d M Y')} ".rupiah($report).' tidak sama dengan jumlah kuitansi '.rupiah($receipts).'.', [$date->toDateString()], round($report - $receipts, 2));
            }
        }

        return $findings;
    }
}

<?php

namespace App\Actions\Simulation\Billing;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\BillAdjustmentStatus;
use App\Enums\BillStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillAdjustment;
use App\Models\Simulation\SimBillItem;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kasir mengajukan koreksi rincian tagihan yang sudah final (dokumen Bu Arum: "catat koreksi
 * melalui transaksi yang dapat dilacak"). Rincian lama tidak diubah; koreksi berupa baris + atau −
 * bernomor KTG- dengan alasan, dan baru mengubah total setelah disetujui Pemberi Persetujuan.
 */
class RequestBillAdjustment
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array{description?: string|null, amount?: float|int|string|null, reason?: string|null, sim_bill_item_id?: int|string|null}  $data
     */
    public function handle(SimBill $bill, array $data): SimBillAdjustment
    {
        $this->sim->authorize(SimAbility::RequestBillAdjustment);
        $this->sim->assertInWorkspace($bill);

        $description = FinanceRules::text($data['description'] ?? null);
        $reason = FinanceRules::reason($data['reason'] ?? null, 'koreksi');
        $amount = FinanceRules::money($data['amount'] ?? 0);
        $itemId = (int) ($data['sim_bill_item_id'] ?? 0);

        if ($description === null) {
            throw new BusinessRuleException('Tulis uraian koreksi, mis. "Kamar rawat inap kelebihan 1 hari".');
        }

        if (mb_strlen($description) > 255) {
            throw new BusinessRuleException('Uraian koreksi terlalu panjang (maksimal 255 karakter).');
        }

        if ($amount == 0.0 || abs($amount) > 1_000_000_000) {
            throw new BusinessRuleException('Nilai koreksi harus diisi: positif untuk menambah, negatif untuk mengurangi tagihan.');
        }

        return DB::transaction(function () use ($bill, $description, $reason, $amount, $itemId): SimBillAdjustment {
            $bill = SimBill::query()->lockForUpdate()->findOrFail($bill->id);

            if (! in_array($bill->status, [BillStatus::Final, BillStatus::PartiallyPaid, BillStatus::Paid], true)) {
                throw new BusinessRuleException($bill->status === BillStatus::Open
                    ? 'Tagihan masih terbuka: perbarui rinciannya langsung, koreksi rincian hanya untuk tagihan final.'
                    : "Tagihan {$bill->bill_number} berstatus {$bill->status->label()} dan tidak bisa dikoreksi.");
            }

            $pending = SimBillAdjustment::query()->where('sim_bill_id', $bill->id)->where('status', BillAdjustmentStatus::Requested->value);

            if (round((float) $bill->total_amount + (float) (clone $pending)->sum('amount') + $amount, 2) < 0) {
                throw new BusinessRuleException('Koreksi membuat total tagihan menjadi negatif.');
            }

            $item = null;
            if ($itemId > 0) {
                $item = SimBillItem::query()->where('sim_bill_id', $bill->id)->find($itemId)
                    ?? throw new BusinessRuleException('Rincian yang dikoreksi bukan bagian dari tagihan ini.');

                $itemAdjusted = (float) SimBillAdjustment::query()->where('sim_bill_item_id', $item->id)
                    ->whereIn('status', [BillAdjustmentStatus::Requested->value, BillAdjustmentStatus::Approved->value])->sum('amount');

                if (round((float) $item->amount + $itemAdjusted + $amount, 2) < 0) {
                    throw new BusinessRuleException("Pengurangan melebihi nilai rincian \"{$item->description}\" (".rupiah((float) $item->amount + $itemAdjusted).').');
                }
            }

            $adjustment = SimBillAdjustment::query()->create([
                'adjustment_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'KTG'),
                'sim_bill_id' => $bill->id,
                'sim_bill_item_id' => $item?->id,
                'description' => $description,
                'amount' => $amount,
                'reason' => $reason,
                'status' => BillAdjustmentStatus::Requested,
                'requested_by' => auth()->id(),
                'requester_sim_role' => $this->sim->current->role()?->value,
            ]);

            $this->sim->activity->log('bill_adjustment_requested', "Mengajukan koreksi rincian {$adjustment->adjustment_number} untuk tagihan {$bill->bill_number}", $adjustment, [
                'bill' => $bill->bill_number,
                'amount' => $amount,
                'item' => $item?->description,
            ], $reason);

            return $adjustment;
        });
    }
}

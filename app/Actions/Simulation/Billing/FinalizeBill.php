<?php

namespace App\Actions\Simulation\Billing;

use App\Enums\BillStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBill;
use App\Simulation\SimContext;

/**
 * Kasir mengunci tagihan sebelum menerima pembayaran. Tagihan final tidak bisa ditambah rinciannya.
 */
class FinalizeBill
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimBill $bill): SimBill
    {
        $this->sim->authorize(SimAbility::ManageBilling);
        $this->sim->assertInWorkspace($bill);

        if ($bill->status !== BillStatus::Open) {
            throw new BusinessRuleException('Hanya tagihan berstatus Terbuka yang bisa difinalisasi.');
        }

        if (! $bill->items()->exists()) {
            throw new BusinessRuleException('Tagihan belum punya rincian layanan.');
        }

        $pending = GenerateBill::unbilledServices($bill->visit)->count();

        if ($pending > 0) {
            throw new BusinessRuleException("Masih ada {$pending} layanan yang belum masuk tagihan. Klik \"Perbarui rincian\" dulu.");
        }

        $bill->update(['status' => BillStatus::Final, 'finalized_at' => now()]);

        $this->sim->activity->log(
            event: 'bill_finalized',
            description: "Tagihan {$bill->bill_number} difinalisasi",
            subject: $bill,
            properties: ['total' => (float) $bill->total_amount],
        );

        return $bill;
    }
}

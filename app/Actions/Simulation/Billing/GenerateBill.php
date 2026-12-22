<?php

namespace App\Actions\Simulation\Billing;

use App\Enums\BillStatus;
use App\Enums\SimAbility;
use App\Enums\VisitServiceStatus;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillItem;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimVisitService;
use App\Simulation\SimContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kasir membuat tagihan dari layanan berstatus selesai pada satu kunjungan (U-01 → U-05B).
 * Dipanggil lagi selama tagihan masih terbuka untuk menambahkan layanan yang belum masuk.
 * Harga diambil dari unit_price yang sudah dibekukan saat layanan diberikan, bukan tarif hari ini.
 */
class GenerateBill
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimVisit $visit): SimBill
    {
        $this->sim->authorize(SimAbility::ManageBilling);
        $this->sim->assertInWorkspace($visit);

        if ($visit->status !== VisitStatus::Done) {
            throw new BusinessRuleException('Tagihan dibuat setelah kunjungan selesai atau pasien pulang.');
        }

        return DB::transaction(function () use ($visit): SimBill {
            $bill = SimBill::query()->where('sim_visit_id', $visit->id)->lockForUpdate()->first();

            if ($bill !== null && $bill->status !== BillStatus::Open) {
                throw new BusinessRuleException("Tagihan {$bill->bill_number} sudah final. Rincian tidak bisa ditambah lagi.");
            }

            $services = self::unbilledServices($visit);

            if ($services->isEmpty()) {
                throw new BusinessRuleException($bill === null
                    ? 'Belum ada layanan selesai yang bisa ditagih untuk kunjungan ini.'
                    : 'Semua layanan sudah masuk tagihan.');
            }

            $isNew = $bill === null;
            $bill ??= SimBill::query()->create([
                'sim_visit_id' => $visit->id,
                'bill_number' => $this->sim->numbers->billNumber($this->sim->workspace(), now()),
                'sim_payer_id' => $visit->sim_payer_id,
                'total_amount' => 0,
                'paid_amount' => 0,
                'status' => BillStatus::Open,
            ]);

            foreach ($services as $service) {
                SimBillItem::query()->create([
                    'sim_bill_id' => $bill->id,
                    'sim_visit_service_id' => $service->id,
                    'description' => $service->serviceType->name,
                    'qty' => $service->qty,
                    'unit_price' => $service->unit_price,
                    'amount' => $service->amount,
                ]);
            }

            $bill->update(['total_amount' => $bill->items()->sum('amount')]);

            $this->sim->activity->log(
                event: $isNew ? 'bill_generated' : 'bill_items_added',
                description: $isNew ? "Tagihan {$bill->bill_number} dibuat" : "Rincian tagihan {$bill->bill_number} ditambah",
                subject: $bill,
                properties: ['items_added' => $services->count(), 'total' => (float) $bill->total_amount],
            );

            return $bill->refresh();
        });
    }

    /**
     * Layanan selesai yang belum masuk rincian tagihan mana pun.
     *
     * @return Collection<int, SimVisitService>
     */
    public static function unbilledServices(SimVisit $visit): Collection
    {
        return SimVisitService::query()
            ->where('sim_visit_id', $visit->id)
            ->where('status', VisitServiceStatus::Done->value)
            ->whereDoesntHave('billItem')
            ->with('serviceType')
            ->orderBy('performed_at')
            ->orderBy('id')
            ->get();
    }
}

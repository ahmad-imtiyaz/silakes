<?php

namespace App\Simulation\Finance;

use App\Enums\BudgetStatus;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimBudget;
use App\Models\Simulation\SimClaimTariff;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimStockLocation;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

/**
 * Menyalin data keuangan U-05B lanjutan dari paket data ke workspace (dipanggil SimWorkspaceSeeder
 * SETELAH data logistik): akun, pusat biaya, pemasangannya ke jenis layanan, barang, dan lokasi stok,
 * serta anggaran yang sudah disetujui. Tagihan masuk tiruan tidak disalin: dibaca langsung dari paket
 * (IncomingSupplierInvoices) sampai dicatat Bagian Keuangan.
 */
class FinanceDataCopier
{
    public function __construct(private SimNumberGenerator $numbers) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $units  kode unit layanan => id
     */
    public function copy(SimWorkspace $workspace, array $payload, ?int $facilityId, array $units): void
    {
        $accounts = [];
        foreach ($this->rows($payload, 'accounts') as $row) {
            $accounts[$row['code']] = SimAccount::query()->create(Arr::only($row, ['code', 'name', 'type', 'normal_balance']))->id;
        }

        if ($accounts === []) {
            return; // paket tanpa data keuangan lanjutan
        }

        $centers = [];
        foreach ($this->rows($payload, 'cost_centers') as $row) {
            $centers[$row['code']] = SimCostCenter::query()->create([
                ...Arr::only($row, ['code', 'name', 'type']),
                'sim_service_unit_id' => isset($row['unit']) ? ($units[$row['unit']] ?? null) : null,
            ])->id;
        }

        foreach ($this->rows($payload, 'service_type_finance') as $row) {
            SimServiceType::query()->where('code', $row['service'])->update([
                'sim_account_id' => $accounts[$row['account']] ?? null,
                'sim_cost_center_id' => isset($row['cost_center']) ? $centers[$row['cost_center']] : null,
            ]);
        }

        foreach ((array) ($payload['item_category_accounts'] ?? []) as $category => $code) {
            SimItem::query()->where('category', $category)->update(['sim_account_id' => $accounts[$code]]);
        }

        foreach ((array) ($payload['item_accounts'] ?? []) as $itemCode => $code) {
            SimItem::query()->where('code', $itemCode)->update(['sim_account_id' => $accounts[$code]]);
        }

        foreach ((array) ($payload['location_cost_centers'] ?? []) as $location => $code) {
            SimStockLocation::query()->where('code', $location)->update(['sim_cost_center_id' => $centers[$code]]);
        }

        foreach ($this->budgetYears() as $year) {
            foreach ($this->rows($payload, 'budgets') as $row) {
                $this->createBudget($workspace, $row, $year, $facilityId, $accounts, $centers);
            }
        }

        // Tahap 3 (rancangan 20 bagian F): tarif paket latihan JKN tiruan, satu baris per kelas rawat inap.
        foreach ($this->rows($payload, 'claim_tariffs') as $row) {
            foreach ((array) ($row['amounts'] ?? [null => $row['amount'] ?? 0]) as $class => $amount) {
                SimClaimTariff::query()->create([
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'care_type' => $row['care_type'],
                    'bed_class' => $class === '' ? null : $class,
                    'diagnosis_codes' => array_values((array) $row['diagnosis_codes']),
                    'amount' => (float) $amount,
                ]);
            }
        }
    }

    /**
     * Tahun berjalan dulu (jadi ANG-0001 selalu tahun ini), lalu tahun pesanan awal yang berbeda
     * (mis. sesi awal Januari dengan pesanan bertanggal Desember).
     *
     * @return list<int>
     */
    private function budgetYears(): array
    {
        $current = (int) now()->year;
        $years = [$current];

        foreach (SimPurchaseOrder::query()->operational()->pluck('ordered_at') as $orderedAt) {
            $years[] = (int) $orderedAt->year;
        }

        return array_values(array_unique($years));
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $accounts
     * @param  array<string, int>  $centers
     */
    private function createBudget(SimWorkspace $workspace, array $row, int $year, ?int $facilityId, array $accounts, array $centers): void
    {
        $decidedAt = CarbonImmutable::create($year, 1, 2, 9, 0, 0);
        $decidedAt = $decidedAt->gt(now()) ? CarbonImmutable::now()->subMinute() : $decidedAt;

        $budget = SimBudget::query()->create([
            'sim_facility_id' => $facilityId,
            'budget_number' => $this->numbers->financeNumber($workspace, 'ANG'),
            'sim_cost_center_id' => $centers[$row['cost_center']],
            'fiscal_year' => $year,
            'status' => BudgetStatus::Approved,
            'submitted_at' => $decidedAt,
            'decided_at' => $decidedAt,
            'decision_note' => 'Anggaran awal dari paket data (simulasi).',
            'notes' => $row['notes'] ?? null,
        ]);

        foreach ($row['lines'] as $line) {
            $budget->lines()->create([
                'sim_account_id' => $accounts[$line['account']],
                'description' => $line['description'],
                'volume' => $line['volume'],
                'unit' => $line['unit'],
                'unit_price' => $line['unit_price'],
                'amount' => round($line['volume'] * $line['unit_price'], 2),
                'funding_source' => $line['funding_source'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function rows(array $payload, string $key): array
    {
        return array_values((array) ($payload[$key] ?? []));
    }
}

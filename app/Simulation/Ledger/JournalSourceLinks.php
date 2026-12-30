<?php

namespace App\Simulation\Ledger;

use App\Enums\JournalSourceType;
use App\Livewire\Simulation\Billing\BillIndex;
use App\Models\Simulation\SimAssetDisposal;
use App\Models\Simulation\SimBillAdjustment;
use App\Models\Simulation\SimJournal;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimSupplierPayment;
use App\Models\SimWorkspace;
use App\Simulation\Claims\ClaimAccess;
use App\Simulation\Finance\FinanceAccess;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Payroll\PayrollAccess;

/**
 * Tautan ke dokumen asal jurnal (tagihan, tagihan pemasok, aset, penyusutan, daftar gaji, klaim), hanya bila peran aktif boleh
 * membuka halaman tujuannya. Dokumen dicari sekaligus per jenis agar daftar panjang tidak N+1.
 */
final class JournalSourceLinks
{
    /**
     * @param  iterable<SimJournal|SourceDocument>  $items
     * @return array<string, string> "jenis:id" => url
     */
    public static function for(SimWorkspace $workspace, iterable $items): array
    {
        $ids = [];
        foreach ($items as $item) {
            $key = self::key($item);
            if ($key !== null) {
                [$type, $id] = explode(':', $key);
                $ids[$type][] = (int) $id;
            }
        }

        $bills = BillIndex::canOpen();
        $finance = FinanceAccess::canOpen();
        $logistics = LogisticsAccess::canOpen();
        $payroll = PayrollAccess::canOpen();
        $claims = ClaimAccess::canOpen();
        $links = [];

        foreach ($ids as $type => $list) {
            $list = array_values(array_unique($list));
            $targets = match (JournalSourceType::from($type)) {
                JournalSourceType::Bill => $bills ? array_combine($list, array_map(fn (int $id) => route('sim.billing.show', [$workspace, $id]), $list)) : [],
                JournalSourceType::BillAdjustment => $bills ? SimBillAdjustment::query()->whereIn('id', $list)->pluck('sim_bill_id', 'id')
                    ->map(fn ($bill) => route('sim.billing.show', [$workspace, $bill]))->all() : [],
                JournalSourceType::Payment => $bills ? SimPayment::query()->whereIn('id', $list)->pluck('sim_bill_id', 'id')
                    ->map(fn ($bill) => route('sim.billing.show', [$workspace, $bill]))->all() : [],
                JournalSourceType::SupplierInvoice => $finance ? array_combine($list, array_map(fn (int $id) => route('sim.finance.invoice', [$workspace, $id]), $list)) : [],
                JournalSourceType::SupplierPayment => $finance ? SimSupplierPayment::query()->whereIn('id', $list)->pluck('sim_supplier_invoice_id', 'id')
                    ->map(fn ($invoice) => route('sim.finance.invoice', [$workspace, $invoice]))->all() : [],
                JournalSourceType::Depreciation => $logistics ? array_fill_keys($list, route('sim.logistics.assets', [$workspace, 'tab' => 'penyusutan'])) : [],
                JournalSourceType::AssetDisposal => $logistics ? SimAssetDisposal::query()->whereIn('id', $list)->pluck('sim_asset_id', 'id')
                    ->map(fn ($asset) => route('sim.logistics.asset', [$workspace, $asset]))->all() : [],
                JournalSourceType::Payroll, JournalSourceType::PayrollPayment, JournalSourceType::DeductionRemittance => $payroll
                    ? array_combine($list, array_map(fn (int $id) => route('sim.finance.payroll', [$workspace, $id]), $list)) : [],
                JournalSourceType::ClaimPayment => $claims
                    ? array_combine($list, array_map(fn (int $id) => route('sim.finance.claim', [$workspace, $id]), $list)) : [],
            };

            foreach ($targets as $id => $url) {
                $links["{$type}:{$id}"] = $url;
            }
        }

        return $links;
    }

    public static function key(SimJournal|SourceDocument $item): ?string
    {
        if ($item instanceof SourceDocument) {
            return $item->key();
        }

        return $item->source_type !== null && $item->source_id !== null ? "{$item->source_type->value}:{$item->source_id}" : null;
    }
}

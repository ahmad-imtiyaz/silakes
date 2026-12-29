<?php

namespace App\Simulation\Logistics;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimGoodsReceiptLine;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockLocation;
use App\Models\SimWorkspace;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonInterface;

/**
 * Membentuk aset dari penerimaan barang bertanda aset (rancangan 18 bagian E): jumlah lolos N → N aset
 * (`AST-`), satu per unit barang, berstatus *di gudang* di lokasi penerimaan. Harga perolehan = harga satuan
 * pesanan, tanggal perolehan = tanggal penerimaan, umur manfaat & nilai sisa dari data barang.
 */
class AssetRegistrar
{
    public const MAX_PER_LINE = 100;

    public function __construct(private SimNumberGenerator $numbers) {}

    /**
     * @return list<SimAsset>
     */
    public function fromReceipt(SimWorkspace $workspace, SimGoodsReceiptLine $line, SimItem $item, SimStockLocation $location, int $quantity, float $unitCost, CarbonInterface $receivedAt): array
    {
        $assets = [];

        for ($i = 0; $i < $quantity; $i++) {
            $assets[] = SimAsset::query()->create([
                'sim_facility_id' => $location->sim_facility_id,
                'asset_number' => $this->numbers->logisticsNumber($workspace, 'AST'),
                'sim_item_id' => $item->id,
                'name' => $item->name,
                'asset_group' => $item->asset_group,
                'sim_stock_location_id' => $location->id,
                'sim_goods_receipt_line_id' => $line->id,
                'acquired_on' => $receivedAt->toDateString(),
                'acquisition_cost' => $unitCost,
                'useful_life_months' => max(1, (int) $item->useful_life_months),
                'residual_value' => (float) $item->residual_value,
                'condition' => AssetCondition::Good,
                'status' => AssetStatus::InStorage,
            ]);
        }

        return $assets;
    }
}

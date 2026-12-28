<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\AccountType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimStockLocation;
use App\Simulation\SimContext;

/**
 * Pemasangan akun dan pusat biaya (rancangan 12): jenis layanan → akun pendapatan + pusat biaya,
 * barang → akun belanja, lokasi stok → pusat biaya. Dasar pembebanan pesanan ke anggaran.
 */
class LinkFinanceCodes
{
    public function __construct(private SimContext $sim) {}

    public function serviceType(SimServiceType $type, ?SimAccount $account, ?SimCostCenter $center): SimServiceType
    {
        $this->sim->authorize(SimAbility::ManageFinanceSetup);
        $this->sim->assertInWorkspace($type);
        $this->assertAccount($account, AccountType::Revenue, 'Jenis layanan dipasang ke akun pendapatan.');
        $this->assertCenter($center);

        $type->update(['sim_account_id' => $account?->id, 'sim_cost_center_id' => $center?->id]);
        $this->sim->activity->log('service_type_finance_linked', "Memasang akun & pusat biaya layanan {$type->code}", $type, [
            'account' => $account?->code,
            'cost_center' => $center?->code,
        ]);

        return $type;
    }

    public function item(SimItem $item, ?SimAccount $account): SimItem
    {
        $this->sim->authorize(SimAbility::ManageFinanceSetup);
        $this->sim->assertInWorkspace($item);
        $this->assertAccount($account, AccountType::Expense, 'Barang dipasang ke akun belanja.');

        $item->update(['sim_account_id' => $account?->id]);
        $this->sim->activity->log('item_account_linked', "Memasang akun belanja barang {$item->code}", $item, ['account' => $account?->code]);

        return $item;
    }

    public function location(SimStockLocation $location, ?SimCostCenter $center): SimStockLocation
    {
        $this->sim->authorize(SimAbility::ManageFinanceSetup);
        $this->sim->assertInWorkspace($location);
        $this->assertCenter($center);

        if ($center !== null && $location->isQuarantine()) {
            throw new BusinessRuleException("{$location->name} hanya tempat menahan stok, jadi tidak dipasang ke pusat biaya.");
        }

        $location->update(['sim_cost_center_id' => $center?->id]);
        $this->sim->activity->log('location_cost_center_linked', "Memasang pusat biaya lokasi {$location->name}", $location, ['cost_center' => $center?->code]);

        return $location;
    }

    private function assertAccount(?SimAccount $account, AccountType $type, string $message): void
    {
        if ($account === null) {
            return;
        }

        $this->sim->assertInWorkspace($account);

        if ($account->type !== $type) {
            throw new BusinessRuleException("{$message} Akun {$account->code} berjenis {$account->type->label()}.");
        }
    }

    private function assertCenter(?SimCostCenter $center): void
    {
        if ($center !== null) {
            $this->sim->assertInWorkspace($center);
        }
    }
}

<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Usulan kebutuhan satu barang dari satu unit pemakai untuk satu bulan (dokumen Bu Arum:
 * "Gunakan saldo, konsumsi, dan usulan unit untuk merencanakan kebutuhan").
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'sim_stock_location_id', 'sim_item_id', 'period', 'quantity', 'note', 'proposed_by', 'proposer_sim_role'])]
class SimDemandProposal extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SimStockLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(SimStockLocation::class, 'sim_stock_location_id');
    }

    /**
     * @return BelongsTo<SimItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(SimItem::class, 'sim_item_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }
}

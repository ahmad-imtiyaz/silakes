<?php

namespace App\Models\Simulation;

use App\Enums\VisitServiceStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Layanan yang diterima pada kunjungan; sumber tagihan. Harga dibekukan saat transaksi.
 */
#[Fillable(['sim_workspace_id', 'sim_visit_id', 'sim_service_type_id', 'sim_ancillary_order_id', 'qty', 'unit_price', 'amount', 'status', 'performed_at'])]
class SimVisitService extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'status' => VisitServiceStatus::class,
            'performed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimVisit, $this>
     */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(SimVisit::class, 'sim_visit_id');
    }

    /**
     * @return BelongsTo<SimServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(SimServiceType::class, 'sim_service_type_id');
    }

    /**
     * @return BelongsTo<SimAncillaryOrder, $this>
     */
    public function ancillaryOrder(): BelongsTo
    {
        return $this->belongsTo(SimAncillaryOrder::class, 'sim_ancillary_order_id');
    }

    /**
     * @return HasOne<SimBillItem, $this>
     */
    public function billItem(): HasOne
    {
        return $this->hasOne(SimBillItem::class);
    }
}

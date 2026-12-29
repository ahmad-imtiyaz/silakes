<?php

namespace App\Models\Simulation;

use App\Enums\ProcurementPlanKind;
use App\Enums\ProcurementPlanStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Rencana pengadaan U-05C, dua jenis (`kind`):
 *  - rencana kebutuhan satu bulan: saldo + konsumsi bulan lalu + usulan unit → jumlah usulan;
 *  - usulan pemesanan ulang (Tahap 3): barang yang mencapai titik pesan ulang → sampai stok maksimum.
 * Keduanya disetujui Pemberi Persetujuan, lalu menjadi dasar pesanan ke pemasok.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'plan_number', 'kind', 'period', 'consumption_month', 'status', 'calculated_at', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_at', 'decided_by', 'decision_note', 'notes'])]
class SimProcurementPlan extends Model
{
    use BelongsToWorkspace;

    /** @var array<string, mixed> */
    protected $attributes = ['kind' => 'monthly'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ProcurementPlanKind::class,
            'status' => ProcurementPlanStatus::class,
            'period' => 'date',
            'consumption_month' => 'date',
            'calculated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function isReorder(): bool
    {
        return $this->kind === ProcurementPlanKind::Reorder;
    }

    /** Perkiraan nilai rencana = Σ jumlah usulan × perkiraan harga. */
    public function total(): float
    {
        return round((float) $this->lines->sum(fn (SimProcurementPlanLine $line) => $line->proposed_quantity * (float) $line->unit_price), 2);
    }

    /**
     * @return HasMany<SimProcurementPlanLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimProcurementPlanLine::class);
    }

    /**
     * @return HasMany<SimPurchaseOrder, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(SimPurchaseOrder::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}

<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Peminjaman berkas (tracer).
 */
#[Fillable(['sim_workspace_id', 'sim_record_file_id', 'sim_service_unit_id', 'borrower_name', 'purpose', 'out_at', 'due_at', 'returned_at'])]
class SimRecordLoan extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'out_at' => 'datetime',
            'due_at' => 'date',
            'returned_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimRecordFile, $this>
     */
    public function recordFile(): BelongsTo
    {
        return $this->belongsTo(SimRecordFile::class, 'sim_record_file_id');
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function borrowerUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * Terlambat: belum kembali dan sudah lewat tanggal harus kembali.
     */
    public function isOverdue(): bool
    {
        return $this->returned_at === null && $this->due_at->lt(today());
    }
}

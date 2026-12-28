<?php

namespace App\Models;

use App\Enums\RestoreTestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan uji pemulihan: isi cadangan dipulihkan ke ruang uji (basis data terpisah) lalu dicocokkan (K-1–K-6).
 *
 * checks: kode => {label, passed, detail, items}; tables: nama tabel => {expected, restored, skipped_columns}.
 */
#[Fillable(['backup_id', 'status', 'checks', 'tables', 'duration_ms', 'notes', 'tested_by'])]
class RestoreTest extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RestoreTestStatus::class,
            'checks' => 'array',
            'tables' => 'array',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Backup, $this>
     */
    public function backup(): BelongsTo
    {
        return $this->belongsTo(Backup::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function tester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tested_by');
    }

    public function passed(): bool
    {
        return $this->status === RestoreTestStatus::Passed;
    }
}

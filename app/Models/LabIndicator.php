<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Indikator monitoring lab (Panduan Bab 9.1, tujuh indikator). Target bisa diubah Kepala Lab karena tabel Panduan
 * hanya "target mutu internal yang diusulkan". Capaian dihitung `LabIndicatorCalculator`, angka semester dibekukan di snapshot.
 */
#[Fillable(['code', 'name', 'target_value', 'unit_label', 'target_text', 'source_text', 'position'])]
class LabIndicator extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['target_value' => 'decimal:2'];
    }

    /**
     * @return HasMany<LabIndicatorSnapshot, $this>
     */
    public function snapshots(): HasMany
    {
        return $this->hasMany(LabIndicatorSnapshot::class);
    }

    public function isCount(): bool
    {
        return $this->unit_label !== '%';
    }
}

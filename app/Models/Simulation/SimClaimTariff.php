<?php

namespace App\Models\Simulation;

use App\Enums\BedClass;
use App\Enums\ClaimCareType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tarif paket latihan JKN tiruan per kelompok kasus + jenis rawat (+ kelas untuk rawat inap). Hanya tabel
 * latihan dari paket data, bukan tarif INA-CBG (rancangan 20 bagian F).
 */
#[Fillable(['sim_workspace_id', 'code', 'name', 'care_type', 'bed_class', 'diagnosis_codes', 'amount'])]
class SimClaimTariff extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'care_type' => ClaimCareType::class,
            'bed_class' => BedClass::class,
            'diagnosis_codes' => 'array',
            'amount' => 'decimal:2',
        ];
    }

    /** Label singkat: "RI-01 Demam & infeksi (Kelas 3)". */
    public function label(): string
    {
        return trim("{$this->code} {$this->name}".($this->bed_class !== null ? " ({$this->bed_class->label()})" : ''));
    }
}

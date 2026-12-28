<?php

namespace App\Models\Simulation;

use App\Enums\FacilityType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Fasilitas simulasi fiktif (RS / Puskesmas). Satu ruang simulasi berisi satu fasilitas (keputusan user
 * 29 Des 2026); jenisnya menentukan menu dan logo yang tampil.
 *
 * @property array<string, mixed>|null $profile
 */
#[Fillable(['sim_workspace_id', 'type', 'code', 'name', 'address', 'profile', 'logo_path'])]
class SimFacility extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => FacilityType::class,
            'profile' => 'array',
        ];
    }

    public function isPuskesmas(): bool
    {
        return $this->type === FacilityType::Puskesmas;
    }

    /** Slot gambar logo fasilitas fiktif (bisa diganti lewat /admin/tampilan). */
    public function logoSlot(): string
    {
        return $this->isPuskesmas() ? 'logo-puskesmas-simulasi' : 'logo-rs-simulasi';
    }

    /** Slot ilustrasi gedung fasilitas di beranda ruang simulasi. */
    public function imageSlot(): string
    {
        return $this->isPuskesmas() ? 'fasilitas-puskesmas' : 'fasilitas-rs';
    }

    /**
     * @return HasMany<SimRegion, $this>
     */
    public function regions(): HasMany
    {
        return $this->hasMany(SimRegion::class);
    }

    /**
     * @return HasMany<SimServiceUnit, $this>
     */
    public function serviceUnits(): HasMany
    {
        return $this->hasMany(SimServiceUnit::class);
    }

    /**
     * @return HasMany<SimWard, $this>
     */
    public function wards(): HasMany
    {
        return $this->hasMany(SimWard::class);
    }

    /**
     * @return HasMany<SimEmployee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(SimEmployee::class);
    }

    /**
     * @return HasMany<SimVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(SimVisit::class);
    }
}

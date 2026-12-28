<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimProgramTarget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Register sasaran (keluaran U-06 "Register kegiatan dan sasaran"): daftar orang per kelompok sasaran,
 * desa, dan Posyandu dengan pengenal SAS-. Dipakai halaman Pencatatan Kegiatan & Sasaran dan cetaknya.
 */
final class TargetRegister
{
    public const STATUSES = ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'semua' => 'Semua status'];

    /**
     * @return Builder<SimProgramTarget>
     */
    public static function filtered(string $group, string $region = '', string $network = '', string $status = 'aktif', string $search = ''): Builder
    {
        $term = trim($search);

        return SimProgramTarget::query()
            ->with(['region', 'networkUnit', 'patient', 'duplicateOf'])
            ->when($group !== '', fn (Builder $q) => $q->where('target_group', $group))
            ->when(ctype_digit($region), fn (Builder $q) => $q->where('sim_region_id', (int) $region))
            ->when(ctype_digit($network), fn (Builder $q) => $q->where('sim_network_unit_id', (int) $network))
            ->when($status === 'aktif', fn (Builder $q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn (Builder $q) => $q->where('is_active', false))
            ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$term}%")
                ->orWhere('target_number', 'like', "%{$term}%")
                ->orWhere('guardian_name', 'like', "%{$term}%")))
            ->orderBy('target_number');
    }
}

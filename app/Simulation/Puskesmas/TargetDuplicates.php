<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimProgramTarget;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Kemungkinan sasaran ganda di register sasaran (pemeriksaan V-3): nama (tanpa beda huruf besar/kecil
 * dan spasi berlebih) + tanggal lahir + desa domisili sama, pada kelompok sasaran yang sama. Hanya
 * sasaran aktif yang diperiksa; sasaran yang sudah dinonaktifkan sebagai duplikat tidak muncul lagi.
 */
final class TargetDuplicates
{
    /**
     * Kelompok calon duplikat (masing-masing paling sedikit dua sasaran), urut pengenal sasaran.
     *
     * @param  list<int>|null  $regionIds  batasi ke desa tertentu
     * @return Collection<int, EloquentCollection<int, SimProgramTarget>>
     */
    public function groups(?string $targetGroup = null, ?array $regionIds = null): Collection
    {
        return SimProgramTarget::query()
            ->active()
            ->with(['region', 'networkUnit'])
            ->when($targetGroup !== null, fn ($q) => $q->where('target_group', $targetGroup))
            ->when($regionIds !== null, fn ($q) => $q->whereIn('sim_region_id', $regionIds))
            ->orderBy('target_number')
            ->get()
            ->groupBy(fn (SimProgramTarget $target) => self::key($target))
            ->filter(fn (EloquentCollection $group) => $group->count() > 1)
            ->values()
            ->toBase();
    }

    /**
     * Jumlah sasaran yang tampak ganda (selain yang pertama di tiap kelompok).
     *
     * @param  list<int>|null  $regionIds
     */
    public function extraCount(?string $targetGroup = null, ?array $regionIds = null): int
    {
        return (int) $this->groups($targetGroup, $regionIds)->sum(fn (EloquentCollection $group) => $group->count() - 1);
    }

    public static function key(SimProgramTarget $target): string
    {
        $name = mb_strtolower(preg_replace('/\s+/u', ' ', trim($target->name)) ?? $target->name);

        return implode('|', [$target->target_group, $name, $target->birth_date?->toDateString() ?? '-', $target->sim_region_id]);
    }
}

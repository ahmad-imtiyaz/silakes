<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimTargetEstimate;
use App\Models\SimWorkspace;
use Illuminate\Support\Collection;

/**
 * Tabel sasaran (keluaran U-06 "Profil wilayah dan tabel sasaran"): per desa × kelompok sasaran, angka
 * sasaran profil wilayah untuk satu tahun beserta sumber datanya, berdampingan dengan jumlah orang aktif
 * di register sasaran (terdaftar paling lambat akhir tahun itu). Dipakai halaman profil dan cetaknya.
 */
final class TargetTable
{
    /**
     * @param  list<array{code: string, name: string, note: ?string}>  $groups
     * @param  list<array{region: SimRegion, cells: array<string, array{estimate: ?SimTargetEstimate, registered: int}>}>  $rows
     * @param  array<string, array{estimate: ?int, registered: int}>  $totals
     */
    public function __construct(
        public readonly int $year,
        public readonly array $groups,
        public readonly array $rows,
        public readonly array $totals,
    ) {}

    public static function for(SimWorkspace $workspace, int $year): self
    {
        $groups = [];
        foreach (PuskesmasSettings::for($workspace)->targetGroups as $code => $group) {
            $groups[] = ['code' => $code, 'name' => $group['name'], 'note' => $group['note']];
        }
        $regions = SimRegion::query()->orderBy('code')->get();
        $estimates = SimTargetEstimate::query()->where('year', $year)->get()
            ->keyBy(fn (SimTargetEstimate $estimate) => $estimate->sim_region_id.'|'.$estimate->target_group);
        $registered = SimProgramTarget::query()->active()
            ->whereDate('registered_on', '<=', sprintf('%04d-12-31', $year))
            ->selectRaw('sim_region_id, target_group, count(*) as total')
            ->groupBy('sim_region_id', 'target_group')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->sim_region_id.'|'.$row->target_group => (int) $row->getAttribute('total')]);

        $rows = [];
        $estimateTotals = [];
        $registeredTotals = [];

        foreach ($regions as $region) {
            $cells = [];
            foreach ($groups as $group) {
                $key = $region->id.'|'.$group['code'];
                $estimate = $estimates->get($key);
                $count = (int) $registered->get($key, 0);
                $cells[$group['code']] = ['estimate' => $estimate, 'registered' => $count];
                $registeredTotals[$group['code']] = ($registeredTotals[$group['code']] ?? 0) + $count;
                if ($estimate !== null) {
                    $estimateTotals[$group['code']] = ($estimateTotals[$group['code']] ?? 0) + $estimate->estimated_count;
                }
            }
            $rows[] = ['region' => $region, 'cells' => $cells];
        }

        $totals = [];
        foreach ($groups as $group) {
            $totals[$group['code']] = ['estimate' => $estimateTotals[$group['code']] ?? null, 'registered' => $registeredTotals[$group['code']] ?? 0];
        }

        return new self($year, $groups, $rows, $totals);
    }

    /**
     * Tahun yang punya angka tabel sasaran, ditambah tahun berjalan.
     *
     * @return Collection<int, int>
     */
    public static function years(): Collection
    {
        return SimTargetEstimate::query()->distinct()->pluck('year')->map(fn ($year) => (int) $year)
            ->push((int) now()->year)->unique()->sortDesc()->values();
    }

    /** Sumber data yang dipakai di tabel tahun ini (untuk catatan kaki). */
    public function sources(): string
    {
        return collect($this->rows)->flatMap(fn (array $row) => collect($row['cells'])->pluck('estimate')->filter()->pluck('data_source'))
            ->filter()->unique()->implode('; ');
    }
}

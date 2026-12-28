<?php

namespace App\Simulation\Puskesmas;

use App\Enums\DenominatorSource;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimProgramIndicator;
use App\Models\Simulation\SimProgramTarget;
use App\Models\Simulation\SimRegion;
use App\Models\Simulation\SimTargetEstimate;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Menghitung cakupan indikator program dari data peserta kegiatan (dokumen Bu Arum U-06: "Cakupan dapat
 * dihitung kembali menurut sasaran, wilayah, dan periode"). Angkanya selalu dihitung ulang, tidak diketik.
 *
 * - Pembilang per desa = jumlah ORANG berbeda (pengenal SAS-) yang aktif di register, termasuk kelompok
 *   sasaran indikator, berdomisili di desa itu, dan tercatat DILAYANI minimal sekali pada kegiatan
 *   program berjenis yang dihitung indikator, bertanggal di bulan itu. Desa = domisili sasaran, bukan
 *   lokasi kegiatan.
 * - Penyebut = sasaran terdaftar (orang aktif di register yang terdaftar paling lambat akhir bulan) atau
 *   angka tabel sasaran desa untuk tahun periode, sesuai sumber penyebut indikator.
 * - Gabungan = Σ pembilang ÷ Σ penyebut (bukan rata-rata persen tiap desa).
 *
 * Contoh bukti praktik: Desa A 45/50 = 90,0%, Desa B 33/50 = 66,0%, gabungan 78/100 = 78,0% (target 85%).
 */
class CoverageCalculator
{
    /**
     * @param  list<int>|null  $regionIds  batasi ke desa tertentu (di dalam wilayah program)
     */
    public function calculate(SimProgramIndicator $indicator, CarbonInterface $month, ?array $regionIds = null): CoverageResult
    {
        $indicator->loadMissing('program');
        $start = CarbonImmutable::instance($month)->startOfMonth();
        $end = $start->endOfMonth();
        $target = (float) $indicator->target_percent;

        $programRegions = $indicator->program->regionIds();
        $regions = SimRegion::query()
            ->when($programRegions !== [], fn ($q) => $q->whereIn('id', $programRegions))
            ->when($regionIds !== null, fn ($q) => $q->whereIn('id', $regionIds))
            ->orderBy('code')
            ->get();

        // Sasaran dasar: aktif, kelompok sasaran indikator, terdaftar paling lambat akhir bulan.
        $targetRegion = SimProgramTarget::query()
            ->active()
            ->where('target_group', $indicator->target_group)
            ->whereIn('sim_region_id', $regions->modelKeys())
            ->whereDate('registered_on', '<=', $end->toDateString())
            ->pluck('sim_region_id', 'id');

        // Kehadiran yang dilayani pada kegiatan program berjenis yang dihitung, di bulan itu.
        $served = SimActivityParticipant::query()
            ->join('sim_program_activities', 'sim_program_activities.id', '=', 'sim_activity_participants.sim_program_activity_id')
            ->where('sim_program_activities.sim_program_id', $indicator->sim_program_id)
            ->whereIn('sim_program_activities.activity_kind', $indicator->counted_kinds)
            ->whereDate('sim_program_activities.held_on', '>=', $start->toDateString())
            ->whereDate('sim_program_activities.held_on', '<=', $end->toDateString())
            ->where('sim_activity_participants.served', true)
            ->pluck('sim_activity_participants.sim_program_target_id');

        $unidentified = $served->filter(fn ($id) => $id === null)->count();
        $visitsByRegion = [];
        $peopleByRegion = [];

        foreach ($served->filter() as $targetId) {
            $regionId = $targetRegion[(int) $targetId] ?? null;
            if ($regionId === null) {
                continue; // sasaran nonaktif / kelompok lain / di luar wilayah: tidak dihitung
            }

            $visitsByRegion[$regionId] = ($visitsByRegion[$regionId] ?? 0) + 1;
            $peopleByRegion[$regionId][(int) $targetId] = true;
        }

        $registered = $targetRegion->countBy()->all();
        $estimates = $indicator->denominator_source === DenominatorSource::Estimate
            ? SimTargetEstimate::query()
                ->whereIn('sim_region_id', $regions->modelKeys())
                ->where('target_group', $indicator->target_group)
                ->where('year', $start->year)
                ->pluck('estimated_count', 'sim_region_id')
                ->all()
            : [];

        $rows = [];
        foreach ($regions as $region) {
            $denominator = $indicator->denominator_source === DenominatorSource::Estimate
                ? (isset($estimates[$region->id]) ? (int) $estimates[$region->id] : null)
                : (int) ($registered[$region->id] ?? 0);

            $rows[] = new CoverageRow(
                $region,
                count($peopleByRegion[$region->id] ?? []),
                $denominator,
                $visitsByRegion[$region->id] ?? 0,
                $target,
            );
        }

        $complete = $rows !== [] && array_filter($rows, fn (CoverageRow $row) => $row->denominator === null) === [];
        $total = new CoverageRow(
            null,
            array_sum(array_map(fn (CoverageRow $row) => $row->numerator, $rows)),
            $complete ? array_sum(array_map(fn (CoverageRow $row) => (int) $row->denominator, $rows)) : null,
            array_sum(array_map(fn (CoverageRow $row) => $row->visits, $rows)),
            $target,
        );

        return new CoverageResult($indicator, $start, $rows, $total, $unidentified);
    }
}

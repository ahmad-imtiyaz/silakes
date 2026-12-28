<?php

namespace App\Simulation\Puskesmas;

use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimProgramIndicator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Pemeriksaan sebelum laporan bulanan final (dokumen Bu Arum U-06: "Validasi kelengkapan angka dan
 * penyebut"; rancangan 14 V-1–V-5):
 *
 * - V-1 penyebut kosong/nol (memblokir), V-2 pembilang > penyebut (memblokir);
 * - V-3 kemungkinan sasaran ganda, V-4 peserta tanpa pengenal sasaran, V-5 jejaring belum melapor
 *   (peringatan: boleh final bila laporan diberi catatan).
 */
final class ProgramReportChecks
{
    /**
     * @param  list<int>|null  $regionIds
     * @return list<ProgramCheck>
     */
    public static function run(SimProgramIndicator $indicator, CarbonInterface $month, ?array $regionIds = null, ?CoverageResult $result = null): array
    {
        $start = CarbonImmutable::instance($month)->startOfMonth();
        $result ??= app(CoverageCalculator::class)->calculate($indicator, $start, $regionIds);
        $regionIdsInScope = array_values(array_filter(array_map(fn (CoverageRow $row) => $row->region?->id, $result->rows)));

        return [
            new ProgramCheck('V-1', 'Penyebut setiap desa terisi dan bukan nol', true, array_map(
                fn (CoverageRow $row) => ($row->region->name ?? '–').': penyebut '.($row->denominator === null ? 'kosong (angka sasaran belum diisi)' : 'nol'),
                $result->missingDenominators(),
            )),
            new ProgramCheck('V-2', 'Pembilang tidak melebihi penyebut', true, array_values(array_map(
                fn (CoverageRow $row) => ($row->region->name ?? '–').": pembilang {$row->numerator} lebih besar dari penyebut {$row->denominator}",
                array_filter($result->rows, fn (CoverageRow $row) => $row->exceedsDenominator()),
            ))),
            new ProgramCheck('V-3', 'Tidak ada kemungkinan sasaran ganda', false, array_values(app(TargetDuplicates::class)
                ->groups($indicator->target_group, $regionIdsInScope)
                ->map(fn (EloquentCollection $group) => $group->pluck('target_number')->implode(' & ').' '.$group->first()?->name.' ('.($group->first()?->region->name ?? '–').')')
                ->all())),
            new ProgramCheck('V-4', 'Semua peserta kegiatan yang dihitung punya pengenal sasaran', false, self::unidentified($indicator, $start)),
            new ProgramCheck('V-5', 'Semua jejaring sudah melapor (baris RPK yang tanggalnya lewat sudah ada kegiatannya)', false, array_values(array_map(
                fn (array $entry) => $entry['line']->name.' · jadwal '.$entry['line']->planned_on?->translatedFormat('d M Y').' belum ada kegiatannya',
                array_filter(ActivityCalendar::month($start, $indicator->sim_program_id, $regionIdsInScope), fn (array $entry) => $entry['status'] === ActivityCalendar::MISSED),
            ))),
        ];
    }

    /**
     * @param  list<ProgramCheck>  $checks
     */
    public static function blocked(array $checks): bool
    {
        return array_filter($checks, fn (ProgramCheck $check) => $check->blocking && ! $check->passed()) !== [];
    }

    /**
     * @param  list<ProgramCheck>  $checks
     */
    public static function hasWarnings(array $checks): bool
    {
        return array_filter($checks, fn (ProgramCheck $check) => ! $check->blocking && ! $check->passed()) !== [];
    }

    /**
     * Kehadiran dilayani tanpa pengenal sasaran pada kegiatan yang dihitung indikator, dikelompokkan per kegiatan.
     *
     * @return list<string>
     */
    private static function unidentified(SimProgramIndicator $indicator, CarbonImmutable $start): array
    {
        return array_values(SimActivityParticipant::query()
            ->join('sim_program_activities', 'sim_program_activities.id', '=', 'sim_activity_participants.sim_program_activity_id')
            ->where('sim_program_activities.sim_program_id', $indicator->sim_program_id)
            ->whereIn('sim_program_activities.activity_kind', $indicator->counted_kinds)
            ->whereDate('sim_program_activities.held_on', '>=', $start->toDateString())
            ->whereDate('sim_program_activities.held_on', '<=', $start->endOfMonth()->toDateString())
            ->where('sim_activity_participants.served', true)
            ->whereNull('sim_activity_participants.sim_program_target_id')
            ->selectRaw('sim_program_activities.activity_number as number, count(*) as total')
            ->groupBy('sim_program_activities.activity_number')
            ->orderBy('sim_program_activities.activity_number')
            ->get()
            ->map(fn ($row) => "{$row->getAttribute('number')}: {$row->getAttribute('total')} peserta tanpa pengenal sasaran (tidak ikut dihitung)")
            ->all());
    }
}

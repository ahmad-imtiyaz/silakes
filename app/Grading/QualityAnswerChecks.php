<?php

namespace App\Grading;

use App\Enums\FmeaStatus;
use App\Enums\IncidentType;
use App\Enums\InvestigationKind;
use App\Enums\MeasurementOutcome;
use App\Enums\MeasurementStatus;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\RcaStatus;
use App\Models\Simulation\SimFmeaMode;
use App\Models\Simulation\SimFmeaSheet;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\SimWorkspace;
use Carbon\CarbonImmutable;

/**
 * Baris kunci jawaban U-04 (rancangan 21, kunci jawaban buatan sendiri): laporan KASUS-U04-01, RCA final,
 * FMEA alur pelabelan + tindakannya sebelum perubahan, validasi pengukuran bulan lalu, jebakan INM-06 (target ≤)
 * dan INM-08 (penyebut nol), serta tindak lanjut lewat tenggat TLP-0004. "Bulan lalu" dihitung dari tanggal muat.
 */
final class QualityAnswerChecks
{
    private CarbonImmutable $previous;

    public function __construct(SimWorkspace $workspace)
    {
        $this->previous = CarbonImmutable::parse(($workspace->seeded_at ?? now())->format('Y-m-d'))->startOfMonth()->subMonthNoOverflow();
    }

    /**
     * @param  array<string, mixed>  $expected  expected_results['U-04']
     * @param  array<string, array<string, mixed>>  $traps  jebakan U-04 yang ada di paket
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function rows(array $expected, array $traps): array
    {
        $rows = [];
        $incident = null;

        if (is_array($expected['incident'] ?? null)) {
            [$row, $incident] = $this->incidentCheck($expected['incident']);
            $rows[] = $row;
            $rows[] = $this->rcaCheck($incident);
        }

        if (is_array($expected['fmea'] ?? null)) {
            $sheet = SimFmeaSheet::query()->with('modes')->where('case_key', (string) ($expected['fmea']['case_key'] ?? ''))->latest('id')->first();
            $rows[] = $this->fmeaCheck($sheet, $expected['fmea']);
            $rows[] = $this->fmeaActionsCheck($sheet);
        }

        if (is_array($expected['validation'] ?? null)) {
            $rows[] = $this->validationCheck();
        }

        if (isset($traps['upper_bound_target'])) {
            $rows[] = $this->upperBoundCheck($traps['upper_bound_target'], (array) ($expected['upper_bound'] ?? []));
        }

        if (isset($traps['zero_denominator'])) {
            $rows[] = $this->zeroDenominatorCheck($traps['zero_denominator']);
        }

        if (is_array($expected['overdue_action'] ?? null)) {
            $rows[] = $this->overdueActionCheck((string) ($expected['overdue_action']['action_number'] ?? ''));
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{0: array{key: string, unit: string, title: string, expected: string, actual: string, status: string}, 1: SimIncident|null}
     */
    private function incidentCheck(array $expected): array
    {
        $code = (string) ($expected['case_code'] ?? '');
        $type = IncidentType::tryFrom((string) ($expected['incident_type'] ?? '')) ?? IncidentType::Knc;
        $incidents = SimIncident::query()->with('rca')->where('case_code', $code)->where('is_history', false)->orderBy('id')->get();
        $incident = $incidents->first(fn (SimIncident $i) => $i->reviewed_at !== null) ?? $incidents->first();

        $status = match (true) {
            $incident === null => 'pending',
            $incident->reviewed_at === null => 'pending',
            $incident->incident_type === $type && ! $incident->isReviewLate() => 'match',
            default => 'mismatch',
        };

        $actual = $incident === null ? 'Belum dilaporkan'
            : "{$incident->incident_number} · ".strtoupper($incident->incident_type->value)
                .($incident->reviewed_at ? ' · ditelaah '.$incident->reviewed_at->translatedFormat('d M Y H.i').($incident->isReviewLate() ? ' (lewat 2 × 24 jam)' : '') : ' · belum ditelaah')
                .($incidents->count() > 1 ? " · {$incidents->count()} laporan dengan kode sama" : '');

        return [$this->row('u04.incident_report', "Laporan insiden {$code}",
            "Dilaporkan dengan kode kasus (tanpa nama pasien); jenis setelah telaah {$type->label()}; telaah awal ≤ 2 × 24 jam", $actual, $status), $incident];
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function rcaCheck(?SimIncident $incident): array
    {
        $rca = $incident?->rca;
        $actions = $rca ? SimQualityAction::query()->fromSource(QualityActionSource::Rca, $rca->id)->get() : collect();

        return $this->row('u04.rca', 'RCA insiden berkas tertukar',
            'Lembar RCA final: kronologi, faktor + bukti, "mengapa" bertingkat, akar masalah, rekomendasi, dan tindakan ber-PJ + tenggat',
            match (true) {
                $incident === null => 'Insiden belum dilaporkan',
                $incident->investigation === InvestigationKind::Simple => 'Ditelaah dengan investigasi sederhana (tanpa RCA)',
                $rca === null => 'Lembar RCA belum dibuka',
                default => "{$rca->rca_number} · {$rca->status->label()} · {$actions->count()} tindakan".($rca->root_cause ? ' · akar masalah: '.mb_strimwidth($rca->root_cause, 0, 90, '…') : ''),
            },
            match (true) {
                $rca !== null && $rca->status === RcaStatus::Final && $actions->isNotEmpty() => 'match',
                $incident?->investigation === InvestigationKind::Simple => 'mismatch',
                default => 'pending',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function fmeaCheck(?SimFmeaSheet $sheet, array $expected): array
    {
        $priority = $sheet?->modes->filter(fn (SimFmeaMode $m) => $m->requiresAction()) ?? collect();
        $beforeChange = $sheet?->finalized_at !== null && $sheet->change_effective_on !== null && $sheet->finalized_at->lt($sheet->change_effective_on->startOfDay());

        return $this->row('u04.fmea', 'FMEA '.($expected['process'] ?? 'alur pelabelan'),
            'Lembar FMEA final sebelum tanggal perubahan, mode kegagalan per langkah dengan RPN = S × O × D, prioritas (RPN ≥ 100 atau S ≥ 9) ditandai',
            $sheet === null ? 'Belum disusun dari kasus latihan'
                : "{$sheet->fmea_number} · {$sheet->status->label()} · {$sheet->modes->count()} mode · RPN tertinggi ".($sheet->modes->max('rpn') ?? '–')." · {$priority->count()} prioritas"
                    .($sheet->change_effective_on ? ' · perubahan '.$sheet->change_effective_on->translatedFormat('d M Y') : ''),
            match (true) {
                $sheet !== null && $sheet->status === FmeaStatus::Final && $sheet->modes->isNotEmpty() && $beforeChange => 'match',
                $sheet !== null && $sheet->status === FmeaStatus::Final => 'mismatch',
                default => 'pending',
            });
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function fmeaActionsCheck(?SimFmeaSheet $sheet): array
    {
        $priority = $sheet?->modes->filter(fn (SimFmeaMode $m) => $m->requiresAction()) ?? collect();
        $actions = $priority->isEmpty() ? collect() : SimQualityAction::query()->fromSource(QualityActionSource::FmeaMode, $priority->modelKeys())->get()->groupBy('source_id');
        $missing = $priority->reject(fn (SimFmeaMode $m) => $actions->has($m->id))->count();
        $late = $sheet?->change_effective_on === null ? 0 : $actions->flatten()->filter(fn (SimQualityAction $a) => $a->due_on->gt($sheet->change_effective_on))->count();

        return $this->row('u04.fmea_actions', 'Tindakan mitigasi FMEA sebelum perubahan',
            'Setiap mode prioritas punya tindakan ber-PJ dengan tenggat paling lambat tanggal perubahan berlaku',
            match (true) {
                $sheet === null => 'FMEA belum disusun',
                $priority->isEmpty() => 'Belum ada mode prioritas',
                default => "{$priority->count()} mode prioritas · ".($priority->count() - $missing).' bertindakan'.($late > 0 ? " · {$late} tindakan bertenggat sesudah perubahan" : ''),
            },
            match (true) {
                $priority->isNotEmpty() && $missing === 0 && $late === 0 => 'match',
                $priority->isNotEmpty() && $missing === 0 => 'mismatch',
                default => 'pending',
            });
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function validationCheck(): array
    {
        $rows = SimQualityMeasurement::query()->whereDate('period_start', $this->previous->toDateString())
            ->whereHas('indicator', fn ($q) => $q->where('is_active', true)->where('period_type', 'monthly'))->get(['id', 'status']);
        $drafts = $rows->where('status', MeasurementStatus::Draft)->count();
        $validated = $rows->where('status', MeasurementStatus::Validated)->count();

        return $this->row('u04.measurement_validation', 'Validasi pengukuran bulan lalu',
            'Draf pengukuran '.$this->previous->translatedFormat('F Y').' dari unit diperiksa lalu divalidasi Tim Mutu (rekap RS hanya dari angka tervalidasi)',
            "{$validated} tervalidasi · {$drafts} masih draf",
            match (true) {
                $validated > 0 && $drafts === 0 => 'match',
                default => 'pending',
            });
    }

    /**
     * @param  array<string, mixed>  $trap
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function upperBoundCheck(array $trap, array $expected): array
    {
        $code = (string) ($trap['indicator'] ?? 'INM-06');
        $m = $this->previousMeasurement($code);
        $action = $m ? SimQualityAction::query()->fromSource(QualityActionSource::Measurement, $m->id)->first() : null;

        return $this->row('trap.upper_bound_target', "Jebakan: target ≤ pada {$code}",
            ($expected['numerator'] ?? 3).'/'.($expected['denominator'] ?? 50).' = '.angka((float) ($expected['result'] ?? 6), 2).'% melebihi target ≤ '.($expected['target'] ?? 5).'% → Tidak tercapai, tervalidasi, dan ada tindak lanjut',
            $m === null ? 'Belum ada pengukuran bulan lalu'
                : ($m->result !== null ? angka((float) $m->result, 2).'% · ' : '').$m->outcome?->label().' · '.$m->status->label().($action ? " · {$action->action_number}" : ' · belum ada tindak lanjut'),
            match (true) {
                $m === null || $m->status !== MeasurementStatus::Validated => 'pending',
                $m->outcome !== MeasurementOutcome::NotAchieved => 'mismatch',
                $action !== null => 'match',
                default => 'pending',
            });
    }

    /**
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function zeroDenominatorCheck(array $trap): array
    {
        $code = (string) ($trap['indicator'] ?? 'INM-08');
        $m = $this->previousMeasurement($code);

        return $this->row('trap.zero_denominator', "Jebakan: penyebut nol pada {$code}",
            'Penyebut 0 dengan data lengkap → Tidak Berlaku (bukan 0% atau tidak tercapai), lalu divalidasi',
            $m === null ? 'Belum ada pengukuran bulan lalu'
                : "A {$m->numerator} / B {$m->denominator} · ".($m->data_complete ? 'data lengkap' : 'belum ditandai lengkap').' · '.$m->outcome?->label().' · '.$m->status->label(),
            match (true) {
                $m === null || $m->status !== MeasurementStatus::Validated => 'pending',
                $m->outcome === MeasurementOutcome::NotApplicable => 'match',
                default => 'mismatch',
            });
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function overdueActionCheck(string $number): array
    {
        $action = SimQualityAction::query()->with('events')->where('action_number', $number)->first();

        return $this->row('u04.overdue_action', "Tindak lanjut lewat tenggat {$number}",
            'Bukti pelaksanaan dicatat Kepala Unit, lalu efektivitasnya dinilai Auditor sampai ditutup efektif',
            $action === null ? 'Tidak ada di ruang ini' : $action->status->label().($action->evidence ? ' · bukti: '.mb_strimwidth($action->evidence, 0, 80, '…') : ' · belum ada bukti'),
            match ($action?->status) {
                QualityActionStatus::Closed => 'match',
                default => 'pending',
            });
    }

    private function previousMeasurement(string $code): ?SimQualityMeasurement
    {
        $indicator = SimQualityIndicator::query()->where('code', $code)->first();

        return $indicator === null ? null : SimQualityMeasurement::query()
            ->where('sim_quality_indicator_id', $indicator->id)
            ->whereDate('period_start', $this->previous->toDateString())
            ->latest('id')->first();
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function row(string $key, string $title, string $expected, string $actual, string $status): array
    {
        return ['key' => $key, 'unit' => 'U-04', 'title' => $title, 'expected' => $expected, 'actual' => $actual, 'status' => $status];
    }
}

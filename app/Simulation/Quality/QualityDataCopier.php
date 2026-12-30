<?php

namespace App\Simulation\Quality;

use App\Enums\MeasurementSource;
use App\Enums\MeasurementStatus;
use App\Enums\QualityCategory;
use App\Enums\QualityPeriodType;
use App\Enums\SimRole;
use App\Enums\TargetOperator;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\Simulation\SimQualityUnit;
use App\Models\SimWorkspace;
use Carbon\CarbonImmutable;

/**
 * Menyalin data U-04 dari paket (payload['quality'], RsuQualityData) ke workspace: unit pengelola, master
 * indikator (aktif/nonaktif + sumber data aplikasi), riwayat pengukuran tervalidasi, dan draf bulan lalu.
 * Periode ditulis relatif terhadap saat data dimuat, jadi "bulan lalu" selalu bulan kalender sebelum sesi.
 */
class QualityDataCopier
{
    public function __construct(private QualitySafetyCopier $safety) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $units  kode unit layanan => id
     */
    public function copy(SimWorkspace $workspace, array $payload, array $units): void
    {
        $data = $payload['quality'] ?? null;
        if (! is_array($data) || empty($data['indicators'])) {
            return; // paket tanpa data mutu (mis. Puskesmas)
        }

        $today = CarbonImmutable::now()->startOfDay();
        $employees = SimEmployee::query()->pluck('id', 'employee_number');

        $qualityUnits = [];
        foreach (array_values($data['units'] ?? []) as $position => $row) {
            $qualityUnits[$row['name']] = SimQualityUnit::query()->create([
                'name' => $row['name'],
                'sim_service_unit_id' => isset($row['service_unit']) ? ($units[$row['service_unit']] ?? null) : null,
                'pic_employee_id' => isset($row['pic']) ? ($employees[$row['pic']] ?? null) : null,
                'position' => $position + 1,
            ]);
        }

        $active = array_flip($data['active'] ?? []);
        $auto = $data['auto_sources'] ?? [];
        $indicators = [];
        foreach (array_values($data['indicators']) as $position => $row) {
            $unit = $qualityUnits[$row['unit']] ??= SimQualityUnit::query()->create(['name' => $row['unit'], 'position' => count($qualityUnits) + 1]);

            $indicators[$row['code']] = SimQualityIndicator::query()->create([
                'sim_quality_unit_id' => $unit->id,
                'code' => $row['code'],
                'name' => $row['name'],
                'category' => QualityCategory::from($row['category']),
                'target_operator' => TargetOperator::from($row['target_operator']),
                'target_value' => $row['target_value'],
                'unit_label' => $row['unit_label'],
                'factor' => QualityMasterTemplate::factor($row['formula_text']) ?? 100,
                'period_type' => QualityPeriodType::from($row['period_type']),
                'numerator_definition' => $row['numerator_definition'],
                'denominator_definition' => $row['denominator_definition'],
                'formula_text' => $row['formula_text'],
                'data_source' => $row['data_source'] ?: null,
                'definition' => $row['definition'] ?: null,
                'target_reference' => $row['target_reference'] ?: null,
                'auto_source' => $auto[$row['code']] ?? null,
                'pic_employee_id' => $unit->pic_employee_id,
                'is_active' => isset($active[$row['code']]),
                'position' => $position + 1,
            ]);
        }

        foreach ($data['history'] ?? [] as $row) {
            $indicator = $indicators[$row['code']] ?? null;
            if ($indicator === null) {
                continue;
            }

            $period = QualityPeriod::containing($indicator->period_type, $today)->previous((int) $row['periods_ago']);
            $this->measurement($indicator, $row['unit'] === null ? $indicator->unit : $qualityUnits[$row['unit']], $period, (float) $row['numerator'], (float) $row['denominator'], true, true);
        }

        foreach ($data['drafts'] ?? [] as $row) {
            $indicator = $indicators[$row['code']] ?? null;
            if ($indicator === null) {
                continue;
            }

            $period = QualityPeriod::containing($indicator->period_type, $today)->previous();
            $this->measurement($indicator, $row['unit'] === null ? $indicator->unit : $qualityUnits[$row['unit']], $period, (float) $row['numerator'], (float) $row['denominator'], (bool) $row['data_complete'], false);
        }

        if (is_array($data['safety'] ?? null)) {
            $this->safety->copy($workspace, $data['safety'], $qualityUnits, $employees);
        }
    }

    private function measurement(SimQualityIndicator $indicator, SimQualityUnit $unit, QualityPeriod $period, float $numerator, float $denominator, bool $complete, bool $validated): void
    {
        $achievement = Achievement::compute($numerator, $denominator, $complete, $indicator->target_operator, (float) $indicator->target_value, $indicator->factor);
        $now = CarbonImmutable::now();
        $enteredAt = $period->end->addDays(3)->setTime(9, 0);
        $validatedAt = $period->end->addDays(5)->setTime(10, 0);

        SimQualityMeasurement::query()->create([
            'sim_quality_indicator_id' => $indicator->id,
            'sim_quality_unit_id' => $unit->id,
            'period_start' => $period->start->toDateString(),
            'period_end' => $period->end->toDateString(),
            'numerator' => $numerator,
            'denominator' => $denominator,
            'data_complete' => $complete,
            'source' => MeasurementSource::Manual,
            'target_operator' => $indicator->target_operator,
            'target_value' => $indicator->target_value,
            'factor' => $indicator->factor,
            'result' => $achievement->result,
            'outcome' => $achievement->outcome,
            'status' => $validated ? MeasurementStatus::Validated : MeasurementStatus::Draft,
            'note' => $validated ? 'Riwayat sebelum ruang simulasi dibuka (paket data).' : null,
            'is_history' => $validated,
            'entered_sim_role' => SimRole::UnitHead->value,
            'entered_at' => $enteredAt->lt($now) ? $enteredAt : $now->subMinutes(30),
            'validator_sim_role' => $validated ? SimRole::QualityTeam->value : null,
            'validated_at' => $validated ? ($validatedAt->lt($now) ? $validatedAt : $now->subMinutes(10)) : null,
        ]);
    }
}

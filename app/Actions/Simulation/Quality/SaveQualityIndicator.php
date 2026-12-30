<?php

namespace App\Actions\Simulation\Quality;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityIndicator;
use App\Simulation\Quality\QualityMasterTemplate;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Tim Mutu menambah atau mengubah satu indikator di kamus: 14 kolom master (aturan sama dengan impor),
 * penanggung jawab, dan status aktif ("Definisikan indikator, pembilang, penyebut, kriteria, satuan, sumber,
 * target, penanggung jawab, dan frekuensi", dokumen lama). Kode tidak bisa diubah; periode dan rumus tidak
 * bisa diubah bila sudah ada pengukuran. Perubahan target tidak mengubah pengukuran yang sudah divalidasi
 * (targetnya dibekukan).
 */
class SaveQualityIndicator
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data  kolom master (kunci QualityMasterTemplate::HEADERS) + sim_quality_unit_id, pic_employee_id, is_active
     */
    public function handle(array $data, ?SimQualityIndicator $indicator = null): SimQualityIndicator
    {
        $this->sim->authorize(SimAbility::ManageQualityIndicators);
        QualityRules::facility();
        if ($indicator !== null) {
            $this->sim->assertInWorkspace($indicator);
            $data['code'] = $indicator->code;
        }

        $unit = QualityRules::unit($data['sim_quality_unit_id'] ?? null);
        $data['unit'] = $unit->name;
        $parsed = QualityMasterTemplate::parse(array_map(fn (mixed $value) => is_scalar($value) ? (string) $value : '', $data));

        if ($parsed['row'] === null) {
            throw new BusinessRuleException(implode(' ', array_map(fn (array $error) => $error['message'], $parsed['errors'])));
        }

        $row = $parsed['row'];
        $pic = QualityRules::employee($data['pic_employee_id'] ?? null, 'penanggung jawab indikator');

        return DB::transaction(function () use ($row, $unit, $pic, $data, $indicator): SimQualityIndicator {
            if ($indicator === null && SimQualityIndicator::query()->where('code', $row['code'])->exists()) {
                throw new BusinessRuleException("Kode indikator {$row['code']} sudah dipakai.");
            }

            if ($indicator !== null && $indicator->measurements()->exists()
                && ($indicator->period_type !== $row['period_type'] || $indicator->factor !== $row['factor'])) {
                throw new BusinessRuleException("Indikator {$indicator->code} sudah punya pengukuran; periode dan rumus tidak bisa diubah.");
            }

            $created = $indicator === null;
            $indicator ??= new SimQualityIndicator([
                'code' => $row['code'],
                'position' => (int) SimQualityIndicator::query()->max('position') + 1,
            ]);
            $before = $created ? null : $indicator->targetText();

            $indicator->fill([
                'sim_quality_unit_id' => $unit->id,
                'name' => $row['name'],
                'category' => $row['category'],
                'target_operator' => $row['target_operator'],
                'target_value' => $row['target_value'],
                'unit_label' => $row['unit_label'],
                'factor' => $row['factor'],
                'period_type' => $row['period_type'],
                'numerator_definition' => $row['numerator_definition'],
                'denominator_definition' => $row['denominator_definition'],
                'formula_text' => $row['formula_text'],
                'data_source' => $row['data_source'],
                'definition' => $row['definition'],
                'target_reference' => $row['target_reference'],
                'pic_employee_id' => $pic?->id,
                'is_active' => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOL),
            ])->save();

            $this->sim->activity->log($created ? 'quality_indicator_created' : 'quality_indicator_updated', ($created ? 'Menambah' : 'Mengubah')." indikator mutu {$indicator->code} {$indicator->name}".($before !== null && $before !== $indicator->targetText() ? " (target {$before} → {$indicator->targetText()})" : ''), $indicator, [
                'target' => $indicator->targetText(),
                'is_active' => $indicator->is_active,
            ]);

            return $indicator;
        });
    }
}

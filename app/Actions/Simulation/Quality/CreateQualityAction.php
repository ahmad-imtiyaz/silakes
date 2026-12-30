<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\QualityActionKind;
use App\Enums\QualityActionSource;
use App\Enums\QualityActionStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimQualityActionEvent;
use App\Simulation\Quality\QualityActionSources;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Membuat tindak lanjut perbaikan (TLP-): korektif/pencegahan, penanggung jawab (pegawai fiktif) + unit,
 * tenggat wajib ("menetapkan penanggung jawab dan tenggat"). Sumber: indikator tidak tercapai, insiden,
 * RCA, temuan audit, risiko, mode FMEA, atau manual.
 */
class CreateQualityAction
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(QualityActionSource $type, ?int $sourceId, array $data): SimQualityAction
    {
        if (! QualityActionSources::canCreate($type)) {
            $this->sim->authorize(SimAbility::ManageQualityActions);
        }
        QualityRules::facility();

        $source = QualityActionSources::resolveForCreate($type, $sourceId);
        $kind = QualityRules::option(QualityActionKind::class, $data['kind'] ?? null, 'jenis tindakan (korektif/pencegahan)');
        $title = QualityRules::required($data['title'] ?? null, 'uraian tindakan', 5, 200);
        $unitId = HrRules::isBlank($data['unit_id'] ?? null) ? QualityActionSources::defaultUnitId($source) : $data['unit_id'];
        $unit = QualityRules::qualityUnit($unitId, 'unit pelaksana');
        $pic = QualityRules::employee($data['pic_id'] ?? null, 'penanggung jawab') ?? throw new BusinessRuleException('Pilih penanggung jawab tindakan.');
        $due = HrRules::date($data['due_on'] ?? null, 'tenggat');

        if ($due->lt(CarbonImmutable::today())) {
            throw new BusinessRuleException('Tenggat tidak boleh sebelum hari ini.');
        }

        return DB::transaction(function () use ($type, $source, $kind, $title, $data, $unit, $pic, $due): SimQualityAction {
            $action = SimQualityAction::query()->create([
                'action_number' => $this->sim->numbers->qualityNumber($this->sim->workspace(), 'TLP'),
                'source_type' => $type,
                'source_id' => $source?->getKey(),
                'source_label' => QualityActionSources::label($type, $source),
                'kind' => $kind,
                'title' => $title,
                'description' => HrRules::text($data['description'] ?? null, 2000),
                'sim_quality_unit_id' => $unit->id,
                'pic_employee_id' => $pic->id,
                'due_on' => $due->toDateString(),
                'original_due_on' => $due->toDateString(),
                'status' => QualityActionStatus::Open,
                'created_by' => auth()->id(),
                'creator_sim_role' => $this->sim->current->role()?->value,
            ]);

            SimQualityActionEvent::query()->create([
                'sim_quality_action_id' => $action->id,
                'event' => 'created',
                'note' => $title,
                'new_due_on' => $due->toDateString(),
                'user_id' => auth()->id(),
                'sim_role' => $this->sim->current->role()?->value,
                'occurred_at' => now(),
            ]);

            $this->sim->activity->log('quality_action_created', "Membuat tindak lanjut {$action->action_number} ({$type->label()}), PJ {$pic->name}, tenggat {$due->translatedFormat('d M Y')}", $action);

            return $action;
        });
    }
}

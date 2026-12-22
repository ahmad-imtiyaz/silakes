<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Grading\RubricCopier;
use App\Models\AssessmentScore;
use App\Models\Rubric;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

/**
 * Langkah 5 wizard: rubrik milik skenario (selalu salinan sendiri). Bisa sekaligus disimpan sebagai templat.
 */
class SaveScenarioRubric
{
    use GuardsScenarioEdits;

    public const MAX_CRITERIA = 8;

    /**
     * @param  array<int, array{name?: string|null, weight?: int|string|null, levels?: array<int|string, string|null>}>  $criteria
     */
    public function handle(Scenario $scenario, array $criteria, User $by, ?string $templateName = null): Rubric
    {
        $this->ensureEditable($scenario, $by);

        $criteria = array_values($criteria);
        $levelRules = [];
        foreach (range(1, RubricCopier::SCALE) as $score) {
            $levelRules["criteria.*.levels.{$score}"] = ['required', 'string', 'max:300'];
        }

        /** @var array{criteria: list<array{name: string, weight: int|string, levels: array<int|string, string>}>, templateName: string|null} $data */
        $data = Validator::make(['criteria' => $criteria, 'templateName' => $templateName], [
            'criteria' => ['required', 'array', 'min:1', 'max:'.self::MAX_CRITERIA],
            'criteria.*.name' => ['required', 'string', 'max:120'],
            'criteria.*.weight' => ['required', 'integer', 'min:1', 'max:100'],
            ...$levelRules,
            'templateName' => ['nullable', 'string', 'max:120'],
        ], [
            'criteria.required' => 'Tambahkan minimal satu kriteria.',
            'criteria.min' => 'Tambahkan minimal satu kriteria.',
            'criteria.max' => 'Kriteria maksimal '.self::MAX_CRITERIA.'.',
            'criteria.*.levels.*.required' => 'Deskriptor skor ini wajib diisi.',
        ], [
            'criteria.*.name' => 'nama kriteria',
            'criteria.*.weight' => 'bobot',
            'templateName' => 'nama templat',
        ])->after(function (ValidatorInstance $validator) use ($criteria) {
            $total = array_sum(array_map(fn (array $criterion) => is_numeric($criterion['weight'] ?? null) ? (int) $criterion['weight'] : 0, $criteria));

            if ($total !== 100) {
                $validator->errors()->add('criteria', "Total bobot harus 100%. Sekarang {$total}%.");
            }
        })->validate();

        return DB::transaction(function () use ($scenario, $data, $by): Rubric {
            $rubric = $this->editableRubric($scenario, $by);
            RubricCopier::fill($rubric, $data['criteria']);

            $this->ensureStillPublishable($scenario, 'rubrik');
            $this->logScenario($scenario, $by, 'scenario_updated', "Rubrik skenario \"{$scenario->title}\" diubah", ['section' => 'rubrik']);

            if (filled($data['templateName'])) {
                $template = Rubric::query()->create(['owner_id' => $by->id, 'name' => trim($data['templateName']), 'is_template' => true]);
                RubricCopier::fill($template, $data['criteria']);

                activity('app')->event('rubric_template_created')->causedBy($by)->performedOn($template)->log("Templat rubrik \"{$template->name}\" dibuat");
            }

            return $rubric;
        });
    }

    /**
     * Rubrik skenario diedit langsung hanya bila tidak dipakai bersama dan belum dipakai menilai.
     */
    private function editableRubric(Scenario $scenario, User $by): Rubric
    {
        $rubric = $scenario->rubric;

        $shared = $rubric !== null && (
            $rubric->is_template
            || Scenario::withTrashed()->where('rubric_id', $rubric->id)->whereKeyNot($scenario->id)->exists()
            || AssessmentScore::query()->whereIn('rubric_criterion_id', $rubric->criteria()->select('id'))->exists()
        );

        if ($rubric === null || $shared) {
            $rubric = Rubric::query()->create(['owner_id' => $by->id, 'name' => 'Rubrik: '.$scenario->title, 'is_template' => false]);
            $scenario->update(['rubric_id' => $rubric->id]);
        }

        return $rubric;
    }
}

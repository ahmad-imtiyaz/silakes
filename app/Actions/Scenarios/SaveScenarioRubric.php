<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Grading\RubricCopier;
use App\Grading\RubricValidator;
use App\Models\AssessmentScore;
use App\Models\Rubric;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Langkah 5 wizard: rubrik milik skenario (selalu salinan sendiri). Bisa sekaligus disimpan sebagai templat.
 */
class SaveScenarioRubric
{
    use GuardsScenarioEdits;

    public const MAX_CRITERIA = RubricValidator::MAX_CRITERIA;

    /**
     * @param  array<int, array{name?: string|null, weight?: int|string|null, levels?: array<int|string, string|null>}>  $criteria
     */
    public function handle(Scenario $scenario, array $criteria, User $by, ?string $templateName = null): Rubric
    {
        $this->ensureEditable($scenario, $by);

        /** @var array{criteria: list<array{name: string, weight: int|string, levels: array<int|string, string>}>, templateName?: string|null} $data */
        $data = RubricValidator::validate(
            $criteria,
            ['templateName' => $templateName],
            ['templateName' => ['nullable', 'string', 'max:120']],
            ['templateName' => 'nama templat'],
        );

        return DB::transaction(function () use ($scenario, $data, $by): Rubric {
            $rubric = $this->editableRubric($scenario, $by);
            RubricCopier::fill($rubric, $data['criteria']);

            $this->ensureStillPublishable($scenario, 'rubrik');
            $this->logScenario($scenario, $by, 'scenario_updated', "Rubrik skenario \"{$scenario->title}\" diubah", ['section' => 'rubrik']);

            if (filled($data['templateName'] ?? null)) {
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

<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Enums\ScenarioStatus;
use App\Grading\RubricCopier;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyalin skenario menjadi draf baru milik dosen yang menyalin (untuk semester baru atau versi revisi).
 */
class DuplicateScenario
{
    use GuardsScenarioEdits;

    public function handle(Scenario $source, User $by): Scenario
    {
        Gate::forUser($by)->authorize('duplicate', $source);

        $source->load(['units', 'cpmks', 'steps', 'roleTemplates', 'attachments', 'rubric.criteria.levels']);

        return DB::transaction(function () use ($source, $by): Scenario {
            $title = Str::limit('Salinan – '.$source->title, 160, '');

            $copy = $source->replicate(['status', 'owner_id', 'rubric_id', 'title']);
            $copy->fill(['title' => $title, 'owner_id' => $by->id, 'status' => ScenarioStatus::Draft]);
            $copy->rubric_id = $source->rubric ? RubricCopier::copy($source->rubric, $by, 'Rubrik: '.$title)->id : null;
            $copy->save();

            $copy->units()->sync($source->units->modelKeys());
            $copy->cpmks()->sync($source->cpmks->modelKeys());

            foreach ($source->steps as $step) {
                $copy->steps()->create($step->only(['position', 'instruction', 'required_sim_role', 'auto_check_key']));
            }

            foreach ($source->roleTemplates as $template) {
                $copy->roleTemplates()->create($template->only(['sim_role', 'notes']));
            }

            $disk = Storage::disk('local');
            foreach ($source->attachments as $attachment) {
                if (! $disk->exists($attachment->file_path)) {
                    continue;
                }

                $path = "scenario-attachments/{$copy->id}/".Str::random(40).'.'.pathinfo($attachment->file_path, PATHINFO_EXTENSION);
                $disk->copy($attachment->file_path, $path);
                $copy->attachments()->create(['file_path' => $path, 'original_name' => $attachment->original_name]);
            }

            $this->logScenario($copy, $by, 'scenario_duplicated', "Skenario disalin dari \"{$source->title}\"", ['source_id' => $source->id]);

            return $copy;
        });
    }
}

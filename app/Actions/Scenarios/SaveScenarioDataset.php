<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Models\Scenario;
use App\Models\SimDataset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Langkah 3 wizard: paket data kasus fiktif. Jenis fasilitas skenario mengikuti paket data.
 */
class SaveScenarioDataset
{
    use GuardsScenarioEdits;

    public function handle(Scenario $scenario, mixed $datasetId, User $by): void
    {
        $this->ensureEditable($scenario, $by);

        Validator::make(['datasetId' => $datasetId], [
            'datasetId' => ['required', 'integer', Rule::exists('sim_datasets', 'id')->whereNull('deleted_at')],
        ], ['datasetId.required' => 'Pilih satu paket data simulasi.'], ['datasetId' => 'paket data'])->validate();

        $dataset = SimDataset::query()->findOrFail((int) $datasetId);

        DB::transaction(function () use ($scenario, $dataset, $by) {
            $scenario->update(['sim_dataset_id' => $dataset->id, 'facility_type' => $dataset->facility_type]);

            $this->logScenario($scenario, $by, 'scenario_updated', "Paket data skenario \"{$scenario->title}\" diganti: {$dataset->name}", ['section' => 'data']);
        });
    }
}

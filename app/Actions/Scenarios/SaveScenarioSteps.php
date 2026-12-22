<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Enums\SimRole;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Langkah 4 wizard: langkah tugas (menjadi checklist mahasiswa) dan peran simulasi yang dibutuhkan.
 * Peran yang dipakai di langkah otomatis ikut masuk daftar peran.
 */
class SaveScenarioSteps
{
    use GuardsScenarioEdits;

    public const MAX_STEPS = 30;

    /**
     * @param  array<int, array{id?: int|string|null, instruction?: string|null, role?: string|null}>  $steps
     * @param  array<int, string>  $roles
     * @return list<string> peran yang ditambahkan otomatis dari langkah
     */
    public function handle(Scenario $scenario, array $steps, array $roles, User $by): array
    {
        $this->ensureEditable($scenario, $by);

        $steps = array_values($steps);

        Validator::make(['steps' => $steps, 'roles' => array_values($roles)], [
            'steps' => ['array', 'max:'.self::MAX_STEPS],
            'steps.*.instruction' => ['required', 'string', 'max:500'],
            'steps.*.role' => ['nullable', Rule::enum(SimRole::class)],
            'roles' => ['array'],
            'roles.*' => [Rule::enum(SimRole::class)],
        ], [
            'steps.max' => 'Langkah tugas maksimal '.self::MAX_STEPS.'.',
            'steps.*.instruction.required' => 'Tuliskan instruksi langkah ini, atau hapus langkahnya.',
        ], ['steps.*.instruction' => 'instruksi', 'steps.*.role' => 'peran']
        )->validate();

        $stepRoles = array_values(array_unique(array_filter(array_map(fn (array $step) => $step['role'] ?? null, $steps))));
        $allRoles = array_values(array_unique([...$roles, ...$stepRoles]));
        $added = array_values(array_diff($stepRoles, $roles));

        DB::transaction(function () use ($scenario, $steps, $allRoles, $by) {
            $existing = $scenario->steps()->pluck('id')->all();
            $keep = [];

            foreach ($steps as $index => $step) {
                $attributes = [
                    'position' => $index + 1,
                    'instruction' => trim((string) ($step['instruction'] ?? '')),
                    'required_sim_role' => filled($step['role'] ?? null) ? $step['role'] : null,
                ];
                $id = is_numeric($step['id'] ?? null) ? (int) $step['id'] : null;

                if ($id !== null && in_array($id, $existing, true)) {
                    $scenario->steps()->whereKey($id)->update($attributes);
                    $keep[] = $id;
                } else {
                    $keep[] = $scenario->steps()->create($attributes)->id;
                }
            }

            $scenario->steps()->whereNotIn('id', $keep)->delete();

            $scenario->roleTemplates()->whereNotIn('sim_role', $allRoles)->delete();
            foreach ($allRoles as $role) {
                $scenario->roleTemplates()->firstOrCreate(['sim_role' => $role]);
            }

            $this->ensureStillPublishable($scenario, 'langkah');
            $this->logScenario($scenario, $by, 'scenario_updated', "Langkah tugas skenario \"{$scenario->title}\" diubah",
                ['section' => 'langkah', 'steps' => count($steps), 'roles' => $allRoles]);
        });

        return $added;
    }
}

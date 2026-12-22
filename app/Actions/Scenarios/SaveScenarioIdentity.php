<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Enums\ScenarioMode;
use App\Enums\ScenarioStatus;
use App\Enums\ScenarioType;
use App\Exceptions\BusinessRuleException;
use App\Models\Course;
use App\Models\Scenario;
use App\Models\User;
use App\Scenarios\ScenarioOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Langkah 1 wizard: identitas skenario. Membuat draf baru bila $scenario null.
 */
class SaveScenarioIdentity
{
    use GuardsScenarioEdits;

    /**
     * @param  array<string, mixed>  $input  title, courseId, unitIds, cpmkIds, mode, type, duration, objective
     */
    public function handle(array $input, ?Scenario $scenario, User $by): Scenario
    {
        $scenario === null
            ? Gate::forUser($by)->authorize('create', Scenario::class)
            : $this->ensureEditable($scenario, $by);

        $courseId = is_numeric($input['courseId'] ?? null) ? (int) $input['courseId'] : 0;

        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:160'],
            'courseId' => ['required', 'integer', Rule::exists('courses', 'id')->whereNull('deleted_at')],
            'unitIds' => ['array'],
            'unitIds.*' => ['integer', 'distinct', Rule::exists('units', 'id')->whereNull('deleted_at')->whereIn('code', ScenarioOptions::UNIT_CODES)],
            'cpmkIds' => ['array'],
            'cpmkIds.*' => ['integer', 'distinct', Rule::exists('cpmks', 'id')->where('course_id', $courseId)],
            'mode' => ['required', Rule::enum(ScenarioMode::class)],
            'type' => ['required', Rule::enum(ScenarioType::class)],
            'duration' => ['required', 'integer', 'min:30', 'max:480'],
            'objective' => ['nullable', 'string', 'max:2000'],
        ], [
            'cpmkIds.*.exists' => 'CPMK yang dipilih bukan milik mata kuliah ini.',
            'unitIds.*.exists' => 'Unit ini belum memiliki modul simulasi.',
            'duration.min' => 'Durasi minimal 30 menit.',
            'duration.max' => 'Durasi maksimal 480 menit (8 jam).',
        ], [
            'title' => 'judul skenario',
            'courseId' => 'mata kuliah',
            'unitIds' => 'unit praktik',
            'cpmkIds' => 'CPMK',
            'mode' => 'mode',
            'type' => 'jenis',
            'duration' => 'durasi',
            'objective' => 'tujuan praktik',
        ])->validate();

        if ($scenario !== null && $scenario->course_id !== $courseId && $scenario->sessions()->exists()) {
            $course = Course::query()->find($scenario->course_id);

            throw new BusinessRuleException("Skenario ini sudah dijadwalkan untuk kelas {$course?->code}. Batalkan jadwalnya dulu sebelum mengganti mata kuliah.");
        }

        return DB::transaction(function () use ($data, $scenario, $by): Scenario {
            $isNew = $scenario === null;
            $scenario ??= new Scenario(['owner_id' => $by->id, 'status' => ScenarioStatus::Draft]);

            $scenario->fill([
                'title' => trim($data['title']),
                'course_id' => (int) $data['courseId'],
                'mode' => $data['mode'],
                'type' => $data['type'],
                'duration_minutes' => (int) $data['duration'],
                'objective' => filled($data['objective'] ?? null) ? trim($data['objective']) : null,
            ])->save();

            $scenario->units()->sync(array_map('intval', $data['unitIds'] ?? []));
            $scenario->cpmks()->sync(array_map('intval', $data['cpmkIds'] ?? []));

            $this->ensureStillPublishable($scenario, 'identitas');

            $this->logScenario($scenario, $by, $isNew ? 'scenario_created' : 'scenario_updated',
                $isNew ? "Skenario \"{$scenario->title}\" dibuat" : "Identitas skenario \"{$scenario->title}\" diubah",
                ['section' => 'identitas']);

            return $scenario;
        });
    }
}

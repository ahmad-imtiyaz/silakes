<?php

namespace App\Actions\Lab\Quality;

use App\Enums\LabActionSource;
use App\Enums\LabActionStatus;
use App\Exceptions\BusinessRuleException;
use App\Lab\Quality\LabActionSources;
use App\Lab\Quality\LabQualityNumbers;
use App\Models\AcademicTerm;
use App\Models\LabActionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Membuat RTL (dari indikator, survei, pemeliharaan, atau manual) atau mengubah RTL yang belum selesai
 * (termasuk menetapkan PIC dan target waktu untuk RTL otomatis dari audit). Kolom mengikuti Lampiran 4.
 */
class SaveLabActionPlan
{
    /**
     * @param  array<string, mixed>  $input  finding, risk, corrective_action, pic_id, due_on, academic_term_id
     */
    public function handle(?LabActionPlan $plan, array $input, User $by, LabActionSource $source = LabActionSource::Manual, ?int $sourceId = null): LabActionPlan
    {
        Gate::forUser($by)->authorize('manage-lab-quality');
        if ($plan?->status === LabActionStatus::Done) {
            throw new BusinessRuleException('RTL sudah selesai dan tidak bisa diubah.');
        }
        if ($plan === null && ! LabActionSources::exists($source, $sourceId)) {
            throw new BusinessRuleException('Asal RTL tidak ditemukan.');
        }

        $dueChanged = $plan === null || ($input['due_on'] ?? null) !== $plan->due_on?->toDateString();
        $data = Validator::make($input, [
            'finding' => ['required', 'string', 'min:5', 'max:1000'],
            'risk' => ['nullable', 'string', 'max:1000'],
            'corrective_action' => ['required', 'string', 'min:5', 'max:1000'],
            'pic_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'due_on' => ['required', 'date_format:Y-m-d', ...($dueChanged ? ['after_or_equal:today'] : [])],
            'academic_term_id' => ['nullable', 'integer', Rule::exists('academic_terms', 'id')],
        ], ['due_on.after_or_equal' => 'Target waktu tidak boleh sebelum hari ini.', 'pic_id.required' => 'Tetapkan PIC tindak lanjut.'], [
            'finding' => 'temuan/kesenjangan', 'risk' => 'risiko/dampak', 'corrective_action' => 'tindakan korektif', 'pic_id' => 'PIC', 'due_on' => 'target waktu',
        ])->validate();

        return DB::transaction(function () use ($plan, $data, $by, $source, $sourceId) {
            $fields = [
                'finding' => trim((string) $data['finding']),
                'risk' => filled($data['risk'] ?? null) ? trim((string) $data['risk']) : null,
                'corrective_action' => trim((string) $data['corrective_action']),
                'pic_id' => (int) $data['pic_id'],
                'due_on' => $data['due_on'],
            ];
            if ($plan !== null) {
                $plan->update($fields);
                activity('app')->event('lab_action_updated')->causedBy($by)->performedOn($plan)->log("RTL {$plan->number} diubah");

                return $plan;
            }

            $plan = LabActionPlan::query()->create([
                ...$fields,
                'number' => LabQualityNumbers::next(LabActionPlan::class, 'RTL-'),
                'academic_term_id' => filled($data['academic_term_id'] ?? null) ? (int) $data['academic_term_id'] : AcademicTerm::query()->active()->value('id'),
                'source_type' => $source,
                'source_id' => $source === LabActionSource::Manual ? null : $sourceId,
                'source_label' => LabActionSources::label($source, $sourceId),
                'status' => LabActionStatus::Open,
                'created_by' => $by->id,
            ]);
            activity('app')->event('lab_action_created')->causedBy($by)->performedOn($plan)->log("RTL {$plan->number} dibuat ({$source->label()})");

            return $plan;
        });
    }
}

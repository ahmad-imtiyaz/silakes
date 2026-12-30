<?php

namespace App\Actions\Lab\Quality;

use App\Enums\LabAuditStatus;
use App\Exceptions\BusinessRuleException;
use App\Lab\Quality\LabQualityDefaults;
use App\Lab\Quality\LabQualityNumbers;
use App\Models\LabAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Membuat audit kelayakan (nomor `AKL-`, daftar periksa Lampiran 1 aspek A–G = 33 butir) atau mengubah kepala audit selama draf.
 */
class SaveLabAudit
{
    /**
     * @param  array<string, mixed>  $input  academic_term_id, audited_on, auditor_name, scope
     */
    public function handle(?LabAudit $audit, array $input, User $by): LabAudit
    {
        Gate::forUser($by)->authorize('manage-lab-quality');
        if ($audit?->isFinal()) {
            throw new BusinessRuleException('Audit sudah final dan tidak bisa diubah.');
        }

        $data = Validator::make($input, [
            'academic_term_id' => ['required', 'integer', Rule::exists('academic_terms', 'id')],
            'audited_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'auditor_name' => ['required', 'string', 'min:3', 'max:150'],
            'scope' => ['nullable', 'string', 'max:255'],
        ], ['audited_on.before_or_equal' => 'Tanggal audit tidak boleh di masa depan.'], [
            'academic_term_id' => 'semester', 'audited_on' => 'tanggal audit', 'auditor_name' => 'auditor', 'scope' => 'ruang lingkup',
        ])->validate();

        return DB::transaction(function () use ($audit, $data, $by) {
            $fields = [
                'academic_term_id' => (int) $data['academic_term_id'],
                'audited_on' => $data['audited_on'],
                'auditor_name' => trim((string) $data['auditor_name']),
                'scope' => filled($data['scope'] ?? null) ? trim((string) $data['scope']) : null,
            ];
            if ($audit !== null) {
                $audit->update($fields);

                return $audit;
            }

            $audit = LabAudit::query()->create([...$fields, 'number' => LabQualityNumbers::next(LabAudit::class, 'AKL-'), 'status' => LabAuditStatus::Draft, 'created_by' => $by->id]);
            foreach (LabQualityDefaults::AUDIT_ASPECTS as $aspect => [, $items]) {
                foreach ($items as $i => $text) {
                    $audit->items()->create(['aspect' => $aspect, 'position' => $i + 1, 'item_text' => $text]);
                }
            }
            activity('app')->event('lab_audit_created')->causedBy($by)->performedOn($audit)->log("Audit kelayakan {$audit->number} dibuat");

            return $audit;
        });
    }
}

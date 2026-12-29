<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\CredentialStatus;
use App\Enums\PrivilegeRecommendation;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCredential;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kepala Unit (asesor, tafsiran bawaan 3) memberi rekomendasi per butir kewenangan: mandiri, dengan supervisi,
 * atau tidak diberikan (+ catatan). Paling sedikit satu butir mandiri atau dengan supervisi. Kepala Unit juga
 * bisa mengembalikan berkas ke Bagian SDM dengan alasan.
 */
class RecommendCredential
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<int|string, array{recommendation?: string, note?: string}|string>  $items  id butir kewenangan => rekomendasi
     */
    public function recommend(SimCredential $credential, array $items, ?string $note = null): SimCredential
    {
        $this->sim->authorize(SimAbility::RecommendCredentials);
        $this->sim->assertInWorkspace($credential);

        return DB::transaction(function () use ($credential, $items, $note): SimCredential {
            $credential = SimCredential::query()->with(['employee', 'privileges'])->lockForUpdate()->findOrFail($credential->id);
            $this->assertSubmitted($credential);

            $granted = 0;
            $values = [];

            foreach ($credential->privileges as $privilege) {
                $item = $items[$privilege->id] ?? null;
                $value = PrivilegeRecommendation::tryFrom((string) (is_array($item) ? ($item['recommendation'] ?? '') : $item));

                if ($value === null) {
                    throw new BusinessRuleException("Pilih rekomendasi untuk kewenangan \"{$privilege->privilege}\".");
                }

                $granted += $value === PrivilegeRecommendation::NotGranted ? 0 : 1;
                $values[$privilege->id] = ['recommendation' => $value, 'note' => HrRules::text(is_array($item) ? ($item['note'] ?? null) : null, 500)];
            }

            if ($granted === 0) {
                throw new BusinessRuleException('Paling sedikit satu kewenangan direkomendasikan mandiri atau dengan supervisi. Bila tidak ada, kembalikan berkas dengan alasan.');
            }

            foreach ($credential->privileges as $privilege) {
                $privilege->update($values[$privilege->id]);
            }

            $credential->update([
                'status' => CredentialStatus::Recommended,
                'recommended_by' => auth()->id(),
                'recommender_sim_role' => $this->sim->current->role()?->value,
                'recommended_at' => now(),
                'recommendation_note' => HrRules::text($note),
            ]);

            $this->sim->activity->log('credential_recommended', "Merekomendasikan kewenangan {$credential->credential_number} {$credential->employee->employee_number} {$credential->employee->name}", $credential, [
                'granted' => $granted,
                'privileges' => count($values),
            ], HrRules::text($note));

            return $credential;
        });
    }

    public function returnToHr(SimCredential $credential, ?string $reason): SimCredential
    {
        $this->sim->authorize(SimAbility::RecommendCredentials);
        $this->sim->assertInWorkspace($credential);
        $reason = HrRules::reason($reason, 'pengembalian');

        return DB::transaction(function () use ($credential, $reason): SimCredential {
            $credential = SimCredential::query()->with('employee')->lockForUpdate()->findOrFail($credential->id);
            $this->assertSubmitted($credential);

            $credential->update(['status' => CredentialStatus::Returned, 'recommendation_note' => $reason]);
            $this->sim->activity->log('credential_returned', "Mengembalikan berkas kredensial {$credential->credential_number} {$credential->employee->employee_number} {$credential->employee->name}", $credential, [], $reason);

            return $credential;
        });
    }

    private function assertSubmitted(SimCredential $credential): void
    {
        if ($credential->status !== CredentialStatus::Submitted) {
            throw new BusinessRuleException("Berkas {$credential->credential_number} tidak sedang menunggu rekomendasi ({$credential->status->label()}).");
        }
    }
}

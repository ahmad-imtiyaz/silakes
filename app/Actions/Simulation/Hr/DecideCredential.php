<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\CredentialStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCredential;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pimpinan menetapkan SPK dari berkas yang sudah direkomendasikan (rancangan 19 D): SPK- berlaku dari tanggal
 * penetapan sampai 3 tahun kemudian dikurangi satu hari (angka latihan paket). Pada rekredensial, SPK lama
 * berstatus "digantikan" mulai tanggal penetapan. Penolakan wajib beralasan.
 */
class DecideCredential
{
    public function __construct(private SimContext $sim) {}

    public function establish(SimCredential $credential, ?string $note = null): SimCredential
    {
        $this->sim->authorize(SimAbility::ApproveHrDecisions);
        $this->sim->assertInWorkspace($credential);
        $workspace = $this->sim->workspace();
        $years = HrDevelopmentSettings::for($workspace)->credentialValidYears;

        return DB::transaction(function () use ($credential, $note, $workspace, $years): SimCredential {
            $credential = SimCredential::query()->with('employee')->lockForUpdate()->findOrFail($credential->id);
            $this->assertRecommended($credential);

            $today = now()->startOfDay();
            $previous = SimCredential::query()
                ->where('sim_employee_id', $credential->sim_employee_id)
                ->where('status', CredentialStatus::Established->value)
                ->lockForUpdate()
                ->get();

            foreach ($previous as $old) {
                $old->update(['status' => CredentialStatus::Superseded, 'superseded_on' => $today->toDateString()]);
            }

            $credential->update([
                'status' => CredentialStatus::Established,
                'spk_number' => $this->sim->numbers->hrNumber($workspace, 'SPK'),
                'valid_from' => $today->toDateString(),
                'valid_until' => $today->copy()->addYearsNoOverflow($years)->subDay()->toDateString(),
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => HrRules::text($note),
            ]);

            $this->sim->activity->log('credential_established', "Menetapkan SPK {$credential->spk_number} ({$credential->credential_number}) {$credential->employee->employee_number} {$credential->employee->name}", $credential, [
                'valid_until' => $credential->valid_until->toDateString(),
                'superseded' => $previous->pluck('spk_number')->all(),
            ], HrRules::text($note));

            return $credential;
        });
    }

    public function reject(SimCredential $credential, ?string $reason): SimCredential
    {
        $this->sim->authorize(SimAbility::ApproveHrDecisions);
        $this->sim->assertInWorkspace($credential);
        $reason = HrRules::reason($reason, 'penolakan');

        return DB::transaction(function () use ($credential, $reason): SimCredential {
            $credential = SimCredential::query()->with('employee')->lockForUpdate()->findOrFail($credential->id);
            $this->assertRecommended($credential);

            $credential->update([
                'status' => CredentialStatus::Rejected,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $reason,
            ]);

            $this->sim->activity->log('credential_rejected', "Menolak berkas kredensial {$credential->credential_number} {$credential->employee->employee_number} {$credential->employee->name}", $credential, [], $reason);

            return $credential;
        });
    }

    private function assertRecommended(SimCredential $credential): void
    {
        if ($credential->status !== CredentialStatus::Recommended) {
            throw new BusinessRuleException("Berkas {$credential->credential_number} tidak sedang menunggu penetapan ({$credential->status->label()}).");
        }
    }
}

<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\CredentialStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCredential;
use App\Simulation\Hr\Credentials;
use App\Simulation\Hr\HrSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM mengajukan berkas kredensial ke Kepala Unit. Pemeriksaan KR-1 (dokumen wajib terverifikasi &
 * berlaku) dan KR-2 (orientasi selesai) dijalankan dan dibekukan di berkas; bila ada yang gagal, berkas tidak
 * bisa diajukan. Berkas yang dikembalikan Kepala Unit diajukan ulang dengan pemeriksaan baru.
 */
class SubmitCredential
{
    public function __construct(private SimContext $sim, private Credentials $credentials) {}

    public function handle(SimCredential $credential): SimCredential
    {
        $this->sim->authorize(SimAbility::ManageCredentials);
        $this->sim->assertInWorkspace($credential);
        $hr = HrSettings::for($this->sim->workspace());

        return DB::transaction(function () use ($credential, $hr): SimCredential {
            $credential = SimCredential::query()->with(['employee.documents', 'employee.orientations', 'privileges'])->lockForUpdate()->findOrFail($credential->id);

            if (! in_array($credential->status, [CredentialStatus::Draft, CredentialStatus::Returned], true)) {
                throw new BusinessRuleException("Berkas {$credential->credential_number} sudah {$credential->status->label()}.");
            }

            $checks = $this->credentials->checks($credential->employee, $hr, now());
            $failures = Credentials::failures($checks);

            if ($failures !== []) {
                throw new BusinessRuleException("Berkas {$credential->credential_number} belum bisa diajukan. ".implode(' ', $failures));
            }

            $credential->update([
                'status' => CredentialStatus::Submitted,
                'checks' => array_map(fn (array $check) => $check + ['checked_at' => now()->toDateTimeString()], $checks),
                'submitted_at' => now(),
                'recommended_by' => null,
                'recommender_sim_role' => null,
                'recommended_at' => null,
            ]);
            $credential->privileges()->update(['recommendation' => null, 'note' => null]);

            $this->sim->activity->log('credential_submitted', "Mengajukan berkas kredensial {$credential->credential_number} {$credential->employee->employee_number} {$credential->employee->name}", $credential, [
                'checks' => array_column($checks, 'passed', 'code'),
            ]);

            return $credential;
        });
    }
}

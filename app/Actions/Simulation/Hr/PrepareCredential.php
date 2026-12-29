<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\CredentialKind;
use App\Enums\CredentialStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCredential;
use App\Models\Simulation\SimEmployee;
use App\Simulation\Hr\Credentials;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\HrSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM menyiapkan berkas kredensial (rancangan 19 D): kredensial awal bila pegawai belum pernah punya
 * SPK, rekredensial bila SPK-nya segera berakhir (≤ batas pengingat) atau sudah berakhir. Butir kewenangan
 * disalin dari paket per profesi (teks fiktif). Satu pegawai hanya punya satu berkas yang masih berjalan.
 */
class PrepareCredential
{
    public function __construct(private SimContext $sim, private Credentials $credentials) {}

    public function handle(SimEmployee|int $employee): SimCredential
    {
        $this->sim->authorize(SimAbility::ManageCredentials);
        $workspace = $this->sim->workspace();
        $hr = HrSettings::for($workspace);
        $settings = HrDevelopmentSettings::for($workspace);

        return DB::transaction(function () use ($employee, $hr, $settings, $workspace): SimCredential {
            $employee = SimEmployee::query()->with(['credentials', 'serviceUnit'])->lockForUpdate()->find($employee instanceof SimEmployee ? $employee->id : $employee)
                ?? throw new BusinessRuleException('Pilih pegawai yang akan dikredensial.');
            $this->sim->assertInWorkspace($employee);

            if (! $employee->is_active || ($employee->started_on !== null && $employee->started_on->isFuture())) {
                throw new BusinessRuleException("{$employee->name} tidak aktif atau belum mulai bekerja.");
            }

            if (! $hr->requiresLicense($employee->profession)) {
                throw new BusinessRuleException("Profesi {$employee->profession} tidak wajib kredensial (bukan tenaga kesehatan berizin).");
            }

            $open = $employee->credentials->first(fn (SimCredential $credential) => $credential->isInProgress());
            if ($open !== null) {
                throw new BusinessRuleException("{$employee->name} masih punya berkas kredensial {$open->credential_number} ({$open->status->label()}).");
            }

            $latest = $this->credentials->latestSpk($employee);
            $current = $this->credentials->validSpk($employee, now());

            if ($current !== null && $current->effectiveUntil()->gt(now()->startOfDay()->addDays($hr->reminderDays))) {
                throw new BusinessRuleException("SPK {$current->spk_number} masih berlaku sampai ".$current->effectiveUntil()->translatedFormat('d M Y')
                    .". Rekredensial disiapkan paling cepat {$hr->reminderDays} hari sebelum SPK berakhir.");
            }

            $credential = SimCredential::query()->create([
                'credential_number' => $this->sim->numbers->hrNumber($workspace, 'KRD'),
                'sim_employee_id' => $employee->id,
                'kind' => $latest === null ? CredentialKind::Initial : CredentialKind::Recredential,
                'status' => CredentialStatus::Draft,
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
            ]);

            foreach ($settings->privilegesFor($employee->profession) as $index => $privilege) {
                $credential->privileges()->create(['position' => $index + 1, 'privilege' => mb_substr($privilege, 0, 255)]);
            }

            $this->sim->activity->log('credential_prepared', "Menyiapkan berkas {$credential->kind->label()} {$credential->credential_number} {$employee->employee_number} {$employee->name}", $credential, [
                'kind' => $credential->kind->value,
                'previous_spk' => $latest?->spk_number,
            ]);

            return $credential;
        });
    }
}

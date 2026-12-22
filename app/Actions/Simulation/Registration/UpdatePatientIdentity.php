<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPatient;
use App\Simulation\SimContext;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

/**
 * Memperbaiki identitas pasien (mis. salah ketik nama). No. RM TIDAK pernah berubah.
 * Nilai lama dan alasan dicatat di jejak aktivitas.
 */
class UpdatePatientIdentity
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(SimPatient $patient, array $input, string $reason): SimPatient
    {
        $this->sim->authorize(SimAbility::RegisterPatient);
        $this->sim->assertInWorkspace($patient);

        if (trim($reason) === '') {
            throw new BusinessRuleException('Alasan perubahan identitas wajib diisi.');
        }

        $data = Validator::make($input, RegisterPatient::rules(), RegisterPatient::messages())->validate();
        $before = Arr::only($patient->getRawOriginal(), array_keys($data));

        $patient->update($data);

        $this->sim->activity->log('patient_identity_updated', "Identitas pasien {$patient->rm_number} diperbaiki", $patient, [
            'before' => $before,
            'after' => Arr::only($patient->getAttributes(), array_keys($data)),
        ], $reason);

        return $patient;
    }
}

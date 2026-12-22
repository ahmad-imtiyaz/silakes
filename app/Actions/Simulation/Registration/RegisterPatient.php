<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\RecordFileStatus;
use App\Enums\Sex;
use App\Enums\SimAbility;
use App\Exceptions\DuplicatePatientException;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimRecordFile;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Mendaftarkan pasien BARU dan memberinya No. RM (dipakai seumur hidup).
 * Pasien lama tidak boleh didaftarkan ulang: cek duplikasi lebih dulu.
 */
class RegisterPatient
{
    public function __construct(private SimContext $sim, private FindDuplicatePatients $duplicates) {}

    /**
     * @param  array<string, mixed>  $input
     * @param  bool  $confirmedDifferentPerson  petugas sudah memeriksa calon duplikat dan yakin orangnya berbeda
     */
    public function handle(array $input, bool $confirmedDifferentPerson = false): SimPatient
    {
        $this->sim->authorize(SimAbility::RegisterPatient);
        $data = Validator::make($input, self::rules(), self::messages())->validate();

        $candidates = $this->duplicates->handle($data['name'], $data['birth_date'], $data['nik'] ?? null);
        $sameNik = filled($data['nik'] ?? null) && $candidates->contains('nik', $data['nik']);

        if ($sameNik || ($candidates->isNotEmpty() && ! $confirmedDifferentPerson)) {
            throw new DuplicatePatientException($candidates, blocking: $sameNik);
        }

        return DB::transaction(function () use ($data, $candidates) {
            $patient = SimPatient::query()->create([
                ...$data,
                'rm_number' => $this->sim->numbers->rmNumber($this->sim->workspace()),
            ]);

            SimRecordFile::query()->create([
                'sim_patient_id' => $patient->id,
                'shelf_code' => 'RAK-'.substr($patient->rm_number, -2),
                'status' => RecordFileStatus::Active,
            ]);

            $this->sim->activity->log('patient_registered', "Pasien baru {$patient->rm_number} didaftarkan", $patient);

            if ($candidates->isNotEmpty()) {
                $this->sim->activity->log('duplicate_override', 'Pasien baru tetap didaftarkan meski ada calon duplikat', $patient, [
                    'candidates' => $candidates->pluck('rm_number')->all(),
                ]);
            }

            return $patient;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'sex' => ['required', Rule::enum(Sex::class)],
            // Aturan wajib AGENT.md §2.1: NIK fiktif berawalan 9999.
            'nik' => ['nullable', 'digits:16', 'starts_with:9999'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:20'],
            'default_payer_id' => ['nullable', 'integer', fn (string $attr, mixed $value, $fail) => SimPayer::query()->whereKey($value)->exists() || $fail('Penjamin tidak ditemukan.')],
            'jkn_number' => ['nullable', 'digits_between:10,13', 'starts_with:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'nik.starts_with' => 'NIK harus fiktif: 16 digit berawalan 9999. Jangan memakai NIK asli.',
            'jkn_number.starts_with' => 'No. kartu JKN harus fiktif dan berawalan 9999.',
        ];
    }
}

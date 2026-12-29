<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\EducationLevel;
use App\Enums\SimAbility;
use App\Enums\StaffRequestStatus;
use App\Enums\WorkloadAnalysisStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimStaffRequest;
use App\Models\Simulation\SimWorkloadAnalysis;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\JobDescriptionState;
use App\Simulation\Hr\JobDescriptionVersions;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM menyusun permintaan tenaga (PTK-) sebagai draf (rancangan 19, A. Rekrutmen; ✅ Keputusan 1):
 * disusun dari lembar ABK final yang mengusulkan penambahan tenaga (unit, profesi, dan jumlah terisi dari
 * lembar itu), atau manual dengan alasan wajib. Syarat administrasi bawaan dari paket per profesi; STR wajib
 * selalu mengikuti profesi berizin. Bobot wawancara = 100 − bobot tes.
 */
class SaveStaffRequest
{
    public const MAX_QUANTITY = 20;

    public function __construct(private SimContext $sim, private JobDescriptionVersions $versions) {}

    /**
     * Isian awal formulir dari lembar ABK final.
     *
     * @return array<string, mixed>
     */
    public function defaultsFromWorkload(SimWorkloadAnalysis $analysis): array
    {
        $this->sim->assertInWorkspace($analysis);
        $this->assertWorkloadUsable($analysis);

        return [
            'workload_analysis' => $analysis->id,
            'reason' => $this->workloadReason($analysis),
            'quantity' => (int) $analysis->proposed_change,
            ...$this->defaults($analysis->profession, $analysis->sim_service_unit_id),
        ];
    }

    /**
     * Isian awal formulir untuk profesi dan unit tertentu (syarat dari paket, bobot bawaan, jabatan dari pegawai unit).
     *
     * @return array<string, mixed>
     */
    public function defaults(string $profession, ?int $unitId = null): array
    {
        $workspace = $this->sim->workspace();
        $settings = HrDevelopmentSettings::for($workspace);
        $requirements = $settings->requirementsFor($profession, HrSettings::for($workspace));

        return [
            'unit' => $unitId,
            'profession' => $profession,
            'position' => $this->suggestedPosition($profession, $unitId),
            'education_level' => $requirements['education_level'],
            'education_fields' => implode("\n", $requirements['education_fields']),
            'min_experience_years' => $requirements['min_experience_years'],
            'test_weight' => $settings->testWeight,
            'pass_score' => $settings->passScore,
        ];
    }

    /**
     * @param  array<string, mixed>  $data  unit, profession, position, quantity, reason, education_level, education_fields,
     *                                      min_experience_years, test_weight, pass_score, workload_analysis (opsional)
     */
    public function handle(array $data, ?SimStaffRequest $request = null): SimStaffRequest
    {
        $this->sim->authorize(SimAbility::ManageRecruitment);
        if ($request !== null) {
            $this->sim->assertInWorkspace($request);
        }

        $workspace = $this->sim->workspace();
        $hr = HrSettings::for($workspace);
        $analysis = null;

        if (! HrRules::isBlank($data['workload_analysis'] ?? null)) {
            $analysis = SimWorkloadAnalysis::query()->with('serviceUnit')->find((int) $data['workload_analysis']) ?? throw new BusinessRuleException('Lembar ABK tidak ditemukan.');
            $this->assertWorkloadUsable($analysis);
        }

        $unit = $analysis?->serviceUnit
            ?? SimServiceUnit::query()->find((int) ($data['unit'] ?? 0))
            ?? throw new BusinessRuleException('Pilih unit yang membutuhkan tenaga.');
        $profession = $analysis?->profession ?? HrRules::text($data['profession'] ?? null, 60) ?? throw new BusinessRuleException('Pilih profesi tenaga yang dibutuhkan.');

        if (! $hr->hasProfession($profession)) {
            throw new BusinessRuleException("Profesi \"{$profession}\" tidak ada di daftar profesi paket data.");
        }

        $position = HrRules::text($data['position'] ?? null, 100) ?? throw new BusinessRuleException('Tulis nama jabatan yang dibutuhkan (sesuai uraian jabatan).');
        $quantity = HrRules::wholeNumber($data['quantity'] ?? null, 'Jumlah tenaga', 1, self::MAX_QUANTITY);

        if ($analysis !== null && $quantity > (int) $analysis->proposed_change) {
            throw new BusinessRuleException("Jumlah tenaga paling banyak sesuai usulan lembar ABK {$analysis->analysis_number} (+{$analysis->proposed_change} orang).");
        }

        $reason = $analysis !== null
            ? (HrRules::text($data['reason'] ?? null) ?? $this->workloadReason($analysis))
            : HrRules::reason($data['reason'] ?? null, 'permintaan tenaga tanpa lembar ABK');

        $level = EducationLevel::tryFrom((string) ($data['education_level'] ?? '')) ?? throw new BusinessRuleException('Pilih pendidikan minimal.');
        $fields = HrRules::isBlank(is_array($data['education_fields'] ?? null) ? implode('', $data['education_fields']) : ($data['education_fields'] ?? null))
            ? []
            : HrRules::items($data['education_fields'], 'bidang pendidikan', 10);
        $experience = HrRules::wholeNumber($data['min_experience_years'] ?? 0, 'Pengalaman minimal (tahun)', 0, 40);
        $testWeight = round(HrRules::number($data['test_weight'] ?? null, 'Bobot tes', 0, 100), 2);
        $passScore = round(HrRules::number($data['pass_score'] ?? null, 'Nilai minimal', 0, 100), 2);

        $attributes = [
            'sim_service_unit_id' => $unit->id,
            'profession' => $profession,
            'position' => $position,
            'sim_job_description_id' => $this->currentJobDescription($position, $unit->id)?->id,
            'sim_workload_analysis_id' => $analysis?->id,
            'quantity' => $quantity,
            'reason' => $reason,
            'requirements' => [
                'education_level' => $level->value,
                'education_fields' => $fields,
                'str_required' => $hr->requiresLicense($profession),
                'min_experience_years' => $experience,
            ],
            'test_weight' => $testWeight,
            'interview_weight' => round(100 - $testWeight, 2),
            'pass_score' => $passScore,
        ];

        return DB::transaction(function () use ($request, $attributes, $analysis): SimStaffRequest {
            if ($analysis !== null) {
                $used = SimStaffRequest::query()
                    ->where('sim_workload_analysis_id', $analysis->id)
                    ->whereNotIn('status', [StaffRequestStatus::Rejected->value, StaffRequestStatus::Cancelled->value])
                    ->when($request, fn ($q) => $q->whereKeyNot($request?->id))
                    ->value('request_number');

                if ($used !== null) {
                    throw new BusinessRuleException("Lembar ABK {$analysis->analysis_number} sudah dipakai permintaan tenaga {$used}.");
                }
            }

            if ($request === null) {
                $request = SimStaffRequest::query()->create([
                    ...$attributes,
                    'request_number' => $this->sim->numbers->hrNumber($this->sim->workspace(), 'PTK'),
                    'status' => StaffRequestStatus::Draft,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ]);

                $this->sim->activity->log('staff_request_created', "Menyusun permintaan tenaga {$request->request_number}: {$request->quantity} {$request->profession} ({$request->position})"
                    .($analysis !== null ? " dari lembar ABK {$analysis->analysis_number}" : ''), $request, ['quantity' => $request->quantity, 'workload_analysis' => $analysis?->analysis_number]);

                return $request;
            }

            $request = SimStaffRequest::query()->lockForUpdate()->findOrFail($request->id);

            if (! $request->isDraft()) {
                throw new BusinessRuleException("Permintaan tenaga {$request->request_number} sudah {$request->status->label()}; tidak bisa diubah.");
            }

            $request->update($attributes);
            $this->sim->activity->log('staff_request_updated', "Mengubah draf permintaan tenaga {$request->request_number}", $request, ['quantity' => $request->quantity]);

            return $request;
        });
    }

    /** Uraian jabatan yang disetujui dan sedang berlaku untuk jabatan + unit itu. */
    public function currentJobDescription(string $position, int $unitId): ?SimJobDescription
    {
        $versions = $this->versions->versionsOf($position, $unitId);
        $states = $this->versions->states($versions);

        return $versions->first(fn (SimJobDescription $description) => ($states[$description->id] ?? null) === JobDescriptionState::Current);
    }

    private function assertWorkloadUsable(SimWorkloadAnalysis $analysis): void
    {
        if ($analysis->status !== WorkloadAnalysisStatus::Final) {
            throw new BusinessRuleException("Lembar ABK {$analysis->analysis_number} belum final. Finalisasi dulu sebelum menyusun permintaan tenaga.");
        }

        if ((int) $analysis->proposed_change <= 0) {
            throw new BusinessRuleException("Lembar ABK {$analysis->analysis_number} tidak mengusulkan penambahan tenaga.");
        }
    }

    private function workloadReason(SimWorkloadAnalysis $analysis): string
    {
        return "Usulan tenaga lembar ABK {$analysis->analysis_number} ({$analysis->profession}, {$analysis->serviceUnit?->name}): kebutuhan "
            .angka((float) $analysis->required_staff, 2)." orang, tersedia {$analysis->available_staff} orang, usulan +{$analysis->proposed_change} orang.";
    }

    /** Jabatan yang paling banyak dipegang pegawai aktif profesi itu di unit itu (bantuan isian). */
    private function suggestedPosition(string $profession, ?int $unitId): ?string
    {
        if ($unitId === null) {
            return null;
        }

        return SimEmployee::query()
            ->where('sim_service_unit_id', $unitId)->where('profession', $profession)->where('is_active', true)->whereNotNull('position')
            ->get(['position'])->countBy('position')->sortDesc()->keys()->first();
    }
}

<?php

namespace App\Simulation\Hr;

use App\Enums\EmployeeDocumentType;
use App\Enums\EmploymentType;
use App\Models\Simulation\SimEmployee;
use App\Models\SimWorkspace;

/**
 * Aturan latihan SDM dari paket data (payload `hr_settings` dan `professions`): jatah cuti tahunan,
 * toleransi terlambat, batas pengingat dokumen, dan daftar profesi beserta dokumen wajibnya.
 * Paket lama tanpa data ini memakai nilai bawaan dan profesi yang sudah ada di daftar pegawai.
 */
final readonly class HrSettings
{
    public const DEFAULT_ANNUAL_LEAVE_DAYS = 12;

    public const DEFAULT_LATE_TOLERANCE_MINUTES = 15;

    public const DEFAULT_REMINDER_DAYS = 90;

    /**
     * @param  array<string, array{requires_license: bool, documents: list<EmployeeDocumentType>}>  $professions  nama profesi => aturan
     */
    public function __construct(
        public int $annualLeaveDays,
        public int $lateToleranceMinutes,
        public int $reminderDays,
        public array $professions,
        public bool $credentialsRequired = false,
    ) {}

    public static function for(SimWorkspace $workspace): self
    {
        $payload = $workspace->datasetPayload();
        $settings = (array) ($payload['hr_settings'] ?? []);

        $professions = [];
        foreach ((array) ($payload['professions'] ?? []) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $documents = [];
            foreach ((array) ($row['documents'] ?? ['diploma']) as $type) {
                if ($case = EmployeeDocumentType::tryFrom((string) $type)) {
                    $documents[] = $case;
                }
            }

            $professions[$name] = ['requires_license' => (bool) ($row['requires_license'] ?? false), 'documents' => $documents];
        }

        if ($professions === []) {
            foreach (SimEmployee::withTrashed()->distinct()->orderBy('profession')->pluck('profession') as $name) {
                $professions[(string) $name] = ['requires_license' => false, 'documents' => [EmployeeDocumentType::Diploma]];
            }
        }

        return new self(
            max(0, (int) ($settings['annual_leave_days'] ?? self::DEFAULT_ANNUAL_LEAVE_DAYS)),
            max(0, (int) ($settings['late_tolerance_minutes'] ?? self::DEFAULT_LATE_TOLERANCE_MINUTES)),
            max(1, (int) ($settings['document_reminder_days'] ?? self::DEFAULT_REMINDER_DAYS)),
            $professions,
            (bool) (($payload['hr_development'] ?? [])['credentials_required'] ?? false),
        );
    }

    /**
     * @return list<string>
     */
    public function professionNames(): array
    {
        return array_keys($this->professions);
    }

    public function hasProfession(string $profession): bool
    {
        return isset($this->professions[$profession]);
    }

    /**
     * Profesi yang wajib dikredensial (SPK berlaku) agar penugasannya sah: profesi berizin, hanya bila paket
     * memakai kredensial sebagai syarat jadwal (aturan B-5, rancangan 19 Keputusan 2).
     */
    public function requiresCredential(string $profession): bool
    {
        return $this->credentialsRequired && $this->requiresLicense($profession);
    }

    /** Profesi yang wajib punya SIP berlaku untuk bertugas (dipakai jadwal dinas). */
    public function requiresLicense(string $profession): bool
    {
        return $this->professions[$profession]['requires_license'] ?? false;
    }

    /**
     * Dokumen wajib sesuai profesi (+ kontrak kerja untuk pegawai yang bukan pegawai tetap).
     *
     * @return list<EmployeeDocumentType>
     */
    public function requiredDocuments(string $profession, ?EmploymentType $employmentType): array
    {
        $documents = $this->professions[$profession]['documents'] ?? [EmployeeDocumentType::Diploma];

        if ($employmentType?->requiresContract() && ! in_array(EmployeeDocumentType::Contract, $documents, true)) {
            $documents[] = EmployeeDocumentType::Contract;
        }

        return $documents;
    }
}

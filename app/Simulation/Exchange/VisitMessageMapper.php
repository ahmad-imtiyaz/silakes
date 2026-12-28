<?php

namespace App\Simulation\Exchange;

use App\Enums\CodeKind;
use App\Enums\VerificationStatus;
use App\Enums\VisitStatus;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimVisit;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Carbon\CarbonInterface;

/**
 * Memetakan data pasien, kunjungan, dan diagnosis di SILAKES menjadi pesan pola FHIR yang
 * disederhanakan (dokumen Bu Arum: "Tampilkan pemetaan data pasien, kunjungan dan diagnosis").
 *
 * Pengenal memakai sistem lokal urn:silakes:… (bukan alamat resmi lembaga mana pun), dan kode
 * diagnosis memakai daftar kode latihan paket praktik. Hanya data yang diperlukan yang dikirim:
 * telepon dan no. kartu JKN tidak ikut. Rancangan: docs/erd/10-u03-pertukaran-data.md.
 *
 * @phpstan-import-type MappingRow from VisitMessage
 */
final class VisitMessageMapper
{
    public const SECTIONS = ['patient' => 'Pasien', 'encounter' => 'Kunjungan', 'conditions' => 'Diagnosis'];

    public const SYSTEM_RM = 'urn:silakes:no-rm';

    public const SYSTEM_NIK = 'urn:silakes:nik-fiktif';

    public const SYSTEM_VISIT = 'urn:silakes:no-kunjungan';

    public const SYSTEM_CODE = 'urn:silakes:kode-latihan';

    /** Jenis kunjungan → Encounter.class (kode kelas kunjungan FHIR). */
    public const CLASS_CODES = [
        'outpatient' => 'AMB',
        'emergency' => 'EMER',
        'inpatient' => 'IMP',
    ];

    /** Status kunjungan → Encounter.status. */
    public const STATUS_CODES = [
        'registered' => 'arrived',
        'waiting' => 'arrived',
        'in_service' => 'in-progress',
        'done' => 'finished',
        'cancelled' => 'cancelled',
    ];

    /** Status verifikasi kode → Condition.verificationStatus (kode yang ditolak tidak dikirim). */
    public const VERIFICATION_CODES = [
        'verified' => 'confirmed',
        'pending' => 'provisional',
    ];

    public function map(SimVisit $visit): VisitMessage
    {
        $visit->loadMissing(['patient', 'doctor', 'serviceUnit', 'facility', 'medicalRecord.codes.referenceCode']);

        $patient = $visit->patient;
        $patientRef = 'Patient/'.$patient->rm_number;
        $encounterRef = 'Encounter/'.$visit->visit_number;
        $codes = $this->diagnosisCodes($visit);

        $gender = $patient->sex->value;
        $birthDate = $patient->birth_date->toDateString();
        $classCode = self::CLASS_CODES[$visit->visit_type->value];
        $statusCode = self::STATUS_CODES[$visit->status->value];
        $doctor = $visit->doctor !== null ? "{$visit->doctor->name} ({$visit->doctor->employee_number})" : null;
        $unit = $visit->serviceUnit !== null ? "{$visit->serviceUnit->name} ({$visit->serviceUnit->code})" : null;
        $facility = $visit->facility !== null ? "{$visit->facility->name} ({$visit->facility->code})" : null;
        $start = $this->moment($visit->registered_at);
        $end = $this->moment($visit->finished_at);

        $sections = [
            'patient' => [
                $this->row('No. RM', 'Indeks Pasien (U-01)', $patient->rm_number, $patient->rm_number, 'Patient.identifier (no. RM)', 'apa adanya', true),
                $this->row('NIK fiktif', 'Indeks Pasien (U-01)', $patient->nik, $patient->nik, 'Patient.identifier (NIK)', 'wajib, 16 angka', true),
                $this->row('Nama', 'Indeks Pasien (U-01)', $patient->name, $patient->name, 'Patient.name', 'apa adanya', true),
                $this->row('Jenis kelamin', 'Indeks Pasien (U-01)', $patient->sex->label(), $gender, 'Patient.gender', 'Laki-laki → male, Perempuan → female', true),
                $this->row('Tanggal lahir', 'Indeks Pasien (U-01)', $patient->birth_date->translatedFormat('d M Y'), $birthDate, 'Patient.birthDate', 'format TTTT-BB-HH', true),
                $this->row('Alamat', 'Indeks Pasien (U-01)', $patient->address, $patient->address, 'Patient.address', 'boleh kosong', false),
                $this->row('Telepon & no. kartu JKN', 'Indeks Pasien (U-01)', null, null, null, 'tidak dikirim: hanya data yang diperlukan (kerahasiaan)', false),
            ],
            'encounter' => [
                $this->row('No. kunjungan', 'Pendaftaran (U-01)', $visit->visit_number, $visit->visit_number, 'Encounter.identifier', 'apa adanya', true),
                $this->row('Status kunjungan', 'Antrean & Poli (U-01)', $visit->status->label(), $statusCode, 'Encounter.status', 'Selesai → finished (hanya kunjungan selesai yang dikirim)', true),
                $this->row('Jenis kunjungan', 'Pendaftaran (U-01)', $visit->visit_type->label(), $classCode, 'Encounter.class', 'Rawat jalan → AMB, IGD → EMER, Rawat inap → IMP', true),
                $this->row('Pasien', 'Indeks Pasien (U-01)', $patient->rm_number, $patientRef, 'Encounter.subject', 'rujukan ke bagian Pasien', true),
                $this->row('Dokter', 'Pendaftaran / Jadwal Dokter (U-01)', $doctor, $doctor, 'Encounter.participant', 'nama + no. pegawai fiktif', true),
                $this->row('Unit layanan', 'Data Induk', $unit, $unit, 'Encounter.location', 'nama + kode unit', false),
                $this->row('Fasilitas', 'Data Induk', $facility, $facility, 'Encounter.serviceProvider', 'nama + kode fasilitas fiktif', false),
                $this->row('Waktu daftar', 'Pendaftaran (U-01)', $visit->registered_at->translatedFormat('d M Y H:i'), $start, 'Encounter.period.start', 'tanggal-jam, zona Asia/Jakarta', true),
                $this->row('Waktu selesai', 'Antrean & Poli / Rawat Inap (U-01)', $visit->finished_at?->translatedFormat('d M Y H:i'), $end, 'Encounter.period.end', 'tidak boleh sebelum waktu daftar', true),
            ],
            'conditions' => $this->conditionRows($codes),
        ];

        $conditionEntries = [];
        $diagnosisRefs = [];
        foreach ($codes as $index => [$code, $rank]) {
            $ref = 'Condition/'.($index + 1);
            $diagnosisRefs[] = ['condition' => ['reference' => $ref], 'rank' => $rank];
            $conditionEntries[] = ['fullUrl' => $ref, 'resource' => [
                'resourceType' => 'Condition',
                'verificationStatus' => self::VERIFICATION_CODES[$code->verification_status->value] ?? null,
                'category' => [['text' => 'Diagnosis kunjungan']],
                'code' => ['coding' => [['system' => self::SYSTEM_CODE, 'code' => $code->referenceCode->code, 'display' => $code->referenceCode->description]]],
                'subject' => ['reference' => $patientRef],
                'encounter' => ['reference' => $encounterRef],
            ]];
        }

        $message = self::withoutEmpty([
            'resourceType' => 'Bundle',
            'type' => 'transaction',
            'meta' => ['tag' => [['system' => 'urn:silakes:label', 'display' => RsuSehatBersamaDataset::LABEL]]],
            'entry' => [
                ['fullUrl' => $patientRef, 'resource' => [
                    'resourceType' => 'Patient',
                    'identifier' => [
                        ['system' => self::SYSTEM_RM, 'value' => $patient->rm_number],
                        ['system' => self::SYSTEM_NIK, 'value' => $patient->nik],
                    ],
                    'name' => [['text' => $patient->name]],
                    'gender' => $gender,
                    'birthDate' => $birthDate,
                    'address' => [['text' => $patient->address]],
                ]],
                ['fullUrl' => $encounterRef, 'resource' => [
                    'resourceType' => 'Encounter',
                    'identifier' => [['system' => self::SYSTEM_VISIT, 'value' => $visit->visit_number]],
                    'status' => $statusCode,
                    'class' => ['code' => $classCode, 'display' => $visit->visit_type->label()],
                    'subject' => ['reference' => $patientRef],
                    'participant' => [['individual' => ['display' => $doctor]]],
                    'location' => [['location' => ['display' => $unit]]],
                    'serviceProvider' => ['display' => $facility],
                    'period' => ['start' => $start, 'end' => $end],
                    'diagnosis' => $diagnosisRefs,
                ]],
                ...$conditionEntries,
            ],
        ]);

        return new VisitMessage($sections, $message);
    }

    /**
     * Kode diagnosis yang dikirim (yang ditolak verifikator tidak ikut), utama lebih dulu,
     * dengan peringkat: utama 1, lainnya 2, 3, ….
     *
     * @return list<array{0: SimRecordCode, 1: int}>
     */
    private function diagnosisCodes(SimVisit $visit): array
    {
        $codes = $visit->medicalRecord?->codes
            ->filter(fn (SimRecordCode $c) => $c->kind === CodeKind::Diagnosis && $c->verification_status !== VerificationStatus::Rejected)
            ->sortBy([['is_primary', 'desc'], ['id', 'asc']])
            ->values() ?? collect();

        $result = [];
        $next = 2;
        foreach ($codes as $code) {
            $result[] = [$code, $code->is_primary ? 1 : $next++];
        }

        return $result;
    }

    /**
     * @param  list<array{0: SimRecordCode, 1: int}>  $codes
     * @return list<MappingRow>
     */
    private function conditionRows(array $codes): array
    {
        if ($codes === []) {
            return [$this->row('Kode diagnosis utama', 'Rekam Medis › Klasifikasi & kode (U-02)', null, null, 'Condition.code', 'minimal satu diagnosis utama yang sudah diverifikasi', true)];
        }

        $rows = [];
        foreach ($codes as [$code, $rank]) {
            $rows[] = $this->row(
                $rank === 1 ? 'Kode diagnosis utama' : 'Kode diagnosis tambahan',
                'Rekam Medis › Klasifikasi & kode (U-02)',
                "{$code->referenceCode->code} – {$code->referenceCode->description} ({$code->verification_status->label()})",
                $code->referenceCode->code.' · peringkat '.$rank.' · '.(self::VERIFICATION_CODES[$code->verification_status->value] ?? '–'),
                'Condition.code, Encounter.diagnosis.rank',
                'sistem kode latihan; Terverifikasi → confirmed, Menunggu → provisional',
                true,
            );
        }

        return $rows;
    }

    /**
     * @return MappingRow
     */
    private function row(string $label, string $source, ?string $value, ?string $sent, ?string $element, string $rule, bool $required): array
    {
        $value = $value !== null && trim($value) !== '' ? $value : null;
        $sent = $sent !== null && trim($sent) !== '' ? $sent : null;

        return [
            'label' => $label,
            'source' => $source,
            'value' => $value,
            'sent' => $sent,
            'element' => $element,
            'rule' => $rule,
            'required' => $required,
            'missing' => $required && $sent === null,
        ];
    }

    private function moment(?CarbonInterface $moment): ?string
    {
        return $moment?->copy()->setTimezone(config('app.timezone'))->toIso8601String();
    }

    /**
     * Membuang isian kosong (null, '', [] ) seperti pesan FHIR yang tidak memuat elemen tanpa nilai.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function withoutEmpty(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = self::withoutEmpty($value);
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $result[$key] = $value;
        }

        return array_is_list($data) ? array_values($result) : $result;
    }

    /** Apakah status kunjungan boleh dikirim. */
    public static function sendable(SimVisit $visit): bool
    {
        return $visit->status === VisitStatus::Done;
    }
}

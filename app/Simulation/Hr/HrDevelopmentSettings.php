<?php

namespace App\Simulation\Hr;

use App\Enums\EducationLevel;
use App\Enums\OrientationItemCategory;
use App\Enums\PerformanceRating;
use App\Models\SimWorkspace;

/**
 * Aturan latihan pengembangan SDM U-05A dari paket data (payload `hr_development`, `recruitment_requirements`,
 * `applicants`, `orientation_template`, tarif lembur di `professions`). Rancangan 19, semua angka buatan sendiri.
 * Paket tanpa data ini memakai nilai bawaan (bobot tes 40, wawancara 60, nilai minimal 70, dst.).
 */
final readonly class HrDevelopmentSettings
{
    public const DEFAULT_TEST_WEIGHT = 40.0;

    public const DEFAULT_PASS_SCORE = 70.0;

    public const DEFAULT_MAX_START_DAYS = 30;

    public const DEFAULT_CONTRACT_YEARS = 1;

    public const DEFAULT_ORIENTATION_DAYS = 30;

    public const DEFAULT_TRAINING_HOURS_TARGET = 20.0;

    public const DEFAULT_CREDENTIAL_VALID_YEARS = 3;

    public const DEFAULT_RESIGNATION_NOTICE_DAYS = 30;

    public const DEFAULT_PERFORMANCE_PERIOD_MONTHS = 3;

    public const DEFAULT_MAX_GOALS = 6;

    /** Bobot komponen penilaian kinerja (rancangan 19 E): sasaran, kehadiran, pelatihan, dokumen izin. */
    public const DEFAULT_PERFORMANCE_WEIGHTS = ['S' => 60.0, 'H' => 20.0, 'L' => 10.0, 'D' => 10.0];

    /** Daftar periksa keluar bawaan (butir `handover` dan `settlement` punya aturan khusus). */
    private const DEFAULT_EXIT_CHECKLIST = [
        ['key' => 'handover', 'title' => 'Serah terima tugas kepada pegawai lain di unit yang sama', 'role' => 'unit_head'],
        ['key' => 'return_items', 'title' => 'Pengembalian kartu identitas, kunci, dan seragam (fiktif)', 'role' => 'hr_officer'],
        ['key' => 'exit_interview', 'title' => 'Wawancara keluar', 'role' => 'hr_officer', 'kinds' => ['resignation']],
        ['key' => 'settlement', 'title' => 'Penyelesaian hak: sisa cuti tahunan dan lembur yang sudah disetujui', 'role' => 'hr_officer'],
    ];

    /** Templat orientasi bawaan bila paket tidak memuatnya. */
    private const DEFAULT_TEMPLATE = [
        ['category' => 'general', 'title' => 'Visi, misi, struktur organisasi, dan tata tertib'],
        ['category' => 'general', 'title' => 'Keselamatan dan kesehatan kerja'],
        ['category' => 'unit', 'title' => 'Alur kerja dan SOP unit'],
        ['category' => 'unit', 'title' => 'Praktik kerja terdampingi'],
    ];

    /**
     * @param  array<string, array<string, mixed>>  $requirements  profesi (huruf kecil) => syarat
     * @param  list<array{category: OrientationItemCategory, title: string}>  $orientationTemplate
     * @param  list<array<string, mixed>>  $applicants
     * @param  array<string, float>  $overtimeRates  profesi => tarif lembur per jam
     * @param  array<string, list<string>>  $privileges  profesi (huruf kecil) => butir kewenangan (teks fiktif)
     * @param  array{S: float, H: float, L: float, D: float}  $performanceWeights
     * @param  array<string, float>  $ratingThresholds
     * @param  list<array{key: string, title: string, role: string, kinds: list<string>}>  $exitChecklist
     */
    public function __construct(
        public float $testWeight,
        public float $passScore,
        public int $maxStartDays,
        public int $contractYears,
        public int $orientationDays,
        public float $trainingHoursTarget,
        private array $requirements,
        private array $orientationTemplate,
        private array $applicants,
        private array $overtimeRates,
        public bool $credentialsRequired = false,
        public int $credentialValidYears = self::DEFAULT_CREDENTIAL_VALID_YEARS,
        private array $privileges = [],
        public int $resignationNoticeDays = self::DEFAULT_RESIGNATION_NOTICE_DAYS,
        public int $performancePeriodMonths = self::DEFAULT_PERFORMANCE_PERIOD_MONTHS,
        public int $maxGoals = self::DEFAULT_MAX_GOALS,
        public array $performanceWeights = self::DEFAULT_PERFORMANCE_WEIGHTS,
        public array $ratingThresholds = PerformanceRating::DEFAULT_THRESHOLDS,
        private array $exitChecklist = [],
    ) {}

    public static function for(SimWorkspace $workspace): self
    {
        return self::fromPayload($workspace->datasetPayload());
    }

    /**
     * Dari payload paket langsung (dipakai saat data dimuat, agar relasi sesi workspace tidak ikut termuat).
     *
     * @param  array<string, mixed>  $payload
     */
    public static function fromPayload(array $payload): self
    {
        $settings = (array) ($payload['hr_development'] ?? []);

        $requirements = [];
        foreach ((array) ($payload['recruitment_requirements'] ?? []) as $row) {
            $profession = mb_strtolower(trim((string) ($row['profession'] ?? '')));
            if ($profession !== '') {
                $requirements[$profession] = (array) $row;
            }
        }

        $template = [];
        foreach ((array) ($payload['orientation_template'] ?? self::DEFAULT_TEMPLATE) as $row) {
            $category = OrientationItemCategory::tryFrom((string) ($row['category'] ?? ''));
            $title = trim((string) ($row['title'] ?? ''));
            if ($category !== null && $title !== '') {
                $template[] = ['category' => $category, 'title' => $title];
            }
        }

        $rates = [];
        foreach ((array) ($payload['professions'] ?? []) as $row) {
            if (isset($row['name'], $row['overtime_rate'])) {
                $rates[(string) $row['name']] = (float) $row['overtime_rate'];
            }
        }

        $test = (float) ($settings['test_weight'] ?? self::DEFAULT_TEST_WEIGHT);

        $privileges = [];
        foreach ((array) ($payload['credential_privileges'] ?? []) as $profession => $items) {
            $items = array_values(array_filter(array_map(fn ($item) => trim((string) $item), (array) $items)));
            if ($items !== []) {
                $privileges[mb_strtolower(trim((string) $profession))] = $items;
            }
        }

        $performance = (array) ($settings['performance'] ?? []);
        $weights = self::DEFAULT_PERFORMANCE_WEIGHTS;
        foreach ((array) ($performance['weights'] ?? []) as $code => $weight) {
            if (array_key_exists((string) $code, $weights)) {
                $weights[(string) $code] = max(0.0, (float) $weight);
            }
        }

        $thresholds = PerformanceRating::DEFAULT_THRESHOLDS;
        foreach ((array) ($performance['ratings'] ?? []) as $rating => $minimum) {
            if (array_key_exists((string) $rating, $thresholds)) {
                $thresholds[(string) $rating] = (float) $minimum;
            }
        }

        $checklist = [];
        foreach ((array) ($payload['exit_checklist'] ?? self::DEFAULT_EXIT_CHECKLIST) as $row) {
            $key = trim((string) ($row['key'] ?? ''));
            $title = trim((string) ($row['title'] ?? ''));
            if ($key !== '' && $title !== '') {
                $checklist[] = [
                    'key' => $key,
                    'title' => $title,
                    'role' => in_array($row['role'] ?? null, ['unit_head', 'hr_officer'], true) ? $row['role'] : 'hr_officer',
                    'kinds' => array_values(array_map('strval', (array) ($row['kinds'] ?? []))),
                ];
            }
        }

        return new self(
            max(0.0, min(100.0, $test)),
            max(0.0, min(100.0, (float) ($settings['pass_score'] ?? self::DEFAULT_PASS_SCORE))),
            max(0, (int) ($settings['max_start_days'] ?? self::DEFAULT_MAX_START_DAYS)),
            max(1, (int) ($settings['contract_years'] ?? self::DEFAULT_CONTRACT_YEARS)),
            max(1, (int) ($settings['orientation_days'] ?? self::DEFAULT_ORIENTATION_DAYS)),
            max(0.0, (float) ($settings['training_hours_target'] ?? self::DEFAULT_TRAINING_HOURS_TARGET)),
            $requirements,
            $template === [] ? array_map(fn (array $row) => ['category' => OrientationItemCategory::from($row['category']), 'title' => $row['title']], self::DEFAULT_TEMPLATE) : $template,
            array_values(array_filter((array) ($payload['applicants'] ?? []), 'is_array')),
            $rates,
            (bool) ($settings['credentials_required'] ?? false),
            max(1, (int) ($settings['credential_valid_years'] ?? self::DEFAULT_CREDENTIAL_VALID_YEARS)),
            $privileges,
            max(0, (int) ($settings['resignation_notice_days'] ?? self::DEFAULT_RESIGNATION_NOTICE_DAYS)),
            max(1, min(12, (int) ($performance['default_period_months'] ?? self::DEFAULT_PERFORMANCE_PERIOD_MONTHS))),
            max(1, (int) ($performance['max_goals'] ?? self::DEFAULT_MAX_GOALS)),
            $weights,
            $thresholds,
            $checklist,
        );
    }

    public function interviewWeight(): float
    {
        return 100.0 - $this->testWeight;
    }

    /**
     * Syarat administrasi bawaan sebuah profesi: dari paket, atau D3 bidang apa saja tanpa pengalaman.
     * STR wajib selalu mengikuti profesi berizin di daftar profesi paket.
     *
     * @return array{education_level: string, education_fields: list<string>, str_required: bool, min_experience_years: int}
     */
    public function requirementsFor(string $profession, HrSettings $hr): array
    {
        $row = $this->requirements[mb_strtolower(trim($profession))] ?? [];
        $level = EducationLevel::tryFrom((string) ($row['education_level'] ?? '')) ?? EducationLevel::Diploma3;

        return [
            'education_level' => $level->value,
            'education_fields' => array_values(array_filter(array_map(fn ($field) => trim((string) $field), (array) ($row['education_fields'] ?? [])))),
            'str_required' => $hr->requiresLicense($profession),
            'min_experience_years' => max(0, (int) ($row['min_experience_years'] ?? 0)),
        ];
    }

    /**
     * @return list<array{category: OrientationItemCategory, title: string}>
     */
    public function orientationTemplate(): array
    {
        return $this->orientationTemplate;
    }

    /**
     * Lamaran fiktif paket untuk sebuah profesi.
     *
     * @return list<array<string, mixed>>
     */
    public function applicantsFor(string $profession): array
    {
        $key = mb_strtolower(trim($profession));

        return array_values(array_filter($this->applicants, fn (array $row) => mb_strtolower(trim((string) ($row['profession'] ?? ''))) === $key));
    }

    public function overtimeRate(string $profession): ?float
    {
        return $this->overtimeRates[$profession] ?? null;
    }

    /**
     * Butir kewenangan (teks fiktif) untuk berkas kredensial sebuah profesi; bawaan satu butir umum.
     *
     * @return list<string>
     */
    public function privilegesFor(string $profession): array
    {
        return $this->privileges[mb_strtolower(trim($profession))] ?? ["Pelayanan sesuai kompetensi profesi {$profession} (teks latihan)"];
    }

    /**
     * Butir daftar periksa keluar untuk satu jenis akhir masa kerja.
     *
     * @return list<array{key: string, title: string, role: string, kinds: list<string>}>
     */
    public function exitChecklistFor(string $kind): array
    {
        return array_values(array_filter($this->exitChecklist, fn (array $item) => $item['kinds'] === [] || in_array($kind, $item['kinds'], true)));
    }
}

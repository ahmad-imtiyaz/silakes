<?php

namespace App\Simulation\Payroll;

use App\Enums\EmploymentType;
use App\Enums\PayrollGroup;
use App\Models\SimWorkspace;

/**
 * Angka latihan penggajian dari paket data (payload `payroll_settings`, rancangan 20 bagian E): persentase iuran,
 * persentase dan batas pajak latihan, gaji pokok per profesi, tunjangan per jabatan, honor honorer. Bukan aturan
 * pajak atau iuran resmi. Persentase & batas dibekukan di setiap daftar gaji.
 */
final readonly class PayrollSettings
{
    public const DEFAULT_CONTRIBUTION_RATE = 3.0;

    public const DEFAULT_TAX_RATE = 5.0;

    public const DEFAULT_TAX_THRESHOLD = 4500000.0;

    /**
     * @param  array<string, float>  $baseSalaries  profesi => gaji pokok
     * @param  array<string, float>  $positionAllowances  jabatan => tunjangan
     */
    public function __construct(
        public float $contributionRate,
        public float $taxRate,
        public float $taxThreshold,
        public float $defaultAllowance = 0.0,
        public float $honorarium = 0.0,
        public array $baseSalaries = [],
        public array $positionAllowances = [],
    ) {}

    public static function for(SimWorkspace $workspace): self
    {
        $data = (array) ($workspace->datasetPayload()['payroll_settings'] ?? []);

        return new self(
            self::percent($data['contribution_rate'] ?? self::DEFAULT_CONTRIBUTION_RATE),
            self::percent($data['tax_rate'] ?? self::DEFAULT_TAX_RATE),
            max(0.0, (float) ($data['tax_threshold'] ?? self::DEFAULT_TAX_THRESHOLD)),
            max(0.0, (float) ($data['default_allowance'] ?? 0)),
            max(0.0, (float) ($data['honorarium'] ?? 0)),
            array_map('floatval', (array) ($data['base_salaries'] ?? [])),
            array_map('floatval', (array) ($data['position_allowances'] ?? [])),
        );
    }

    /**
     * Angka yang dibekukan di daftar gaji.
     *
     * @param  array<string, mixed>  $frozen
     */
    public static function fromFrozen(array $frozen): self
    {
        return new self(
            self::percent($frozen['contribution_rate'] ?? self::DEFAULT_CONTRIBUTION_RATE),
            self::percent($frozen['tax_rate'] ?? self::DEFAULT_TAX_RATE),
            max(0.0, (float) ($frozen['tax_threshold'] ?? self::DEFAULT_TAX_THRESHOLD)),
        );
    }

    /**
     * @return array{contribution_rate: float, tax_rate: float, tax_threshold: float}
     */
    public function frozen(): array
    {
        return ['contribution_rate' => $this->contributionRate, 'tax_rate' => $this->taxRate, 'tax_threshold' => $this->taxThreshold];
    }

    /**
     * Kolom gaji untuk pegawai baru (hasil rekrutmen): mitra tidak digaji, honorer honor tetap, lainnya gaji pokok
     * profesi + tunjangan jabatan (atau tunjangan bawaan).
     *
     * @return array{payroll_group: PayrollGroup, base_salary: ?float, allowance: ?float}
     */
    public function fieldsFor(string $profession, ?string $position, EmploymentType $type): array
    {
        return match ($type) {
            EmploymentType::Partner => ['payroll_group' => PayrollGroup::None, 'base_salary' => null, 'allowance' => null],
            EmploymentType::Honorary => ['payroll_group' => PayrollGroup::Honorarium, 'base_salary' => $this->honorarium > 0 ? $this->honorarium : null, 'allowance' => 0.0],
            default => [
                'payroll_group' => PayrollGroup::Salary,
                'base_salary' => $this->baseSalaries[$profession] ?? null,
                'allowance' => $this->positionAllowances[$position ?? ''] ?? $this->defaultAllowance,
            ],
        };
    }

    public function contribution(float $salaryAmount, PayrollGroup $group): float
    {
        return $group === PayrollGroup::Salary ? round($salaryAmount * $this->contributionRate / 100) : 0.0;
    }

    public function tax(float $gross): float
    {
        return round(max(0.0, $gross - $this->taxThreshold) * $this->taxRate / 100);
    }

    private static function percent(mixed $value): float
    {
        return min(100.0, max(0.0, (float) $value));
    }
}

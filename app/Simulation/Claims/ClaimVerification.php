<?php

namespace App\Simulation\Claims;

use App\Enums\ClaimResult;
use App\Models\Simulation\SimClaimTariff;

/**
 * Hasil verifikasi tiruan satu kunjungan klaim: hasil, alasan per pemeriksaan VK-1–VK-5, tarif paket, jumlah
 * disetujui, dan selisih terhadap bagian penjamin.
 */
final readonly class ClaimVerification
{
    /**
     * @param  list<array{code: string, passed: bool, message: string}>  $reasons
     */
    public function __construct(
        public ClaimResult $result,
        public array $reasons,
        public ?SimClaimTariff $tariff,
        public ?string $diagnosisCode,
        public float $approvedAmount,
        public float $difference,
    ) {}

    /**
     * @return list<array{code: string, passed: bool, message: string}>
     */
    public function failures(): array
    {
        return array_values(array_filter($this->reasons, fn (array $reason) => ! $reason['passed']));
    }
}

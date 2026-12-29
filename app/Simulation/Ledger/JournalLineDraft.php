<?php

namespace App\Simulation\Ledger;

use App\Models\Simulation\SimJournalLine;

/**
 * Calon baris jurnal (belum disimpan): satu akun di satu sisi, pusat biaya hanya untuk akun pendapatan & beban.
 */
final readonly class JournalLineDraft
{
    public function __construct(
        public int $accountId,
        public float $debit,
        public float $credit,
        public ?int $costCenterId = null,
        public ?string $description = null,
    ) {}

    public static function debit(int $accountId, float $amount, ?int $costCenterId = null, ?string $description = null): self
    {
        return new self($accountId, round($amount, 2), 0.0, $costCenterId, $description);
    }

    public static function credit(int $accountId, float $amount, ?int $costCenterId = null, ?string $description = null): self
    {
        return new self($accountId, 0.0, round($amount, 2), $costCenterId, $description);
    }

    public static function fromLine(SimJournalLine $line): self
    {
        return new self($line->sim_account_id, round((float) $line->debit, 2), round((float) $line->credit, 2), $line->sim_cost_center_id, $line->description);
    }

    /** Sisi sebaliknya (untuk jurnal balik dan dokumen bernilai negatif). */
    public function swapped(): self
    {
        return new self($this->accountId, $this->credit, $this->debit, $this->costCenterId, $this->description);
    }
}

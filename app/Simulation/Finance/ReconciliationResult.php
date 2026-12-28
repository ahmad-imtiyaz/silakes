<?php

namespace App\Simulation\Finance;

use Carbon\CarbonInterface;

/**
 * Hasil rekonsiliasi satu periode: ringkasan angka, temuan R-1 sampai R-6, dan saldo per kunjungan.
 */
final class ReconciliationResult
{
    /**
     * @param  array{bills: int, billed: float, paid: float, outstanding: float, overpaid: float, cash_in: float, guarantor_in: float, receipts: int, visits_done: int}  $summary
     * @param  list<ReconciliationFinding>  $findings
     * @param  list<VisitBalance>  $balances
     */
    public function __construct(
        public readonly CarbonInterface $start,
        public readonly CarbonInterface $end,
        public readonly array $summary,
        public readonly array $findings,
        public readonly array $balances,
    ) {}

    public function hasFindings(): bool
    {
        return $this->findings !== [];
    }

    /**
     * @return list<ReconciliationFinding>
     */
    public function findingsFor(string $code): array
    {
        return array_values(array_filter($this->findings, fn (ReconciliationFinding $finding) => $finding->code === $code));
    }

    /**
     * Jumlah temuan per kode (R-1 … R-6), termasuk yang nol.
     *
     * @return array<string, int>
     */
    public function counts(): array
    {
        $counts = array_fill_keys(array_keys(ReconciliationFinding::TITLES), 0);
        foreach ($this->findings as $finding) {
            $counts[$finding->code]++;
        }

        return $counts;
    }
}

<?php

namespace App\Simulation\Ledger;

/**
 * Menggabungkan baris jurnal yang akun, pusat biaya, dan sisinya sama (mis. beberapa rincian tagihan dengan
 * akun pendapatan yang sama menjadi satu baris kredit), dengan urutan kemunculan dipertahankan.
 */
final class LineGroups
{
    /** @var array<string, array{account: int, center: ?int, debit: float, credit: float, labels: list<string>}> */
    private array $groups = [];

    public function debit(int $accountId, float $amount, ?int $costCenterId = null, ?string $label = null): self
    {
        return $this->add($accountId, $costCenterId, $amount, 0.0, $label);
    }

    public function credit(int $accountId, float $amount, ?int $costCenterId = null, ?string $label = null): self
    {
        return $this->add($accountId, $costCenterId, 0.0, $amount, $label);
    }

    /**
     * @return list<JournalLineDraft>
     */
    public function drafts(?string $prefix = null): array
    {
        $drafts = [];

        foreach ($this->groups as $group) {
            $debit = round($group['debit'], 2);
            $credit = round($group['credit'], 2);

            if ($debit === 0.0 && $credit === 0.0) {
                continue;
            }

            $labels = implode(', ', array_values(array_unique($group['labels'])));
            $description = trim(($prefix ?? '').($prefix !== null && $labels !== '' ? ' – ' : '').$labels) ?: null;
            $drafts[] = new JournalLineDraft($group['account'], $debit, $credit, $group['center'], $description !== null ? mb_strimwidth($description, 0, 255, '…') : null);
        }

        return $drafts;
    }

    private function add(int $accountId, ?int $costCenterId, float $debit, float $credit, ?string $label): self
    {
        $key = $accountId.'|'.($costCenterId ?? '-').'|'.($debit > 0 ? 'd' : 'c');
        $group = $this->groups[$key] ?? ['account' => $accountId, 'center' => $costCenterId, 'debit' => 0.0, 'credit' => 0.0, 'labels' => []];
        $group['debit'] += $debit;
        $group['credit'] += $credit;

        if ($label !== null && $label !== '') {
            $group['labels'][] = $label;
        }

        $this->groups[$key] = $group;

        return $this;
    }
}

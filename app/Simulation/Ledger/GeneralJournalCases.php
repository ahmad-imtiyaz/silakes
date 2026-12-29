<?php

namespace App\Simulation\Ledger;

use App\Models\SimWorkspace;
use Carbon\CarbonImmutable;

/**
 * Kasus jurnal umum dari paket (payload `general_journal_cases`), dengan tanggal relatif tanggal muat
 * (bulan lalu, hari ke-n; dipotong ke hari terakhir bulan bila bulannya lebih pendek).
 */
final class GeneralJournalCases
{
    /**
     * @return list<GeneralJournalCase>
     */
    public static function for(SimWorkspace $workspace): array
    {
        $loadedOn = CarbonImmutable::instance($workspace->seeded_at ?? now());
        $cases = [];

        foreach ((array) ($workspace->datasetPayload()['general_journal_cases'] ?? []) as $row) {
            $month = ($row['month'] ?? 'previous') === 'current' ? $loadedOn->startOfMonth() : $loadedOn->startOfMonth()->subMonthNoOverflow();
            $day = min(max(1, (int) ($row['day'] ?? 1)), $month->daysInMonth);

            $cases[] = new GeneralJournalCase(
                (string) $row['key'],
                (string) $row['title'],
                (string) ($row['document'] ?? ''),
                $month->setDay($day),
                round((float) $row['amount'], 2),
                (string) $row['debit'],
                (string) $row['credit'],
                isset($row['cost_center']) ? (string) $row['cost_center'] : null,
                (string) ($row['note'] ?? ''),
            );
        }

        return $cases;
    }
}

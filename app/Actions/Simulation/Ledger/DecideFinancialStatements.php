<?php

namespace App\Actions\Simulation\Ledger;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\AccountingPeriodStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccountingPeriod;
use App\Simulation\Finance\FinanceCheck;
use App\Simulation\Ledger\Statements\FinancialStatements;
use App\Simulation\Ledger\Statements\StatementChecks;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan menetapkan laporan keuangan yang diajukan (tutup buku: angka keempat laporan dan hasil
 * pemeriksaan dibekukan sebagai laporan final LKB-tahun-bulan) atau mengembalikannya dengan catatan.
 */
class DecideFinancialStatements
{
    public function __construct(private SimContext $sim, private FinancialStatements $statements, private StatementChecks $checks) {}

    public function handle(string $period, bool $approve, ?string $note = null): SimAccountingPeriod
    {
        $this->sim->authorize(SimAbility::CloseBooks);
        $note = $approve ? FinanceRules::text($note) : FinanceRules::reason($note, 'pengembalian laporan keuangan');

        return DB::transaction(function () use ($period, $approve, $note): SimAccountingPeriod {
            $row = SimAccountingPeriod::query()->where('period', $period)->lockForUpdate()->first();

            if ($row === null || $row->status !== AccountingPeriodStatus::Submitted) {
                throw new BusinessRuleException("Laporan keuangan {$period} belum diajukan.");
            }

            $decision = [
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $note,
            ];

            if (! $approve) {
                $row->update([...$decision, 'status' => AccountingPeriodStatus::Open]);
                $this->sim->activity->log(event: 'statements_returned', description: "Mengembalikan laporan keuangan {$period}", subject: $row, properties: ['period' => $period], reason: $note);

                return $row;
            }

            $month = StatementPeriod::assertCanClose($period);
            // Hitung ulang dari buku besar (jurnal baru ditahan selama diajukan, jadi angkanya sama) lalu bekukan.
            $set = $this->statements->for($period);
            $notes = collect(FinanceCheck::listFrom($row->checks))->mapWithKeys(fn (FinanceCheck $check) => [$check->code => $check->note])->all();
            $checks = [];
            foreach ($this->checks->for($set) as $check) {
                if ($check->blocks()) {
                    throw new BusinessRuleException("{$check->code} {$check->title} tidak lolos lagi; kembalikan laporan ini ke Bagian Keuangan.");
                }
                $checks[] = $check->withNote($check->warns() ? ($notes[$check->code] ?? null) : null);
            }

            $row->update([
                ...$decision,
                'status' => AccountingPeriodStatus::Closed,
                'statement_number' => StatementPeriod::number(CarbonImmutable::instance($month)),
                'checks' => FinanceCheck::toList($checks),
                'statements' => $set->toArray(),
                'closed_at' => now(),
            ]);

            $this->sim->activity->log('statements_closed', "Menetapkan laporan keuangan {$row->statement_number} dan menutup buku {$period}", $row, [
                'statement_number' => $row->statement_number,
                'surplus' => $set->surplus(),
                'total_assets' => (float) $set->balance['total_assets'],
            ]);

            return $row;
        });
    }
}

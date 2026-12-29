<?php

namespace App\Actions\Simulation\Ledger;

use App\Enums\AccountingPeriodStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccountingPeriod;
use App\Simulation\Finance\FinanceCheck;
use App\Simulation\Ledger\Statements\FinancialStatements;
use App\Simulation\Ledger\Statements\StatementChecks;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan mengajukan penetapan laporan keuangan satu bulan. Pemeriksaan blok (LK-1, LK-2, LK-3, LK-8) harus
 * lolos; setiap peringatan (LK-4–LK-7) wajib diberi catatan. Selama diajukan, jurnal baru di bulan itu ditahan.
 */
class SubmitFinancialStatements
{
    public function __construct(private SimContext $sim, private FinancialStatements $statements, private StatementChecks $checks) {}

    /**
     * @param  array<string, string|null>  $notes  kode pemeriksaan => catatan
     */
    public function handle(string $period, array $notes = []): SimAccountingPeriod
    {
        $this->sim->authorize(SimAbility::ManageJournals);
        StatementPeriod::assertCanClose($period);

        return DB::transaction(function () use ($period, $notes): SimAccountingPeriod {
            $row = SimAccountingPeriod::query()->where('period', $period)->lockForUpdate()->first();

            if ($row !== null && in_array($row->status, [AccountingPeriodStatus::Submitted, AccountingPeriodStatus::Closed], true)) {
                throw new BusinessRuleException("Laporan {$period} sudah {$row->status->label()}.");
            }

            $set = $this->statements->for($period);
            $checks = [];
            foreach ($this->checks->for($set) as $check) {
                if ($check->blocks()) {
                    throw new BusinessRuleException("{$check->code} {$check->title}: ".implode(' ', array_slice($check->details, 0, 3)));
                }

                $note = trim((string) ($notes[$check->code] ?? ''));
                if ($check->warns() && mb_strlen($note) < 5) {
                    throw new BusinessRuleException("Tulis catatan untuk peringatan {$check->code} ({$check->title}), minimal 5 karakter.");
                }

                $checks[] = $check->withNote($check->warns() ? $note : null);
            }

            $row ??= new SimAccountingPeriod(['period' => $period]);
            $row->fill([
                'status' => AccountingPeriodStatus::Submitted,
                'checks' => FinanceCheck::toList($checks),
                'statements' => $set->toArray(),
                'submitted_by' => auth()->id(),
                'submitter_sim_role' => $this->sim->current->role()?->value,
                'submitted_at' => now(),
                'decided_by' => null,
                'decider_sim_role' => null,
                'decided_at' => null,
                'decision_note' => null,
            ])->save();

            $this->sim->activity->log('statements_submitted', "Mengajukan penetapan laporan keuangan {$period} (surplus/defisit ".rupiah($set->surplus()).')', $row, [
                'period' => $period,
                'surplus' => $set->surplus(),
                'total_assets' => (float) $set->balance['total_assets'],
                'warnings' => array_values(array_map(fn (FinanceCheck $check) => $check->code, array_filter($checks, fn (FinanceCheck $check) => $check->warns()))),
            ]);

            return $row;
        });
    }
}

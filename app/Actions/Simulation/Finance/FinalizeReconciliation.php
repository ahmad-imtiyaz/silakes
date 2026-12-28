<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimReconciliation;
use App\Simulation\Finance\ReconciliationChecker;
use App\Simulation\Finance\ReconciliationFinding;
use App\Simulation\Finance\VisitBalance;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan memfinalisasi berita rekonsiliasi (REK-): ringkasan, temuan, dan saldo per
 * kunjungan pada saat itu disalin dan tidak berubah lagi. Bila masih ada temuan, catatan tindak
 * lanjut wajib diisi.
 */
class FinalizeReconciliation
{
    private const MAX_DAYS = 366;

    public function __construct(private SimContext $sim, private ReconciliationChecker $checker) {}

    public function handle(string $start, string $end, ?string $notes = null): SimReconciliation
    {
        $this->sim->authorize(SimAbility::ManageReconciliation);

        [$from, $to] = self::period($start, $end);
        $notes = FinanceRules::text($notes);

        return DB::transaction(function () use ($from, $to, $notes): SimReconciliation {
            $result = $this->checker->check($from, $to);

            if ($result->hasFindings() && ($notes === null || mb_strlen($notes) < 5)) {
                throw new BusinessRuleException('Masih ada '.count($result->findings).' temuan. Tulis catatan tindak lanjutnya (minimal 5 karakter) atau koreksi dulu datanya.');
            }

            $reconciliation = SimReconciliation::query()->create([
                'reconciliation_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'REK'),
                'period_start' => $from->toDateString(),
                'period_end' => $to->toDateString(),
                'summary' => $result->summary + ['balances' => array_map(fn (VisitBalance $balance) => $balance->toArray(), $result->balances)],
                'findings' => array_map(fn (ReconciliationFinding $finding) => $finding->toArray(), $result->findings),
                'notes' => $notes,
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
                'finalized_at' => now(),
            ]);

            $this->sim->activity->log('reconciliation_finalized', "Memfinalisasi berita rekonsiliasi {$reconciliation->reconciliation_number}", $reconciliation, [
                'period' => $from->toDateString().' – '.$to->toDateString(),
                'findings' => $result->counts(),
                'billed' => $result->summary['billed'],
                'paid' => $result->summary['paid'],
            ], $notes);

            return $reconciliation;
        });
    }

    /**
     * Periode rekonsiliasi yang sah: tanggal mulai ≤ selesai ≤ hari ini, paling panjang setahun.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function period(string $start, string $end): array
    {
        try {
            $from = CarbonImmutable::createFromFormat('Y-m-d', $start)?->startOfDay();
            $to = CarbonImmutable::createFromFormat('Y-m-d', $end)?->startOfDay();
        } catch (\Throwable) {
            $from = $to = null;
        }

        if ($from === null || $to === null) {
            throw new BusinessRuleException('Isi tanggal mulai dan selesai periode rekonsiliasi.');
        }

        if ($from->greaterThan($to)) {
            throw new BusinessRuleException('Tanggal mulai tidak boleh sesudah tanggal selesai.');
        }

        if ($to->greaterThan(now()->startOfDay())) {
            throw new BusinessRuleException('Periode rekonsiliasi tidak boleh melewati hari ini.');
        }

        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            throw new BusinessRuleException('Periode rekonsiliasi paling panjang satu tahun.');
        }

        return [$from, $to];
    }
}

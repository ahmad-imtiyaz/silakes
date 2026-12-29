<?php

namespace App\Simulation\Ledger;

use App\Enums\JournalAccountKey;
use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimJournalMapping;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\DepreciationSchedule;
use App\Simulation\SimNumberGenerator;
use Carbon\CarbonImmutable;

/**
 * Menyalin pemetaan akun jurnal dan membuat jurnal saldo awal `SA-0001` (rancangan 20, tafsiran bawaan 4).
 * Dipanggil SimWorkspaceSeeder SETELAH semua riwayat (aset, tagihan, kuitansi) dimuat:
 * - kas & bank dari paket;
 * - aset tetap & akumulasi penyusutan dari register aset per tanggal saldo awal;
 * - piutang & utang dari dokumen riwayat bertanggal sebelum saldo awal (aturan jurnal yang sama);
 * - ekuitas = penyeimbang. Pendapatan & beban sebelum saldo awal sudah "masuk" ekuitas.
 */
class LedgerDataCopier
{
    public function __construct(private SimNumberGenerator $numbers, private SourceRegistry $sources, private JournalWriter $writer) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function copy(SimWorkspace $workspace, array $payload): void
    {
        $mappings = (array) ($payload['journal_mappings'] ?? []);

        if ($mappings === []) {
            return; // paket tanpa jurnal berpasangan (mis. Puskesmas)
        }

        $accounts = SimAccount::query()->pluck('id', 'code');
        foreach ($mappings as $key => $code) {
            if (JournalAccountKey::tryFrom((string) $key) !== null && isset($accounts[$code])) {
                SimJournalMapping::query()->create(['key' => $key, 'sim_account_id' => $accounts[$code]]);
            }
        }

        $opening = (array) ($payload['opening_balances'] ?? []);
        $date = self::openingDate((string) ($opening['date'] ?? 'previous_month_start'));
        $journalAccounts = new JournalAccounts;

        /** @var array<int, float> $signed id akun => saldo bertanda (debit − kredit) */
        $signed = [];
        $add = function (int $accountId, float $amount) use (&$signed): void {
            $signed[$accountId] = round(($signed[$accountId] ?? 0.0) + $amount, 2);
        };

        $add($journalAccounts->id(JournalAccountKey::Cash), (float) ($opening['cash'] ?? 0));
        $add($journalAccounts->id(JournalAccountKey::Bank), (float) ($opening['bank'] ?? 0));

        $assets = SimAsset::query()->whereDate('acquired_on', '<', $date->toDateString())
            ->where(fn ($query) => $query->whereNull('disposed_on')->orWhereDate('disposed_on', '>=', $date->toDateString()))
            ->get();
        $add($journalAccounts->id(JournalAccountKey::FixedAsset), (float) $assets->sum(fn (SimAsset $asset) => (float) $asset->acquisition_cost));
        $add($journalAccounts->id(JournalAccountKey::AccumulatedDepreciation), -1 * (float) $assets->sum(fn (SimAsset $asset) => DepreciationSchedule::accumulatedThrough($asset, $date->subMonthNoOverflow())));

        $balanceSheet = SimAccount::query()->get()->filter(fn (SimAccount $account) => in_array($account->type->value, ['receivable', 'payable'], true))->pluck('id')->flip();
        foreach ($this->sources->all() as $source) {
            foreach ($source->documents(null, $date) as $document) {
                try {
                    $lines = $source->lines($document, $journalAccounts);
                } catch (BusinessRuleException) {
                    continue; // dokumen riwayat tanpa pemasangan akun: tidak ikut saldo awal
                }

                foreach ($lines as $line) {
                    if ($balanceSheet->has($line->accountId)) {
                        $add($line->accountId, $line->debit - $line->credit);
                    }
                }
            }
        }

        $add($journalAccounts->id(JournalAccountKey::Equity), -1 * round(array_sum($signed), 2));

        $lines = [];
        $codes = SimAccount::query()->pluck('code', 'id');
        uksort($signed, fn (int $a, int $b) => strcmp((string) $codes[$a], (string) $codes[$b]));
        foreach ($signed as $accountId => $amount) {
            if ($amount > 0) {
                $lines[] = JournalLineDraft::debit($accountId, $amount, null, 'Saldo awal');
            } elseif ($amount < 0) {
                $lines[] = JournalLineDraft::credit($accountId, -$amount, null, 'Saldo awal');
            }
        }

        $this->writer->assertBalanced($lines, 'Saldo awal');
        $this->writer->create([
            'journal_number' => $this->numbers->financeNumber($workspace, 'SA'),
            'journal_date' => $date->toDateString(),
            'period' => $date->format('Y-m'),
            'kind' => JournalKind::Opening,
            'status' => JournalStatus::Posted,
            'description' => "Saldo awal per {$date->translatedFormat('d M Y')} dari paket data (simulasi)",
            'posted_at' => now(),
        ], $lines);
    }

    /** Tanggal saldo awal: bawaan hari pertama bulan lalu (bulan lalu = periode buku pertama). */
    public static function openingDate(string $rule): CarbonImmutable
    {
        return match ($rule) {
            'current_month_start' => CarbonImmutable::now()->startOfMonth(),
            default => CarbonImmutable::now()->startOfMonth()->subMonthNoOverflow(),
        };
    }
}

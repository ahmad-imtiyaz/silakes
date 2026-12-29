<?php

namespace App\Actions\Simulation\Ledger;

use App\Actions\Simulation\Finance\FinanceRules;
use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimJournal;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\JournalLineDraft;
use App\Simulation\Ledger\JournalWriter;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan menyusun atau mengubah draf jurnal umum (penyesuaian / transaksi tanpa dokumen di aplikasi,
 * rancangan 20 bagian B). Draf belum bernomor; nomor JU- diberikan saat diajukan ke Pemberi Persetujuan.
 * Pusat biaya hanya disimpan untuk akun pendapatan & beban.
 */
class SaveGeneralJournal
{
    public function __construct(private SimContext $sim, private JournalWriter $writer) {}

    /**
     * @param  array{journal_date: ?string, description: ?string, support_note?: ?string, lines: array<int, array{account_id?: int|string|null, cost_center_id?: int|string|null, debit?: float|int|string|null, credit?: float|int|string|null, description?: ?string}>}  $data
     */
    public function handle(?SimJournal $journal, array $data): SimJournal
    {
        $this->sim->authorize(SimAbility::ManageJournals);

        if ($journal !== null) {
            $this->sim->assertInWorkspace($journal);

            if ($journal->kind !== JournalKind::General || $journal->status !== JournalStatus::Draft) {
                throw new BusinessRuleException("Jurnal {$journal->label()} sudah diajukan dan tidak bisa diubah.");
            }
        }

        $date = $this->date($data['journal_date'] ?? null);
        (new AccountingPeriods)->assertOpenDate($date);

        $description = FinanceRules::text($data['description'] ?? null);
        if ($description === null || mb_strlen($description) < 5) {
            throw new BusinessRuleException('Tulis keterangan jurnal (minimal 5 karakter), mis. "Pembayaran tagihan listrik bulan lalu".');
        }

        $support = FinanceRules::text($data['support_note'] ?? null);
        if ($support !== null && mb_strlen($support) > 255) {
            throw new BusinessRuleException('Keterangan dokumen pendukung terlalu panjang (maksimal 255 karakter).');
        }

        $lines = self::lines($data['lines'] ?? []);
        $this->writer->assertBalanced($lines, 'Jurnal umum');

        return DB::transaction(function () use ($journal, $date, $description, $support, $lines): SimJournal {
            $attributes = [
                'journal_date' => $date->toDateString(),
                'period' => $date->format('Y-m'),
                'description' => $description,
                'support_note' => $support,
            ];

            if ($journal === null) {
                $journal = $this->writer->create([
                    ...$attributes,
                    'kind' => JournalKind::General,
                    'status' => JournalStatus::Draft,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ], $lines);
            } else {
                $journal->update($attributes);
                $this->writer->replaceLines($journal, $lines);
            }

            $this->sim->activity->log('general_journal_saved', "Menyimpan draf jurnal umum: {$description}", $journal, [
                'amount' => (float) $journal->refresh()->total_debit,
                'date' => $date->toDateString(),
            ]);

            return $journal;
        });
    }

    /**
     * Baris isian → calon baris jurnal. Baris yang sepenuhnya kosong diabaikan.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<JournalLineDraft>
     */
    public static function lines(array $rows): array
    {
        $accounts = SimAccount::query()->get()->keyBy('id');
        $centers = SimCostCenter::query()->pluck('id')->flip();
        $lines = [];

        foreach (array_values($rows) as $index => $row) {
            $accountId = (int) ($row['account_id'] ?? 0);
            $debit = FinanceRules::money($row['debit'] ?? null);
            $credit = FinanceRules::money($row['credit'] ?? null);

            if ($accountId === 0 && $debit === 0.0 && $credit === 0.0) {
                continue;
            }

            $number = $index + 1;
            $account = $accounts->get($accountId)
                ?? throw new BusinessRuleException("Jurnal umum baris {$number}: pilih akunnya.");

            $centerId = (int) ($row['cost_center_id'] ?? 0);
            if ($centerId !== 0 && ! $centers->has($centerId)) {
                throw new BusinessRuleException("Jurnal umum baris {$number}: pusat biaya tidak ditemukan.");
            }

            $lines[] = new JournalLineDraft(
                $account->id,
                $debit,
                $credit,
                $centerId !== 0 && ! $account->type->isBalanceSheet() ? $centerId : null,
                FinanceRules::text(isset($row['description']) ? mb_strimwidth((string) $row['description'], 0, 255) : null),
            );
        }

        return $lines;
    }

    private function date(?string $value): CarbonImmutable
    {
        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', (string) $value);
        } catch (InvalidFormatException) {
            throw new BusinessRuleException('Isi tanggal jurnal.');
        }
    }
}

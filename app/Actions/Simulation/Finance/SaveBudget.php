<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\AccountType;
use App\Enums\BudgetStatus;
use App\Enums\FundingSource;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimBudget;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimFacility;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Unit Pemakai atau Bagian Keuangan menyusun usulan anggaran (dokumen Bu Arum: "Isi usulan per unit
 * dan periode, volume, harga satuan, sumber dana"). Hanya draf yang bisa diubah atau dihapus;
 * usulan yang sudah diajukan, disetujui, atau ditolak tetap seperti adanya (perubahan = usulan baru).
 */
class SaveBudget
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array{sim_cost_center_id: int|string, fiscal_year: int|string, notes?: ?string, lines: list<array{sim_account_id: int|string, description: string, volume: float|int|string, unit: string, unit_price: float|int|string, funding_source: string}>}  $data
     */
    public function handle(array $data, ?SimBudget $budget = null): SimBudget
    {
        $this->sim->authorize(SimAbility::ProposeBudget);

        if ($budget !== null) {
            $this->sim->assertInWorkspace($budget);
        }

        $center = SimCostCenter::query()->find((int) $data['sim_cost_center_id'])
            ?? throw new BusinessRuleException('Pilih pusat biaya yang diusulkan anggarannya.');

        if (! $center->is_active) {
            throw new BusinessRuleException("Pusat biaya {$center->name} tidak aktif.");
        }

        $year = (int) $data['fiscal_year'];
        $thisYear = (int) now()->year;

        if ($year < $thisYear - 1 || $year > $thisYear + 1) {
            throw new BusinessRuleException('Tahun anggaran harus antara '.($thisYear - 1).' dan '.($thisYear + 1).'.');
        }

        $rows = $this->lines($data['lines']);

        return DB::transaction(function () use ($budget, $center, $year, $rows, $data): SimBudget {
            $values = [
                'sim_cost_center_id' => $center->id,
                'fiscal_year' => $year,
                'notes' => FinanceRules::text($data['notes'] ?? null),
            ];

            if ($budget === null) {
                $budget = SimBudget::query()->create([
                    ...$values,
                    'sim_facility_id' => $center->serviceUnit->sim_facility_id ?? SimFacility::query()->value('id'),
                    'budget_number' => $this->sim->numbers->financeNumber($this->sim->workspace(), 'ANG'),
                    'status' => BudgetStatus::Draft,
                    'proposed_by' => auth()->id(),
                    'proposer_sim_role' => $this->sim->current->role()?->value,
                ]);
                $event = 'budget_created';
                $verb = 'Menyusun';
            } else {
                $budget = SimBudget::query()->lockForUpdate()->findOrFail($budget->id);

                if ($budget->status !== BudgetStatus::Draft) {
                    throw new BusinessRuleException("Usulan {$budget->budget_number} berstatus {$budget->status->label()} dan tidak bisa diubah lagi. Buat usulan baru bila perlu perubahan.");
                }

                $budget->update($values);
                $budget->lines()->delete();
                $event = 'budget_updated';
                $verb = 'Mengubah';
            }

            foreach ($rows as $row) {
                $budget->lines()->create($row);
            }

            $budget->load('lines');
            $this->sim->activity->log($event, "{$verb} usulan anggaran {$budget->budget_number} {$center->name} tahun {$year}", $budget, [
                'lines' => count($rows),
                'total' => $budget->total(),
            ]);

            return $budget;
        });
    }

    public function delete(SimBudget $budget): void
    {
        $this->sim->authorize(SimAbility::ProposeBudget);
        $this->sim->assertInWorkspace($budget);

        DB::transaction(function () use ($budget): void {
            $budget = SimBudget::query()->lockForUpdate()->findOrFail($budget->id);

            if ($budget->status !== BudgetStatus::Draft) {
                throw new BusinessRuleException("Hanya draf yang bisa dihapus. Usulan {$budget->budget_number} berstatus {$budget->status->label()}.");
            }

            $this->sim->activity->log('budget_deleted', "Menghapus draf usulan anggaran {$budget->budget_number}", $budget);
            $budget->lines()->delete();
            $budget->delete();
        });
    }

    /**
     * Baris usulan yang sudah diperiksa: jumlah = volume × harga satuan.
     *
     * @param  list<array{sim_account_id: int|string, description: string, volume: float|int|string, unit: string, unit_price: float|int|string, funding_source: string}>  $lines
     * @return list<array<string, mixed>>
     */
    private function lines(array $lines): array
    {
        $rows = [];

        foreach ($lines as $index => $line) {
            $no = $index + 1;
            $account = SimAccount::query()->find((int) $line['sim_account_id'])
                ?? throw new BusinessRuleException("Baris {$no}: pilih akun belanja.");

            if ($account->type !== AccountType::Expense) {
                throw new BusinessRuleException("Baris {$no}: anggaran memakai akun belanja/beban, bukan {$account->type->label()} ({$account->code}).");
            }

            $description = FinanceRules::text($line['description']) ?? throw new BusinessRuleException("Baris {$no}: tulis uraian belanja.");
            $unit = FinanceRules::text($line['unit']) ?? throw new BusinessRuleException("Baris {$no}: tulis satuan volume (mis. bulan, paket, rim).");
            $volume = round((float) $line['volume'], 2);
            $price = FinanceRules::money($line['unit_price']);
            $source = FundingSource::tryFrom($line['funding_source']) ?? throw new BusinessRuleException("Baris {$no}: pilih sumber dana.");

            if ($volume <= 0) {
                throw new BusinessRuleException("Baris {$no}: volume harus lebih dari 0.");
            }

            if ($price <= 0) {
                throw new BusinessRuleException("Baris {$no}: harga satuan harus lebih dari 0.");
            }

            $rows[] = [
                'sim_account_id' => $account->id,
                'description' => $description,
                'volume' => $volume,
                'unit' => $unit,
                'unit_price' => $price,
                'amount' => round($volume * $price, 2),
                'funding_source' => $source,
            ];
        }

        if ($rows === []) {
            throw new BusinessRuleException('Isi minimal satu baris usulan.');
        }

        return $rows;
    }
}

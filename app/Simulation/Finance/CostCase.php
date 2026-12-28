<?php

namespace App\Simulation\Finance;

use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimServiceType;
use App\Models\SimWorkspace;
use Carbon\CarbonImmutable;

/**
 * Kasus latihan lembar biaya dari paket data (payload `cost_case`), dengan kode yang sudah
 * dicocokkan ke data workspace. Periode "bulan lalu" dihitung dari saat data workspace dimuat.
 */
final readonly class CostCase
{
    /**
     * @param  list<array{account: ?SimAccount, description: string, amount: float}>  $direct
     * @param  list<array{account: ?SimAccount, description: string, amount: float, allocation_base: string, base_value: float, base_total: float}>  $shared
     */
    public function __construct(
        public ?SimServiceType $service,
        public ?SimCostCenter $center,
        public CarbonImmutable $period,
        public int $volume,
        public string $volumeNote,
        public array $direct,
        public array $shared,
    ) {}

    public static function for(SimWorkspace $workspace): ?self
    {
        $case = $workspace->datasetPayload()['cost_case'] ?? null;

        if (! is_array($case)) {
            return null;
        }

        $account = fn (mixed $code): ?SimAccount => SimAccount::withTrashed()->where('code', (string) $code)->first();
        $base = CarbonImmutable::instance($workspace->seeded_at ?? now())->startOfMonth();

        $direct = [];
        foreach ((array) ($case['direct'] ?? []) as $line) {
            $direct[] = ['account' => $account($line['account'] ?? ''), 'description' => (string) ($line['description'] ?? ''), 'amount' => (float) ($line['amount'] ?? 0)];
        }

        $shared = [];
        foreach ((array) ($case['shared'] ?? []) as $line) {
            $shared[] = [
                'account' => $account($line['account'] ?? ''),
                'description' => (string) ($line['description'] ?? ''),
                'amount' => (float) ($line['amount'] ?? 0),
                'allocation_base' => (string) ($line['allocation_base'] ?? ''),
                'base_value' => (float) ($line['base_value'] ?? 0),
                'base_total' => (float) ($line['base_total'] ?? 0),
            ];
        }

        return new self(
            SimServiceType::query()->where('code', (string) ($case['service'] ?? ''))->first(),
            SimCostCenter::withTrashed()->where('code', (string) ($case['cost_center'] ?? ''))->first(),
            ($case['period'] ?? 'previous_month') === 'previous_month' ? $base->subMonth() : $base,
            (int) ($case['volume'] ?? 0),
            (string) ($case['volume_note'] ?? ''),
            $direct,
            $shared,
        );
    }

    /**
     * Isian formulir lembar biaya persis seperti kasus (dipakai tombol "Susun dari kasus latihan").
     *
     * @return list<array{kind: string, source: string, sim_account_id: string, description: string, amount: string, allocation_base: string, base_value: string, base_total: string}>
     */
    public function formLines(): array
    {
        $lines = [];
        foreach ($this->direct as $line) {
            $lines[] = ['kind' => 'direct', 'source' => 'manual', 'sim_account_id' => (string) ($line['account']->id ?? ''), 'description' => $line['description'],
                'amount' => (string) $line['amount'], 'allocation_base' => '', 'base_value' => '', 'base_total' => ''];
        }
        foreach ($this->shared as $line) {
            $lines[] = ['kind' => 'shared', 'source' => 'manual', 'sim_account_id' => (string) ($line['account']->id ?? ''), 'description' => $line['description'],
                'amount' => (string) $line['amount'], 'allocation_base' => $line['allocation_base'], 'base_value' => (string) $line['base_value'], 'base_total' => (string) $line['base_total']];
        }

        return $lines;
    }
}

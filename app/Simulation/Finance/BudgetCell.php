<?php

namespace App\Simulation\Finance;

/**
 * Penampung sementara saat BudgetReport menjumlahkan satu pasangan pusat biaya × akun.
 */
final class BudgetCell
{
    public float $ceiling = 0.0;

    public float $commitment = 0.0;

    public float $realization = 0.0;

    /** @var array<string, true> */
    public array $budgets = [];

    /** @var array<string, true> */
    public array $orders = [];

    /** @var array<string, true> */
    public array $payments = [];

    public function __construct(public readonly ?int $costCenterId, public readonly ?int $accountId) {}
}

<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\AccountType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Simulation\SimContext;

/**
 * Bagian Keuangan menambah atau mengubah akun (dokumen Bu Arum: "Catat kode akun ...").
 */
class SaveAccount
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array{code: string, name: string, type: string, is_active?: bool}  $data
     */
    public function handle(array $data, ?SimAccount $account = null): SimAccount
    {
        $this->sim->authorize(SimAbility::ManageFinanceSetup);

        if ($account !== null) {
            $this->sim->assertInWorkspace($account);
        }

        $code = trim($data['code']);
        $name = trim($data['name']);
        $type = AccountType::tryFrom($data['type']) ?? throw new BusinessRuleException('Pilih jenis akun.');

        if ($code === '' || $name === '') {
            throw new BusinessRuleException('Kode dan nama akun wajib diisi.');
        }

        $taken = SimAccount::withTrashed()->where('code', $code)
            ->when($account, fn ($q) => $q->whereKeyNot($account?->id))
            ->exists();

        if ($taken) {
            throw new BusinessRuleException("Kode akun {$code} sudah dipakai.");
        }

        if ($account !== null && $account->type !== $type && $this->isUsed($account)) {
            throw new BusinessRuleException("Akun {$account->code} sudah dipakai, jadi jenisnya tidak bisa diganti. Buat akun baru bila perlu.");
        }

        $values = ['code' => $code, 'name' => $name, 'type' => $type, 'is_active' => (bool) ($data['is_active'] ?? true)];

        if ($account === null) {
            $account = SimAccount::query()->create($values);
            $this->sim->activity->log('account_created', "Menambah akun {$code} {$name}", $account);
        } else {
            $account->update($values);
            $this->sim->activity->log('account_updated', "Mengubah akun {$code} {$name}", $account);
        }

        return $account;
    }

    private function isUsed(SimAccount $account): bool
    {
        return $account->serviceTypes()->exists() || $account->items()->exists() || $account->budgetLines()->exists();
    }
}

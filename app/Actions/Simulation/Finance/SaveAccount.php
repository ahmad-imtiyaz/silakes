<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\AccountType;
use App\Enums\BalanceSide;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimJournalLine;
use App\Simulation\SimContext;

/**
 * Bagian Keuangan menambah atau mengubah akun (dokumen Bu Arum: "Catat kode akun ...").
 */
class SaveAccount
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array{code: string, name: string, type: string, is_active?: bool, normal_balance?: ?string}  $data  normal_balance kosong = sesuai jenis akun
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

        // Saldo normal hanya disimpan bila berbeda dari bawaan jenis akun (mis. akumulasi penyusutan = kredit).
        // Bila isian tidak dikirim, saldo normal yang sudah ada dipertahankan.
        if (array_key_exists('normal_balance', $data)) {
            $side = BalanceSide::tryFrom((string) $data['normal_balance']);
            $values['normal_balance'] = $side !== null && $side !== $type->normalBalance() ? $side : null;
        }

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
        return $account->serviceTypes()->exists() || $account->items()->exists() || $account->budgetLines()->exists()
            || SimJournalLine::query()->where('sim_account_id', $account->id)->exists();
    }
}

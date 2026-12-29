<?php

namespace App\Simulation\Ledger;

use App\Enums\JournalAccountKey;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimJournalMapping;

/**
 * Akun hasil pemetaan jurnal workspace aktif (rancangan 20 bagian A), dibaca sekali per pemakaian.
 * Akun yang belum dipetakan atau sudah dihapus/nonaktif menghentikan usulan dengan pesan yang jelas.
 */
final class JournalAccounts
{
    /** @var array<string, SimAccount>|null */
    private ?array $accounts = null;

    public function account(JournalAccountKey $key): SimAccount
    {
        $this->accounts ??= SimJournalMapping::query()->with('account')->get()
            ->filter(fn (SimJournalMapping $mapping) => $mapping->account !== null)
            ->mapWithKeys(fn (SimJournalMapping $mapping) => [$mapping->key->value => $mapping->account])
            ->all();

        $account = $this->accounts[$key->value] ?? null;

        if ($account === null || $account->trashed() || ! $account->is_active) {
            throw new BusinessRuleException("Pemetaan akun jurnal \"{$key->label()}\" belum diisi atau akunnya tidak aktif. Atur di menu Akun, Pusat Biaya & Tarif, tab Pemetaan jurnal.");
        }

        return $account;
    }

    public function id(JournalAccountKey $key): int
    {
        return $this->account($key)->id;
    }

    /** Ada pemetaan sama sekali (paket lama tanpa jurnal tidak punya). */
    public static function configured(): bool
    {
        return SimJournalMapping::query()->exists();
    }
}

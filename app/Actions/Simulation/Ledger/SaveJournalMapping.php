<?php

namespace App\Actions\Simulation\Ledger;

use App\Enums\JournalAccountKey;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimJournalMapping;
use App\Simulation\SimContext;

/**
 * Bagian Keuangan mengubah pemetaan akun jurnal (rancangan 20 bagian A). Akun harus aktif dan berjenis sesuai
 * kunci (mis. Bank harus akun kas & bank). Perubahan hanya berlaku untuk usulan jurnal berikutnya.
 */
class SaveJournalMapping
{
    public function __construct(private SimContext $sim) {}

    public function handle(JournalAccountKey $key, SimAccount $account): SimJournalMapping
    {
        $this->sim->authorize(SimAbility::ManageJournals);
        $this->sim->assertInWorkspace($account);

        if ($account->trashed() || ! $account->is_active) {
            throw new BusinessRuleException("Akun {$account->label()} tidak aktif.");
        }

        if ($account->type !== $key->accountType()) {
            throw new BusinessRuleException("{$key->label()} harus memakai akun berjenis {$key->accountType()->label()}, bukan {$account->type->label()}.");
        }

        $mapping = SimJournalMapping::query()->with('account')->firstOrNew(['key' => $key->value]);
        $before = $mapping->account?->code;
        $mapping->sim_account_id = $account->id;
        $mapping->save();

        $this->sim->activity->log('journal_mapping_changed', "Mengubah pemetaan akun jurnal {$key->label()} menjadi {$account->label()}", $mapping, [
            'key' => $key->value,
            'before' => $before,
            'after' => $account->code,
        ]);

        return $mapping;
    }
}

<?php

namespace App\Actions\Simulation\Ledger;

use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimJournal;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Menghapus usulan jurnal yang belum diposting (mis. setelah pemetaan akun diperbaiki, usulkan ulang).
 * Dokumen sumbernya kembali ke daftar "belum dijurnal".
 */
class DeleteJournalProposals
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): int
    {
        $this->sim->authorize(SimAbility::ManageJournals);

        return DB::transaction(function () use ($ids): int {
            $journals = SimJournal::query()->whereIn('id', $ids)->where('status', JournalStatus::Proposed->value)->lockForUpdate()->get();

            if ($journals->isEmpty()) {
                throw new BusinessRuleException('Pilih usulan jurnal yang belum diposting.');
            }

            $numbers = $journals->pluck('source_number')->all();
            SimJournal::query()->whereIn('id', $journals->pluck('id'))->delete();

            $this->sim->activity->log('journal_proposals_deleted', 'Menghapus '.count($numbers).' usulan jurnal', null, ['documents' => $numbers]);

            return count($numbers);
        });
    }
}

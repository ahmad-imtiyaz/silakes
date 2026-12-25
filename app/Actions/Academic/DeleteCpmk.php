<?php

namespace App\Actions\Academic;

use App\Exceptions\BusinessRuleException;
use App\Models\Cpmk;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus CPMK yang belum ditautkan ke skenario mana pun.
 */
class DeleteCpmk
{
    public function handle(Cpmk $cpmk, User $by): void
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        $used = $cpmk->scenarios()->withTrashed()->count();
        if ($used > 0) {
            throw new BusinessRuleException("{$cpmk->code} sudah ditautkan ke {$used} skenario, jadi tidak bisa dihapus. Ubah rumusannya bila perlu.");
        }

        $cpmk->loadMissing('course');
        activity('app')->event('cpmk_deleted')->causedBy($by)->performedOn($cpmk->course)->log("CPMK dihapus: {$cpmk->course->code} {$cpmk->code}");

        $cpmk->delete();
    }
}

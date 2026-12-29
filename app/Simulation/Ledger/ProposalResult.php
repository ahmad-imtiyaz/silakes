<?php

namespace App\Simulation\Ledger;

use App\Models\Simulation\SimJournal;

/**
 * Hasil "Usulkan jurnal": usulan yang terbentuk dan dokumen yang belum bisa diusulkan beserta sebabnya.
 */
final readonly class ProposalResult
{
    /**
     * @param  list<SimJournal>  $created
     * @param  list<string>  $problems
     */
    public function __construct(public array $created, public array $problems) {}
}

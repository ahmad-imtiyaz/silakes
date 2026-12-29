<?php

namespace App\Simulation\Claims;

use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimVisit;

/**
 * Kunjungan yang siap dimasukkan ke berkas klaim: tagihannya, bagian penjamin bersih, dan (untuk berkas susulan)
 * baris klaim pending sebelumnya.
 */
final readonly class ReadyClaimVisit
{
    public function __construct(
        public SimVisit $visit,
        public SimBill $bill,
        public float $guarantorShare,
        public ?SimClaimItem $previous = null,
    ) {}
}

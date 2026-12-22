<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\QueueStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQueueTicket;
use App\Simulation\SimContext;

/**
 * Melewati nomor antrean yang dipanggil tetapi pasiennya tidak ada. Bisa dipanggil ulang.
 */
class SkipQueueTicket
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimQueueTicket $ticket): SimQueueTicket
    {
        $this->sim->authorize(SimAbility::ServeVisit);
        $this->sim->assertInWorkspace($ticket);

        if ($ticket->status !== QueueStatus::Called) {
            throw new BusinessRuleException('Hanya nomor yang sedang dipanggil yang bisa dilewati.');
        }

        $ticket->update(['status' => QueueStatus::Skipped]);

        return $ticket;
    }
}

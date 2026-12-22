<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\QueueStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimQueueTicket;
use App\Simulation\SimContext;

/**
 * Memanggil nomor antrean (termasuk memanggil ulang nomor yang tadi dilewati).
 * Waktu panggil pertama dicatat di kunjungan untuk menghitung waktu tunggu (U-03).
 */
class CallQueueTicket
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimQueueTicket $ticket): SimQueueTicket
    {
        $this->sim->authorize(SimAbility::ServeVisit);
        $this->sim->assertInWorkspace($ticket);

        if (! in_array($ticket->status, [QueueStatus::Waiting, QueueStatus::Called, QueueStatus::Skipped], true)) {
            throw new BusinessRuleException("Antrean nomor {$ticket->number} sudah selesai dilayani.");
        }

        $ticket->update(['status' => QueueStatus::Called]);

        if ($ticket->visit->called_at === null) {
            $ticket->visit->update(['called_at' => now()]);
        }

        return $ticket;
    }
}

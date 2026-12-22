<?php

namespace App\Actions\Simulation\Registration;

use App\Enums\QueueStatus;
use App\Enums\SimAbility;
use App\Enums\VisitServiceStatus;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimVisit;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Membatalkan kunjungan yang belum dilayani (mis. salah daftar). Wajib beralasan dan tercatat.
 * Data tidak dihapus: statusnya "batal" dan layanannya ikut dibatalkan.
 */
class CancelVisit
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimVisit $visit, string $reason): SimVisit
    {
        $this->sim->authorize(SimAbility::RegisterVisit);
        $this->sim->assertInWorkspace($visit);

        if (! in_array($visit->status, [VisitStatus::Registered, VisitStatus::Waiting], true)) {
            throw new BusinessRuleException('Kunjungan yang sudah dilayani, selesai, atau batal tidak bisa dibatalkan.');
        }

        if (trim($reason) === '') {
            throw new BusinessRuleException('Alasan pembatalan wajib diisi.');
        }

        if ($visit->bill()->exists()) {
            throw new BusinessRuleException('Kunjungan ini sudah memiliki tagihan. Batalkan tagihannya lewat kasir terlebih dulu.');
        }

        DB::transaction(function () use ($visit, $reason) {
            $visit->update(['status' => VisitStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => trim($reason)]);
            $visit->services()->update(['status' => VisitServiceStatus::Cancelled->value]);
            $visit->queueTickets()->where('status', '!=', QueueStatus::Done->value)->update(['status' => QueueStatus::Skipped->value]);

            $this->sim->activity->log('visit_cancelled', "Kunjungan {$visit->visit_number} dibatalkan", $visit, reason: trim($reason));
        });

        return $visit;
    }
}

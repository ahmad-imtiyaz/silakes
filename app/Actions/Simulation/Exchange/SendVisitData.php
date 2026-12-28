<?php

namespace App\Actions\Simulation\Exchange;

use App\Enums\ExchangeType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimVisit;
use App\Simulation\Exchange\ExchangeReceiver;
use App\Simulation\Exchange\VisitMessageMapper;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Operator Data mengirim data satu kunjungan selesai ke penerima tiruan (dokumen Bu Arum:
 * "status kirim atau gagal. Gunakan respons tiruan"). Setiap percobaan dicatat di log beserta
 * salinan pesan dan respons; kunjungan yang sudah terkirim tidak dikirim lagi.
 */
class SendVisitData
{
    public function __construct(private SimContext $sim, private VisitMessageMapper $mapper, private ExchangeReceiver $receiver) {}

    public function handle(SimVisit $visit): SimExchangeLog
    {
        $this->sim->authorize(SimAbility::ExchangeData);
        $this->sim->assertInWorkspace($visit);

        return DB::transaction(function () use ($visit): SimExchangeLog {
            // Kunci baris kunjungan agar dua klik bersamaan tidak mengirim dua kali.
            $visit = SimVisit::query()->lockForUpdate()->findOrFail($visit->id);

            if (! VisitMessageMapper::sendable($visit)) {
                throw new BusinessRuleException("Kunjungan {$visit->visit_number} berstatus {$visit->status->label()}. Hanya kunjungan berstatus Selesai yang bisa dikirim.");
            }

            if ($sent = SimExchangeLog::sentFor($visit)) {
                $id = $sent->response['parts']['encounter']['id'] ?? '–';
                throw new BusinessRuleException("Kunjungan {$visit->visit_number} sudah terkirim (ID tiruan {$id}). Pengiriman pembaruan tidak termasuk demo ini.");
            }

            $message = $this->mapper->map($visit)->message;
            $result = $this->receiver->receiveVisitBundle($message);

            $log = SimExchangeLog::query()->create([
                'sim_facility_id' => $visit->sim_facility_id,
                'type' => ExchangeType::VisitBundle,
                'sim_visit_id' => $visit->id,
                'sim_patient_id' => $visit->sim_patient_id,
                'reference' => $visit->visit_number,
                'status' => $result->status,
                'summary' => $result->summary,
                'request' => $message,
                'response' => $result->response,
                'sent_by' => auth()->id(),
                'sim_role' => $this->sim->current->role()?->value,
            ]);

            $this->sim->activity->log(
                event: $log->succeeded() ? 'exchange_sent' : 'exchange_failed',
                description: "Data kunjungan {$visit->visit_number} dikirim ke penerima tiruan: {$result->summary}",
                subject: $log,
                properties: ['visit_number' => $visit->visit_number, 'status' => $result->status->value],
            );

            return $log;
        });
    }
}

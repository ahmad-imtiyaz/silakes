<?php

namespace App\Actions\Simulation\Exchange;

use App\Enums\ExchangeType;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPatient;
use App\Simulation\Exchange\ExchangeReceiver;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Loket mengecek kepesertaan JKN tiruan pasien sebelum mendaftarkan kunjungan.
 * Tambahan di luar teks Bu Arum (docs/erd/10-u03-pertukaran-data.md): membuat jebakan
 * "kepesertaan tidak aktif" di paket data terlihat. Hasilnya hanya peringatan; pendaftaran
 * tidak diblokir, supaya mahasiswa sendiri yang memutuskan langkah sesuai SOP.
 */
class CheckJknEligibility
{
    public function __construct(private SimContext $sim, private ExchangeReceiver $receiver) {}

    public function handle(SimPatient $patient): SimExchangeLog
    {
        $this->sim->authorize(SimAbility::RegisterVisit);
        $this->sim->assertInWorkspace($patient);

        $card = trim((string) $patient->jkn_number);
        if ($card === '') {
            throw new BusinessRuleException("No. kartu JKN pasien {$patient->rm_number} belum diisi, jadi kepesertaan tidak bisa dicek.");
        }

        $result = $this->receiver->checkEligibility($card);

        return DB::transaction(function () use ($patient, $card, $result): SimExchangeLog {
            $log = SimExchangeLog::query()->create([
                'sim_facility_id' => SimFacility::query()->orderBy('id')->value('id'),
                'type' => ExchangeType::Eligibility,
                'sim_patient_id' => $patient->id,
                'reference' => $card,
                'status' => $result->status,
                'summary' => $result->summary,
                'request' => ['card_number' => $card, 'rm_number' => $patient->rm_number],
                'response' => $result->response,
                'sent_by' => auth()->id(),
                'sim_role' => $this->sim->current->role()?->value,
            ]);

            $this->sim->activity->log(
                event: 'eligibility_checked',
                description: "Kepesertaan JKN (tiruan) pasien {$patient->rm_number} dicek: {$result->summary}",
                subject: $log,
                properties: ['rm_number' => $patient->rm_number, 'active' => $result->response['active'] ?? null],
            );

            return $log;
        });
    }
}

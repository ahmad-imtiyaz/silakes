<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\TemperatureExcursionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pemberi Persetujuan memverifikasi tindak lanjut penyimpangan suhu: setujui (terverifikasi) atau kembalikan
 * dengan alasan (kembali terbuka, petugas menindaklanjuti ulang).
 */
class VerifyTemperatureExcursion
{
    public function __construct(private SimContext $sim) {}

    public function approve(SimTemperatureExcursion $excursion, ?string $note = null): SimTemperatureExcursion
    {
        return $this->decide($excursion, true, LogisticsRules::text($note));
    }

    public function return(SimTemperatureExcursion $excursion, string $reason): SimTemperatureExcursion
    {
        $reason = LogisticsRules::text($reason);

        if ($reason === null || mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan tindak lanjut dikembalikan (minimal 5 karakter).');
        }

        return $this->decide($excursion, false, $reason);
    }

    private function decide(SimTemperatureExcursion $excursion, bool $approved, ?string $note): SimTemperatureExcursion
    {
        $this->sim->authorize(SimAbility::ApproveLogistics);
        $this->sim->assertInWorkspace($excursion);

        return DB::transaction(function () use ($excursion, $approved, $note): SimTemperatureExcursion {
            $excursion = SimTemperatureExcursion::query()->with('point')->lockForUpdate()->findOrFail($excursion->id);

            if ($excursion->status !== TemperatureExcursionStatus::Handled) {
                throw new BusinessRuleException("Penyimpangan {$excursion->excursion_number} berstatus {$excursion->status->label()}; hanya yang sudah ditindaklanjuti yang bisa diverifikasi.");
            }

            $excursion->update($approved
                ? ['status' => TemperatureExcursionStatus::Verified, 'verified_at' => now(), 'verified_by' => auth()->id(), 'verification_note' => $note]
                : ['status' => TemperatureExcursionStatus::Open, 'verified_at' => null, 'verified_by' => null, 'verification_note' => $note]);

            $this->sim->activity->log($approved ? 'temperature_excursion_verified' : 'temperature_excursion_returned',
                ($approved ? 'Memverifikasi' : 'Mengembalikan')." tindak lanjut penyimpangan suhu {$excursion->excursion_number} ({$excursion->point->name})", $excursion, [], $note);

            return $excursion;
        });
    }
}

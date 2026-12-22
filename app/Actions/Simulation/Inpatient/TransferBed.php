<?php

namespace App\Actions\Simulation\Inpatient;

use App\Enums\BedStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimBedOccupancy;
use App\Simulation\SimContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Pindah tempat tidur: tutup hunian lama dan buka hunian baru dalam satu transaksi.
 * Tempat tidur lama berstatus "dibersihkan" sampai ditandai siap.
 */
class TransferBed
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimAdmission $admission, SimBed $newBed, string $reason): SimBedOccupancy
    {
        $this->sim->authorize(SimAbility::ManageAdmission);
        $this->sim->assertInWorkspace($admission, $newBed);

        if ($admission->discharged_at !== null) {
            throw new BusinessRuleException('Pasien sudah pulang, tempat tidur tidak bisa dipindah.');
        }

        if (trim($reason) === '') {
            throw new BusinessRuleException('Alasan pindah tempat tidur wajib diisi.');
        }

        // Selalu baca dari database: objek admisi bisa membawa data hunian lama.
        $current = $admission->activeOccupancy()->first() ?? throw new BusinessRuleException('Pasien belum menempati tempat tidur.');

        if ($current->sim_bed_id === $newBed->id) {
            throw new BusinessRuleException('Tempat tidur tujuan sama dengan tempat tidur saat ini.');
        }

        AdmitPatient::ensureBedAvailableFor($newBed);

        try {
            return DB::transaction(function () use ($admission, $current, $newBed, $reason) {
                $now = now();
                $oldBed = $current->bed;

                $current->update(['to_at' => $now]);
                $oldBed->update(['status' => BedStatus::Cleaning]);

                $occupancy = SimBedOccupancy::query()->create([
                    'sim_admission_id' => $admission->id,
                    'sim_bed_id' => $newBed->id,
                    'from_at' => $now,
                    'move_reason' => trim($reason),
                ]);

                $newBed->update(['status' => BedStatus::Occupied]);

                $this->sim->activity->log('bed_transferred', "Pasien pindah dari {$oldBed->code} ke {$newBed->code}", $admission, [
                    'from_bed' => $oldBed->code,
                    'to_bed' => $newBed->code,
                ], trim($reason));

                return $occupancy;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException("Tempat tidur {$newBed->code} baru saja terisi pasien lain. Pilih tempat tidur lain.");
        }
    }
}

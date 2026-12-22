<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimRecordLoan;
use App\Simulation\SimContext;

/**
 * Berkas kembali ke rak: tracer dicabut dan keterlambatan (bila ada) ikut tercatat.
 */
class ReturnRecordFile
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimRecordLoan $loan): SimRecordLoan
    {
        $this->sim->authorize(SimAbility::ManageRecordFiles);
        $this->sim->assertInWorkspace($loan);

        if ($loan->returned_at !== null) {
            throw new BusinessRuleException('Berkas ini sudah dikembalikan.');
        }

        $late = $loan->isOverdue();
        $loan->update(['returned_at' => now()]);

        $file = $loan->recordFile;
        $file->update(['last_activity_at' => now()]);

        $this->sim->activity->log('record_file_returned', "Berkas {$file->patient->rm_number} kembali ke rak".($late ? ' (terlambat)' : ''), $file, [
            'late' => $late,
        ]);

        return $loan;
    }
}

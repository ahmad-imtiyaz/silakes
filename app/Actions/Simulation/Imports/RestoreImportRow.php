<?php

namespace App\Actions\Simulation\Imports;

use App\Enums\ImportRowStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimImportRow;
use App\Simulation\Imports\ImportChecker;
use App\Simulation\SimContext;

/**
 * Mengembalikan baris yang dibuang; statusnya diperiksa ulang seperti baris lain.
 */
class RestoreImportRow
{
    public function __construct(private SimContext $sim, private ImportChecker $checker) {}

    public function handle(SimImportRow $row): SimImportRow
    {
        $this->sim->authorize(SimAbility::ImportData);
        $this->sim->assertInWorkspace($row);

        $import = $row->import()->firstOrFail();
        $import->ensureEditable();

        if ($row->status !== ImportRowStatus::Excluded) {
            throw new BusinessRuleException("Baris {$row->row_number} tidak sedang dibuang.");
        }

        // Status sementara; ImportChecker menurunkan status sebenarnya (diterima/gagal/dikoreksi).
        $row->update(['status' => ImportRowStatus::Accepted, 'exclusion_note' => null]);
        $this->checker->check($import);
        $row->refresh();

        $this->sim->activity->log(
            event: 'import_row_restored',
            description: "Baris {$row->row_number} impor {$import->import_number} dikembalikan ({$row->status->label()})",
            subject: $row,
            properties: ['import_number' => $import->import_number, 'row_number' => $row->row_number, 'status' => $row->status->value],
        );

        return $row;
    }
}

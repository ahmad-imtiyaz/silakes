<?php

namespace App\Actions\Simulation\Imports;

use App\Enums\ImportRowStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimImportRow;
use App\Simulation\Imports\ImportChecker;
use App\Simulation\SimContext;

/**
 * Menyisihkan satu baris dari impor (mis. baris dobel yang tidak bisa dikoreksi). Baris tetap
 * tersimpan dan bisa dikembalikan; alasan wajib.
 */
class ExcludeImportRow
{
    public function __construct(private SimContext $sim, private ImportChecker $checker) {}

    public function handle(SimImportRow $row, string $reason): SimImportRow
    {
        $this->sim->authorize(SimAbility::ImportData);
        $this->sim->assertInWorkspace($row);

        $import = $row->import()->firstOrFail();
        $import->ensureEditable();

        if ($row->status === ImportRowStatus::Excluded) {
            throw new BusinessRuleException("Baris {$row->row_number} sudah dibuang.");
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessRuleException('Alasan membuang baris wajib diisi.');
        }
        if (mb_strlen($reason) > CorrectImportRow::REASON_MAX) {
            throw new BusinessRuleException('Alasan paling banyak '.CorrectImportRow::REASON_MAX.' karakter.');
        }

        $row->update(['status' => ImportRowStatus::Excluded, 'exclusion_note' => $reason]);
        $this->checker->check($import);

        $this->sim->activity->log(
            event: 'import_row_excluded',
            description: "Baris {$row->row_number} impor {$import->import_number} dibuang",
            subject: $row,
            properties: ['import_number' => $import->import_number, 'row_number' => $row->row_number],
            reason: $reason,
        );

        return $row->refresh();
    }
}

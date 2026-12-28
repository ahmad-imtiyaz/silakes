<?php

namespace App\Actions\Simulation\Imports;

use App\Enums\ImportRowStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimImportRow;
use App\Simulation\Imports\ImportChecker;
use App\Simulation\SimContext;

/**
 * Operator Data mengoreksi isi satu baris (dokumen Bu Arum: "simpan hasil koreksi"). Isi asli
 * tetap disimpan; alasan wajib dan tercatat di jejak aktivitas beserta isi sebelum dan sesudah.
 */
class CorrectImportRow
{
    public const REASON_MAX = 500;

    public function __construct(private SimContext $sim, private ImportChecker $checker) {}

    /**
     * @param  array<string, mixed>  $values  kolom => isi baru (kolom di luar templat diabaikan)
     */
    public function handle(SimImportRow $row, array $values, string $reason): SimImportRow
    {
        $this->sim->authorize(SimAbility::ImportData);
        $this->sim->assertInWorkspace($row);

        $import = $row->import()->firstOrFail();
        $import->ensureEditable();

        if ($row->status === ImportRowStatus::Excluded) {
            throw new BusinessRuleException("Baris {$row->row_number} sedang dibuang. Kembalikan dulu sebelum dikoreksi.");
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessRuleException('Alasan koreksi wajib diisi.');
        }
        if (mb_strlen($reason) > self::REASON_MAX) {
            throw new BusinessRuleException('Alasan koreksi paling banyak '.self::REASON_MAX.' karakter.');
        }

        $before = $row->data;
        $after = $before;
        foreach ($import->template->definition()->columns() as $column) {
            if (array_key_exists($column->key, $values)) {
                $after[$column->key] = trim(is_scalar($values[$column->key]) ? (string) $values[$column->key] : '');
            }
        }

        $changed = array_keys(array_diff_assoc($after, $before));
        if ($changed === []) {
            throw new BusinessRuleException('Tidak ada isi yang berubah.');
        }

        $row->update([
            'data' => $after,
            'corrected_by' => auth()->id(),
            'corrected_at' => now(),
            'correction_note' => $reason,
        ]);

        $this->checker->check($import);
        $row->refresh();

        $this->sim->activity->log(
            event: 'import_row_corrected',
            description: "Baris {$row->row_number} impor {$import->import_number} dikoreksi ({$row->status->label()})",
            subject: $row,
            properties: [
                'import_number' => $import->import_number,
                'row_number' => $row->row_number,
                'before' => array_intersect_key($before, array_flip($changed)),
                'after' => array_intersect_key($after, array_flip($changed)),
                'status' => $row->status->value,
            ],
            reason: $reason,
        );

        return $row;
    }
}

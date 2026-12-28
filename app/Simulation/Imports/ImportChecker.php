<?php

namespace App\Simulation\Imports;

use App\Enums\ImportErrorKind;
use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Models\Simulation\SimImport;
use App\Models\Simulation\SimImportRow;
use Illuminate\Database\Eloquent\Builder;

/**
 * Memeriksa ulang SEMUA baris satu impor dan menurunkan status tiap baris. Dipanggil setelah
 * unggah, koreksi, buang/kembalikan, periksa ulang, dan sebelum finalisasi, karena pengenal
 * ganda bergantung pada baris lain dan Data Induk/Indeks Pasien bisa berubah.
 *
 * Status baris: dibuang tetap dibuang; ada kesalahan → gagal; isi berbeda dari aslinya →
 * dikoreksi; sisanya → diterima. Bekerja di dalam workspace aktif.
 */
final class ImportChecker
{
    public function check(SimImport $import): void
    {
        $definition = $import->template->definition();
        $context = new ImportCheckContext($import->period_start, $import->period_end, $definition->lookups());
        $label = collect($definition->columns())->firstWhere('key', $definition->identifierKey())->label ?? 'Pengenal';
        $taken = $this->identifiersInOtherFinalImports($import, $definition);
        $seen = [];

        foreach ($import->rows()->orderBy('row_number')->get() as $row) {
            $errors = $definition->validate($row->data, $context);
            $raw = trim($row->data[$definition->identifierKey()] ?? '');
            $identifier = mb_strtoupper($raw);

            if ($row->status !== ImportRowStatus::Excluded && $identifier !== '') {
                if (isset($seen[$identifier])) {
                    $errors[] = ['column' => $definition->identifierKey(), 'kind' => ImportErrorKind::Duplicate->value, 'message' => "{$label} {$raw} sama dengan baris {$seen[$identifier]}."];
                } else {
                    $seen[$identifier] = $row->row_number;
                }

                if (isset($taken[$identifier])) {
                    $errors[] = ['column' => $definition->identifierKey(), 'kind' => ImportErrorKind::Duplicate->value, 'message' => "{$label} {$raw} sudah ada di impor {$taken[$identifier]} (final)."];
                }
            }

            $row->errors = $errors === [] ? null : $errors;
            $row->status = match (true) {
                $row->status === ImportRowStatus::Excluded => ImportRowStatus::Excluded,
                $errors !== [] => ImportRowStatus::Rejected,
                $row->data != $row->original_data => ImportRowStatus::Corrected,
                default => ImportRowStatus::Accepted,
            };

            if ($row->isDirty()) {
                $row->save();
            }
        }
    }

    /**
     * Pengenal yang sudah dipakai baris diterima/dikoreksi di impor final lain dengan templat sama.
     *
     * @return array<string, string> PENGENAL => nomor impor
     */
    private function identifiersInOtherFinalImports(SimImport $import, ImportTemplateDefinition $definition): array
    {
        $taken = [];

        $rows = SimImportRow::query()
            ->whereIn('status', ImportRowStatus::usableValues())
            ->whereHas('import', fn (Builder $q) => $q->where('template', $import->template->value)->where('status', ImportStatus::Final->value)->whereKeyNot($import->id))
            ->with('import:id,import_number')
            ->get(['id', 'sim_import_id', 'data']);

        foreach ($rows as $row) {
            $identifier = mb_strtoupper(trim($row->data[$definition->identifierKey()] ?? ''));

            if ($identifier !== '' && $row->import !== null) {
                $taken[$identifier] ??= $row->import->import_number;
            }
        }

        return $taken;
    }
}

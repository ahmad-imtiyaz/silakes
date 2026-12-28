<?php

namespace App\Models\Simulation;

use App\Enums\ImportRowStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use App\Simulation\Imports\ImportTemplateDefinition;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris berkas impor. row_number = nomor baris di Excel/CSV, agar kesalahan bisa ditelusuri.
 * original_data tidak pernah diubah; data berisi isi terkini setelah koreksi.
 *
 * @phpstan-import-type ImportError from ImportTemplateDefinition
 *
 * @property array<string, string> $original_data
 * @property array<string, string> $data
 * @property list<ImportError>|null $errors
 * @property list<ImportError>|null $initial_errors
 */
#[Fillable(['sim_workspace_id', 'sim_import_id', 'row_number', 'original_data', 'data', 'errors', 'initial_errors', 'status', 'corrected_by', 'corrected_at', 'correction_note', 'exclusion_note'])]
class SimImportRow extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_data' => 'array',
            'data' => 'array',
            'errors' => 'array',
            'initial_errors' => 'array',
            'status' => ImportRowStatus::class,
            'corrected_at' => 'datetime',
        ];
    }

    /** Kolom yang isinya diubah dari berkas asli. */
    public function isChanged(string $column): bool
    {
        return ($this->data[$column] ?? '') !== ($this->original_data[$column] ?? '');
    }

    /**
     * Pesan kesalahan untuk satu kolom (kosong bila kolom itu benar).
     *
     * @return list<string>
     */
    public function errorsFor(string $column): array
    {
        return array_values(array_map(
            fn (array $error) => $error['message'],
            array_filter($this->errors ?? [], fn (array $error) => $error['column'] === $column),
        ));
    }

    /**
     * @return BelongsTo<SimImport, $this>
     */
    public function import(): BelongsTo
    {
        return $this->belongsTo(SimImport::class, 'sim_import_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}

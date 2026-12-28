<?php

namespace App\Models\Simulation;

use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Enums\ImportTemplate;
use App\Exceptions\BusinessRuleException;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use App\Simulation\Imports\ImportCheckContext;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu kali impor berkas U-03. Status review = masih di area pemeriksaan awal;
 * final = sudah diverifikasi Analis, terkunci, dan bisa dipilih sebagai sumber data rekap.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'import_number', 'template', 'period_start', 'period_end', 'original_filename', 'status', 'uploaded_by', 'uploader_sim_role', 'finalized_by', 'finalized_at', 'notes'])]
class SimImport extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'template' => ImportTemplate::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'status' => ImportStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    public function isFinal(): bool
    {
        return $this->status === ImportStatus::Final;
    }

    /**
     * Impor final terkunci (dokumen Bu Arum: data final tidak diubah langsung).
     *
     * @throws BusinessRuleException
     */
    public function ensureEditable(): void
    {
        if ($this->isFinal()) {
            throw new BusinessRuleException("Impor {$this->import_number} sudah final dan terkunci. Buat impor baru bila perlu perbaikan.");
        }
    }

    public function periodLabel(): string
    {
        return ImportCheckContext::labelFor($this->period_start, $this->period_end);
    }

    /**
     * Jumlah baris per status, lengkap dengan total dan jumlah yang dipakai (diterima + dikoreksi).
     *
     * @return array{total: int, accepted: int, rejected: int, corrected: int, excluded: int, usable: int}
     */
    public function statusCounts(): array
    {
        $counts = $this->rows()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $get = fn (ImportRowStatus $status): int => (int) ($counts[$status->value] ?? 0);

        return [
            'total' => (int) $counts->sum(),
            'accepted' => $get(ImportRowStatus::Accepted),
            'rejected' => $get(ImportRowStatus::Rejected),
            'corrected' => $get(ImportRowStatus::Corrected),
            'excluded' => $get(ImportRowStatus::Excluded),
            'usable' => $get(ImportRowStatus::Accepted) + $get(ImportRowStatus::Corrected),
        ];
    }

    /**
     * @return HasMany<SimImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(SimImportRow::class, 'sim_import_id');
    }

    /**
     * @return BelongsTo<SimFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(SimFacility::class, 'sim_facility_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}

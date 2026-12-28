<?php

namespace App\Models\Simulation;

use App\Enums\JobDescriptionStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uraian jabatan (UJ-): tujuan, tugas, tanggung jawab, hasil kerja, kompetensi, kualifikasi, tanggal
 * berlaku, dan persetujuan (dokumen Bu Arum U-05A). Satu baris = satu versi; versi yang disetujui
 * tidak diubah lagi.
 *
 * @property list<string> $duties
 * @property list<string> $responsibilities
 * @property list<string> $outputs
 * @property list<string> $competencies
 * @property list<string> $qualifications
 */
#[Fillable(['sim_workspace_id', 'job_number', 'position', 'sim_service_unit_id', 'version', 'purpose', 'duties', 'responsibilities', 'outputs', 'competencies', 'qualifications', 'effective_from', 'status', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note'])]
class SimJobDescription extends Model
{
    use BelongsToWorkspace;

    /** Bagian isi uraian jabatan berupa daftar (kolom => judul), urut sesuai teks Bu Arum; tujuan jabatan terpisah. */
    public const SECTIONS = [
        'duties' => 'Tugas',
        'responsibilities' => 'Tanggung jawab',
        'outputs' => 'Hasil kerja',
        'competencies' => 'Kompetensi',
        'qualifications' => 'Kualifikasi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'duties' => 'array',
            'responsibilities' => 'array',
            'outputs' => 'array',
            'competencies' => 'array',
            'qualifications' => 'array',
            'effective_from' => 'date',
            'status' => JobDescriptionStatus::class,
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}

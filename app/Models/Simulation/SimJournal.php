<?php

namespace App\Models\Simulation;

use App\Enums\JournalKind;
use App\Enums\JournalSourceType;
use App\Enums\JournalStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Jurnal berpasangan U-05B (rancangan 20): saldo awal `SA-`, usulan dari dokumen sumber, jurnal umum, dan
 * jurnal balik (`JU-`). Σ debit = Σ kredit. Jurnal terposting tidak pernah diubah; koreksinya jurnal balik.
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'journal_number', 'journal_date', 'period', 'kind', 'status', 'source_type', 'source_id', 'source_number', 'source_date', 'source_key', 'is_late', 'description', 'support_note', 'total_debit', 'total_credit', 'reverses_journal_id', 'reversed_at', 'reason', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note', 'posted_by', 'poster_sim_role', 'posted_at'])]
class SimJournal extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'journal_date' => 'date',
            'kind' => JournalKind::class,
            'status' => JournalStatus::class,
            'source_type' => JournalSourceType::class,
            'source_id' => 'integer',
            'source_date' => 'date',
            'is_late' => 'boolean',
            'total_debit' => 'decimal:2',
            'total_credit' => 'decimal:2',
            'reversed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<SimJournal>  $query
     */
    public function scopePosted(Builder $query): void
    {
        $query->where('status', JournalStatus::Posted->value);
    }

    public function isPosted(): bool
    {
        return $this->status === JournalStatus::Posted;
    }

    /** Nomor bila sudah ada, selain itu tanda usulan/draf (untuk pesan dan daftar). */
    public function label(): string
    {
        return $this->journal_number ?? ($this->status === JournalStatus::Draft ? 'Draf jurnal umum' : 'Usulan jurnal').' #'.$this->id;
    }

    /**
     * @return HasMany<SimJournalLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimJournalLine::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return BelongsTo<SimJournal, $this>
     */
    public function reverses(): BelongsTo
    {
        return $this->belongsTo(SimJournal::class, 'reverses_journal_id');
    }

    /**
     * @return HasOne<SimJournal, $this>
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(SimJournal::class, 'reverses_journal_id')->latestOfMany();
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}

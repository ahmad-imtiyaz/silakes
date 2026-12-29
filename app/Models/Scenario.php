<?php

namespace App\Models;

use App\Enums\FacilityType;
use App\Enums\ScenarioMode;
use App\Enums\ScenarioStatus;
use App\Enums\ScenarioType;
use App\Enums\SessionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Skenario praktikum buatan dosen.
 */
#[Fillable(['owner_id', 'course_id', 'sim_dataset_id', 'rubric_id', 'title', 'objective', 'briefing', 'mode', 'type', 'facility_type', 'duration_minutes', 'status', 'show_auto_feedback'])]
class Scenario extends Model
{
    use SoftDeletes;

    /**
     * Nilai awal sama dengan default kolom di database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'mode' => 'group',
        'type' => 'practicum',
        'facility_type' => 'hospital',
        'duration_minutes' => 100,
        'status' => 'draft',
        'show_auto_feedback' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => ScenarioMode::class,
            'type' => ScenarioType::class,
            'facility_type' => FacilityType::class,
            'status' => ScenarioStatus::class,
            'duration_minutes' => 'integer',
            'show_auto_feedback' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * @return BelongsTo<SimDataset, $this>
     */
    public function dataset(): BelongsTo
    {
        return $this->belongsTo(SimDataset::class, 'sim_dataset_id');
    }

    /**
     * @return BelongsTo<Rubric, $this>
     */
    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class, 'rubric_id');
    }

    /**
     * @return BelongsToMany<Unit, $this>
     */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class);
    }

    /**
     * @return BelongsToMany<Cpmk, $this>
     */
    public function cpmks(): BelongsToMany
    {
        return $this->belongsToMany(Cpmk::class);
    }

    /**
     * @return HasMany<ScenarioStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ScenarioStep::class)->orderBy('position');
    }

    /**
     * @return HasMany<ScenarioRoleTemplate, $this>
     */
    public function roleTemplates(): HasMany
    {
        return $this->hasMany(ScenarioRoleTemplate::class);
    }

    /**
     * @return HasMany<ScenarioAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ScenarioAttachment::class);
    }

    /**
     * @return HasMany<PracticumSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(PracticumSession::class);
    }

    /**
     * Terkunci bila sudah ada sesi yang disiapkan/berjalan/selesai: langkah, rubrik, dan paket datanya
     * sudah dipakai mahasiswa, sehingga perubahan harus lewat salinan baru.
     */
    public function isLocked(): bool
    {
        return $this->sessions()->where('status', '!=', SessionStatus::Planned->value)->exists();
    }

    /**
     * @return BelongsToMany<InventoryItem, $this, Pivot, 'pivot'>
     */
    public function inventoryItems(): BelongsToMany
    {
        return $this->belongsToMany(InventoryItem::class)->withPivot('quantity_needed');
    }
}

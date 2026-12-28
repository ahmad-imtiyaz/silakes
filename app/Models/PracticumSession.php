<?php

namespace App\Models;

use App\Enums\SessionStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Satu kali pelaksanaan praktikum.
 */
#[Fillable(['scenario_id', 'practicum_class_id', 'room_id', 'starts_at', 'ends_at', 'status', 'attendance_code'])]
class PracticumSession extends Model
{
    /**
     * Nilai awal sama dengan default kolom di database, agar objek baru langsung tahu statusnya.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'planned',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => SessionStatus::class,
        ];
    }

    /**
     * Sesi yang waktunya beririsan dengan rentang [$startsAt, $endsAt).
     *
     * @param  Builder<PracticumSession>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        $query->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt);
    }

    /**
     * @return BelongsTo<Scenario, $this>
     */
    public function scenario(): BelongsTo
    {
        return $this->belongsTo(Scenario::class, 'scenario_id');
    }

    /**
     * @return BelongsTo<PracticumClass, $this>
     */
    public function practicumClass(): BelongsTo
    {
        return $this->belongsTo(PracticumClass::class, 'practicum_class_id');
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        // Ruang yang dihapus tetap tampil di riwayat.
        return $this->belongsTo(Room::class, 'room_id')->withTrashed();
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<SimWorkspace, $this>
     */
    public function workspaces(): HasMany
    {
        return $this->hasMany(SimWorkspace::class);
    }

    /**
     * @return HasMany<SessionObservation, $this>
     */
    public function observations(): HasMany
    {
        return $this->hasMany(SessionObservation::class);
    }

    /**
     * @return HasOne<Booking, $this>
     */
    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class);
    }

    /**
     * @return MorphMany<ChecklistRun, $this>
     */
    public function checklistRuns(): MorphMany
    {
        return $this->morphMany(ChecklistRun::class, 'runnable');
    }

    /**
     * @return HasOne<LogbookEntry, $this>
     */
    public function logbookEntry(): HasOne
    {
        return $this->hasOne(LogbookEntry::class);
    }
}

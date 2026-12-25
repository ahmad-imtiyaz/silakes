<?php

namespace App\Models;

use App\Enums\BookingPurpose;
use App\Enums\BookingStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Pemesanan ruang lab.
 */
#[Fillable(['room_id', 'requester_id', 'title', 'purpose', 'starts_at', 'ends_at', 'attendees', 'status', 'approved_by', 'decision_note', 'decided_at', 'practicum_session_id', 'notes'])]
class Booking extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => BookingPurpose::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'attendees' => 'integer',
            'status' => BookingStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /**
     * Booking yang waktunya beririsan dengan rentang [startsAt, endsAt).
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        $query->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt);
    }

    public function isUpcoming(): bool
    {
        return $this->ends_at->isFuture();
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
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return BelongsTo<PracticumSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(PracticumSession::class, 'practicum_session_id');
    }

    /**
     * @return MorphMany<ChecklistRun, $this>
     */
    public function checklistRuns(): MorphMany
    {
        return $this->morphMany(ChecklistRun::class, 'runnable');
    }
}

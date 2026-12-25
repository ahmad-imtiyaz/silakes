<?php

namespace App\Models;

use App\Enums\BookingPurpose;
use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Pemesanan ruang lab.
 */
#[Fillable(['room_id', 'requester_id', 'purpose', 'starts_at', 'ends_at', 'attendees', 'status', 'approved_by', 'practicum_session_id', 'notes'])]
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
        ];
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

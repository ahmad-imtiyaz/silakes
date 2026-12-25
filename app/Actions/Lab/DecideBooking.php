<?php

namespace App\Actions\Lab;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomAvailability;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Laboran/Kepala Lab menyetujui atau menolak permintaan pemakaian ruang.
 * Persetujuan memeriksa ulang bentrok dan kapasitas, karena jadwal bisa berubah sejak diajukan.
 */
class DecideBooking
{
    public function approve(Booking $booking, User $by): Booking
    {
        Gate::forUser($by)->authorize('decide', Booking::class);
        $this->ensurePending($booking);

        return DB::transaction(function () use ($booking, $by): Booking {
            $room = Room::query()->whereKey($booking->room_id)->lockForUpdate()->firstOrFail();
            RoomAvailability::ensureFits($room, $booking->attendees);
            RoomAvailability::ensureFree($room, $booking->starts_at, $booking->ends_at, $booking->id);

            $booking->update(['status' => BookingStatus::Approved, 'approved_by' => $by->id, 'decided_at' => now(), 'decision_note' => null]);

            activity('app')->event('booking_approved')->causedBy($by)->performedOn($booking)
                ->log("Pemakaian ruang disetujui: {$booking->title}");

            return $booking;
        });
    }

    public function reject(Booking $booking, string $reason, User $by): Booking
    {
        Gate::forUser($by)->authorize('decide', Booking::class);
        $this->ensurePending($booking);

        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['reason' => 'Tulis alasan penolakan (minimal 5 huruf) agar pemohon tahu yang perlu diubah.']);
        }

        $booking->update(['status' => BookingStatus::Rejected, 'approved_by' => $by->id, 'decided_at' => now(), 'decision_note' => mb_substr($reason, 0, 1000)]);

        activity('app')->event('booking_rejected')->causedBy($by)->performedOn($booking)
            ->withProperties(['reason' => $reason])
            ->log("Pemakaian ruang ditolak: {$booking->title}");

        return $booking;
    }

    private function ensurePending(Booking $booking): void
    {
        if ($booking->status !== BookingStatus::Pending) {
            throw new BusinessRuleException("Permintaan ini sudah {$booking->status->label()}.");
        }

        if ($booking->starts_at->isPast()) {
            throw new BusinessRuleException('Waktu kegiatan sudah lewat, jadi permintaan ini tidak bisa diputuskan lagi.');
        }
    }
}

<?php

namespace App\Actions\Lab;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Membatalkan booking yang belum lewat. Pemohon boleh membatalkan miliknya; laboran/Kepala Lab boleh membatalkan semua.
 * Data tidak dihapus agar riwayat pemakaian ruang tetap utuh.
 */
class CancelBooking
{
    public function handle(Booking $booking, User $by): Booking
    {
        Gate::forUser($by)->authorize('cancel', $booking);

        $booking->update(['status' => BookingStatus::Cancelled]);

        activity('app')->event('booking_cancelled')->causedBy($by)->performedOn($booking)
            ->log("Pemakaian ruang dibatalkan: {$booking->title}");

        return $booking;
    }
}

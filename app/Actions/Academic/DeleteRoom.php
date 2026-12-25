<?php

namespace App\Actions\Academic;

use App\Enums\BookingStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus ruang yang tidak punya sesi atau pemesanan yang akan datang. Riwayat sesi lama tetap
 * menampilkan nama ruangnya.
 */
class DeleteRoom
{
    public function handle(Room $room, User $by): void
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        $sessions = $room->practicumSessions()
            ->whereIn('status', [SessionStatus::Planned->value, SessionStatus::Ready->value, SessionStatus::Running->value])
            ->count();
        $bookings = $room->bookings()
            ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Approved->value])
            ->where('ends_at', '>', now())
            ->count();

        if ($sessions > 0 || $bookings > 0) {
            throw new BusinessRuleException("{$room->name} masih dipakai {$sessions} sesi dan {$bookings} pemesanan yang akan datang. Pindahkan atau batalkan dulu.");
        }

        activity('app')->event('room_deleted')->causedBy($by)->performedOn($room)->log("Ruang dihapus: {$room->name}");

        $room->delete();
    }
}

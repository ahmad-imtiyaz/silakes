<?php

namespace App\Policies;

use App\Enums\AppRole;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

/**
 * Booking ruang (AGENT.md §4.1): dosen mengajukan, laboran mengelola/menyetujui,
 * Kepala Lab melihat dan boleh menyetujui. Mahasiswa tidak memesan ruang.
 */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Dosen->value, AppRole::Laboran->value, AppRole::KepalaLab->value]);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** Menyetujui/menolak permintaan, atau memesan langsung tanpa menunggu persetujuan. */
    public function decide(User $user): bool
    {
        return $user->hasAnyRole([AppRole::Laboran->value, AppRole::KepalaLab->value]);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if (! in_array($booking->status->value, BookingStatus::active(), true) || ! $booking->isUpcoming()) {
            return false;
        }

        return $booking->requester_id === $user->id || $this->decide($user);
    }
}

<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\PracticumSession;
use App\Models\Room;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Pemeriksa ketersediaan ruang yang dipakai bersama oleh penjadwalan sesi dan booking ruang.
 * Ruang dianggap terpakai oleh sesi praktikum (status apa pun) dan booking yang sudah disetujui.
 * Dua rentang bentrok bila mulai A < selesai B dan selesai A > mulai B (bersambung tidak bentrok).
 */
final class RoomAvailability
{
    /**
     * @throws BusinessRuleException bila ruang sudah dipakai sesi atau booking yang disetujui
     */
    public static function ensureFree(Room $room, CarbonInterface $startsAt, CarbonInterface $endsAt, ?int $ignoreBookingId = null): void
    {
        $session = PracticumSession::query()->with('practicumClass.course')
            ->where('room_id', $room->id)->overlapping($startsAt, $endsAt)
            ->orderBy('starts_at')->first();

        if ($session !== null) {
            throw new BusinessRuleException(self::label($room)." sudah dipakai {$session->practicumClass->course->code} {$session->practicumClass->name} pada {$session->starts_at->format('H:i')}–{$session->ends_at->format('H:i')}.");
        }

        $booking = Booking::query()->where('room_id', $room->id)->where('status', BookingStatus::Approved->value)
            ->when($ignoreBookingId !== null, fn ($q) => $q->whereKeyNot($ignoreBookingId))
            ->overlapping($startsAt, $endsAt)->orderBy('starts_at')->first();

        if ($booking !== null) {
            throw new BusinessRuleException(self::label($room)." sudah dipesan pada {$booking->starts_at->format('H:i')}–{$booking->ends_at->format('H:i')}.");
        }
    }

    /**
     * @throws BusinessRuleException bila jumlah orang melebihi kapasitas ruang (Panduan Bab 3.2)
     */
    public static function ensureFits(Room $room, int $people, string $who = 'peserta'): void
    {
        if ($room->capacity > 0 && $people > $room->capacity) {
            throw new BusinessRuleException(self::label($room)." berkapasitas {$room->capacity} orang, sedangkan {$who} {$people} orang.");
        }
    }

    /** "Ruang Praktik Terpadu" tetap, "Area Komputer" menjadi "Ruang Area Komputer". */
    public static function label(Room $room): string
    {
        return Str::startsWith(Str::lower($room->name), 'ruang') ? $room->name : "Ruang {$room->name}";
    }
}

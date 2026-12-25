<?php

namespace App\Lab;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\PracticumSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Jadwal pemakaian ruang untuk halaman publik: sesi praktikum dan pemesanan yang sudah disetujui.
 * Hanya memuat informasi umum (kegiatan, ruang, jam), tanpa nama pemohon atau isi permintaan.
 */
final class PublicSchedule
{
    /**
     * @return Collection<int, array{kind: string, room_id: int, starts_at: CarbonImmutable, ends_at: CarbonImmutable, title: string, subtitle: string}>
     */
    public static function between(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $sessions = PracticumSession::query()->with(['practicumClass.course:id,code,name', 'practicumClass:id,course_id,name'])
            ->whereNotNull('room_id')->where('starts_at', '<', $end)->where('ends_at', '>', $start)->get()
            ->map(fn (PracticumSession $s) => [
                'kind' => 'session',
                'room_id' => (int) $s->room_id,
                'starts_at' => $s->starts_at,
                'ends_at' => $s->ends_at,
                'title' => $s->practicumClass->course->name,
                'subtitle' => 'Kelas '.$s->practicumClass->name,
            ]);

        $bookings = Booking::query()->where('status', BookingStatus::Approved)->whereNull('practicum_session_id')
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->get()
            ->map(fn (Booking $b) => [
                'kind' => 'booking',
                'room_id' => $b->room_id,
                'starts_at' => $b->starts_at,
                'ends_at' => $b->ends_at,
                'title' => $b->title ?? $b->purpose->label(),
                'subtitle' => $b->purpose->label(),
            ]);

        return $sessions->concat($bookings)->sortBy(fn (array $e) => $e['starts_at']->getTimestamp())->values();
    }
}

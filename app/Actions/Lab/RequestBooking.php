<?php

namespace App\Actions\Lab;

use App\Enums\BookingPurpose;
use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomAvailability;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Mengajukan pemakaian ruang lab (Panduan Bab 6.1 & 7.3). Ditolak bila ruang sudah dipakai sesi
 * atau booking yang disetujui, atau peserta melebihi kapasitas ruang (Bab 3.2).
 * Laboran/Kepala Lab boleh memesan langsung dengan status Disetujui.
 */
class RequestBooking
{
    /**
     * @param  array<string, mixed>  $input  title, purpose, roomId, date (Y-m-d), startTime, endTime (H:i), attendees, notes
     */
    public function handle(array $input, User $by, bool $approveNow = false): Booking
    {
        Gate::forUser($by)->authorize('create', Booking::class);

        if ($approveNow) {
            Gate::forUser($by)->authorize('decide', Booking::class);
        }

        /** @var array{title: string, purpose: string, roomId: int|string, date: string, startTime: string, endTime: string, attendees: int|string, notes?: string|null} $data */
        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:150'],
            'purpose' => ['required', Rule::enum(BookingPurpose::class)],
            'roomId' => ['required', 'integer', Rule::exists('rooms', 'id')->whereNull('deleted_at')],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'attendees' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'date.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'endTime.after' => 'Jam selesai harus setelah jam mulai.',
        ], [
            'title' => 'nama kegiatan',
            'purpose' => 'tujuan',
            'roomId' => 'ruang',
            'date' => 'tanggal',
            'startTime' => 'jam mulai',
            'endTime' => 'jam selesai',
            'attendees' => 'jumlah peserta',
        ])->validate();

        $room = Room::query()->findOrFail((int) $data['roomId']);
        $startsAt = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['startTime']);
        $endsAt = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['endTime']);

        if ($startsAt->isPast()) {
            throw new BusinessRuleException('Jam mulai sudah lewat. Pilih jam yang akan datang.');
        }

        RoomAvailability::ensureFits($room, (int) $data['attendees']);

        return DB::transaction(function () use ($data, $room, $startsAt, $endsAt, $by, $approveNow): Booking {
            // Kunci baris ruang agar dua pemesanan bersamaan tidak sama-sama lolos.
            Room::query()->whereKey($room->id)->lockForUpdate()->first();
            RoomAvailability::ensureFree($room, $startsAt, $endsAt);

            $booking = Booking::query()->create([
                'room_id' => $room->id,
                'requester_id' => $by->id,
                'title' => trim($data['title']),
                'purpose' => $data['purpose'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'attendees' => (int) $data['attendees'],
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'status' => $approveNow ? BookingStatus::Approved : BookingStatus::Pending,
                'approved_by' => $approveNow ? $by->id : null,
                'decided_at' => $approveNow ? now() : null,
            ]);

            activity('app')->event($approveNow ? 'booking_approved' : 'booking_requested')->causedBy($by)->performedOn($booking)
                ->withProperties(['room' => $room->name, 'starts_at' => $startsAt->toDateTimeString()])
                ->log(($approveNow ? 'Ruang dipesan: ' : 'Pemakaian ruang diajukan: ')."{$booking->title} di {$room->name}");

            return $booking;
        });
    }
}

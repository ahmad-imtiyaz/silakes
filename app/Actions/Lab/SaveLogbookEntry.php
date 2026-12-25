<?php

namespace App\Actions\Lab;

use App\Models\LogbookEntry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Isian logbook manual (Lampiran 3) untuk pemakaian lab di luar sesi praktikum, mis. dari pemesanan ruang,
 * serta mengubah isian yang belum diparaf dan memaraf isian.
 */
class SaveLogbookEntry
{
    /**
     * @param  array<string, mixed>  $input  date, startTime, endTime, roomId, activity, picId?, bookingId?, studentCount, equipmentUsed?, conditionStart?, conditionEnd?
     */
    public function handle(array $input, ?LogbookEntry $entry, User $by): LogbookEntry
    {
        $entry !== null
            ? Gate::forUser($by)->authorize('update', $entry)
            : Gate::forUser($by)->authorize('manage', LogbookEntry::class);

        $fromSession = $entry?->practicum_session_id !== null;

        /** @var array{date: string, startTime: string, endTime: string, roomId: int|string, activity: string, picId?: int|string|null, bookingId?: int|string|null, studentCount: int|string, equipmentUsed?: string|null, conditionStart?: string|null, conditionEnd?: string|null} $data */
        $data = Validator::make($input, [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'roomId' => ['required', 'integer', Rule::exists('rooms', 'id')],
            'activity' => ['required', 'string', 'max:255'],
            'picId' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'bookingId' => ['nullable', 'integer', Rule::exists('bookings', 'id')],
            'studentCount' => ['required', 'integer', 'min:0', 'max:500'],
            'equipmentUsed' => ['nullable', 'string', 'max:1000'],
            'conditionStart' => ['nullable', 'string', 'max:1000'],
            'conditionEnd' => ['nullable', 'string', 'max:1000'],
        ], [
            'date.before_or_equal' => 'Logbook diisi untuk kegiatan yang sudah berlangsung.',
            'endTime.after' => 'Jam selesai harus setelah jam mulai.',
        ], [
            'date' => 'tanggal',
            'startTime' => 'jam mulai',
            'endTime' => 'jam selesai',
            'roomId' => 'ruang',
            'activity' => 'kegiatan',
            'picId' => 'dosen/PIC',
            'studentCount' => 'jumlah peserta',
            'equipmentUsed' => 'alat yang dipakai',
            'conditionStart' => 'kondisi awal',
            'conditionEnd' => 'kondisi akhir',
        ])->validate();

        $clean = fn (mixed $value): ?string => ($value = trim((string) $value)) === '' ? null : $value;
        $attributes = [
            'room_id' => (int) $data['roomId'],
            'equipment_used' => $clean($data['equipmentUsed'] ?? null),
            'condition_start' => $clean($data['conditionStart'] ?? null),
            'condition_end' => $clean($data['conditionEnd'] ?? null),
        ];

        // Isian dari sesi praktikum: jadwal, kegiatan, dan peserta mengikuti sesi.
        if (! $fromSession) {
            $attributes += [
                'started_at' => CarbonImmutable::parse("{$data['date']} {$data['startTime']}"),
                'ended_at' => CarbonImmutable::parse("{$data['date']} {$data['endTime']}"),
                'activity' => trim($data['activity']),
                'pic_id' => filled($data['picId'] ?? null) ? (int) $data['picId'] : null,
                'booking_id' => filled($data['bookingId'] ?? null) ? (int) $data['bookingId'] : null,
                'student_count' => (int) $data['studentCount'],
            ];
        }

        if ($entry === null) {
            $entry = LogbookEntry::query()->create($attributes);
            activity('app')->event('logbook_created')->causedBy($by)->performedOn($entry)->log("Logbook diisi: {$entry->activity}");

            return $entry;
        }

        $entry->update($attributes);
        activity('app')->event('logbook_updated')->causedBy($by)->performedOn($entry)->log("Logbook diubah: {$entry->activity}");

        return $entry;
    }

    public function sign(LogbookEntry $entry, User $by): LogbookEntry
    {
        Gate::forUser($by)->authorize('sign', $entry);

        $entry->update(['signed_by' => $by->id, 'signed_at' => now()]);
        activity('app')->event('logbook_signed')->causedBy($by)->performedOn($entry)->log("Logbook diparaf: {$entry->activity}");

        return $entry;
    }
}

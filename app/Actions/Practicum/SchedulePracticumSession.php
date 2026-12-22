<?php

namespace App\Actions\Practicum;

use App\Enums\BookingStatus;
use App\Enums\ScenarioStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\PracticumClass;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Langkah 6 wizard: menjadwalkan sesi praktikum untuk satu kelas.
 * Menolak bentrok ruang/kelas dan peserta melebihi kapasitas ruang (Panduan Bab 3.2).
 */
class SchedulePracticumSession
{
    /**
     * @param  array<string, mixed>  $input  classId, roomId (opsional), date (Y-m-d), startTime (H:i), endTime (H:i)
     */
    public function handle(Scenario $scenario, array $input, User $by): PracticumSession
    {
        Gate::forUser($by)->authorize('schedule', $scenario);

        if ($scenario->status !== ScenarioStatus::Published) {
            throw new BusinessRuleException('Terbitkan skenario dulu sebelum menjadwalkan sesi.');
        }

        $data = Validator::make($input, [
            'classId' => ['required', 'integer', Rule::exists('practicum_classes', 'id')->whereNull('deleted_at')],
            'roomId' => ['nullable', 'integer', Rule::exists('rooms', 'id')->whereNull('deleted_at')],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
        ], [
            'date.after_or_equal' => 'Tanggal sesi tidak boleh sebelum hari ini.',
            'endTime.after' => 'Jam selesai harus setelah jam mulai.',
        ], [
            'classId' => 'kelas',
            'roomId' => 'ruang',
            'date' => 'tanggal',
            'startTime' => 'jam mulai',
            'endTime' => 'jam selesai',
        ])->validate();

        $class = PracticumClass::query()->with('course')->withCount('students')->findOrFail((int) $data['classId']);
        $room = filled($data['roomId'] ?? null) ? Room::query()->findOrFail((int) $data['roomId']) : null;
        $startsAt = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['startTime']);
        $endsAt = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['endTime']);

        if ($class->lecturer_id !== $by->id) {
            throw new BusinessRuleException('Anda hanya bisa menjadwalkan sesi untuk kelas yang Anda ampu.');
        }

        if ($class->course_id !== $scenario->course_id) {
            throw new BusinessRuleException("Kelas {$class->name} untuk mata kuliah {$class->course->code}, sedangkan skenario ini untuk mata kuliah lain.");
        }

        if ($room !== null) {
            $this->ensureRoomFits($room, $class);
            $this->ensureRoomFree($room, $startsAt, $endsAt);
        }

        $clash = PracticumSession::query()->where('practicum_class_id', $class->id)->overlapping($startsAt, $endsAt)->first();
        if ($clash !== null) {
            throw new BusinessRuleException("Kelas {$class->name} sudah punya sesi pada {$clash->starts_at->format('H:i')}–{$clash->ends_at->format('H:i')} di tanggal itu.");
        }

        return DB::transaction(function () use ($scenario, $class, $room, $startsAt, $endsAt, $by): PracticumSession {
            $session = PracticumSession::query()->create([
                'scenario_id' => $scenario->id,
                'practicum_class_id' => $class->id,
                'room_id' => $room?->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => SessionStatus::Planned,
            ]);

            activity('app')->event('session_scheduled')->causedBy($by)->performedOn($session)
                ->withProperties(['scenario_id' => $scenario->id, 'class' => $class->name, 'room' => $room?->name])
                ->log("Sesi {$class->course->code} {$class->name} dijadwalkan {$startsAt->translatedFormat('d M Y H:i')}");

            return $session;
        });
    }

    private function ensureRoomFits(Room $room, PracticumClass $class): void
    {
        $students = (int) $class->getAttribute('students_count');

        if ($room->capacity > 0 && $students > $room->capacity) {
            throw new BusinessRuleException("{$this->roomLabel($room)} berkapasitas {$room->capacity} orang, sedangkan kelas ini {$students} mahasiswa. Pilih ruang lain atau bagi kelasnya.");
        }
    }

    private function ensureRoomFree(Room $room, Carbon $startsAt, Carbon $endsAt): void
    {
        $session = PracticumSession::query()->with('practicumClass.course')->where('room_id', $room->id)->overlapping($startsAt, $endsAt)->first();
        if ($session !== null) {
            throw new BusinessRuleException("{$this->roomLabel($room)} sudah dipakai {$session->practicumClass->course->code} {$session->practicumClass->name} pada {$session->starts_at->format('H:i')}–{$session->ends_at->format('H:i')}.");
        }

        $booking = Booking::query()->where('room_id', $room->id)->where('status', BookingStatus::Approved->value)
            ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->first();
        if ($booking !== null) {
            throw new BusinessRuleException("{$this->roomLabel($room)} sudah dipesan pada {$booking->starts_at->format('H:i')}–{$booking->ends_at->format('H:i')}.");
        }
    }

    /** "Ruang Praktik Terpadu" tetap, "Area Komputer" menjadi "Ruang Area Komputer". */
    private function roomLabel(Room $room): string
    {
        return Str::startsWith(Str::lower($room->name), 'ruang') ? $room->name : "Ruang {$room->name}";
    }
}

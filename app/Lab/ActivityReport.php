<?php

namespace App\Lab;

use App\Enums\BookingPurpose;
use App\Enums\BookingStatus;
use App\Enums\ChecklistType;
use App\Enums\DamageStatus;
use App\Enums\LoanStatus;
use App\Enums\MaintenanceKind;
use App\Enums\SessionStatus;
use App\Models\Booking;
use App\Models\ChecklistRun;
use App\Models\DamageReport;
use App\Models\Loan;
use App\Models\LogbookEntry;
use App\Models\MaintenanceLog;
use App\Models\MaintenancePlan;
use App\Models\PracticumSession;
use App\Models\Room;
use Carbon\CarbonImmutable;

/**
 * Laporan kegiatan lab (Panduan Bab 7.3) untuk satu periode. Layar dan versi cetak memakai kelas ini
 * agar angkanya selalu sama.
 */
final class ActivityReport
{
    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to, public readonly array $data) {}

    public static function for(CarbonImmutable $from, CarbonImmutable $to): self
    {
        $from = $from->startOfDay();
        $to = $to->endOfDay();
        $range = [$from, $to];

        $sessions = PracticumSession::query()->with(['practicumClass.course:id,name', 'room:id,name'])
            ->withCount('attendances')->whereBetween('starts_at', $range)->get();
        $held = $sessions->whereIn('status', [SessionStatus::Running, SessionStatus::Closed, SessionStatus::Evaluated]);

        $bookings = Booking::query()->whereNull('practicum_session_id')->whereBetween('starts_at', $range)->get();
        $approved = $bookings->where('status', BookingStatus::Approved);

        $hours = fn ($start, $end) => round(max(0, $start->diffInMinutes($end)) / 60, 1);
        $rooms = Room::query()->orderBy('name')->get(['id', 'name'])->map(fn (Room $room) => [
            'name' => $room->name,
            'sessions' => $sessions->where('room_id', $room->id)->count(),
            'bookings' => $approved->where('room_id', $room->id)->count(),
            'hours' => round($sessions->where('room_id', $room->id)->sum(fn ($s) => $hours($s->starts_at, $s->ends_at))
                + $approved->where('room_id', $room->id)->sum(fn ($b) => $hours($b->starts_at, $b->ends_at)), 1),
        ]);

        $sessionIds = $sessions->pluck('id');
        $runs = ChecklistRun::query()->with('template:id,type')->where('runnable_type', 'practicum_session')->whereIn('runnable_id', $sessionIds)->get();
        $checkedFor = fn (ChecklistType $type) => $runs->filter(fn (ChecklistRun $run) => $run->template?->type === $type)->pluck('runnable_id')->unique()->count();

        $loans = Loan::query()->whereBetween('created_at', $range)->get();
        $returned = Loan::query()->where('status', LoanStatus::Returned)->whereBetween('returned_at', $range)->get();
        $logs = MaintenanceLog::query()->whereBetween('performed_on', [$from->toDateString(), $to->toDateString()])->get();
        $logbook = LogbookEntry::query()->whereBetween('started_at', $range)->get(['id', 'signed_by', 'student_count']);

        return new self($from, $to, [
            'sessions' => [
                'planned' => $sessions->count(),
                'held' => $held->count(),
                'attendance' => (int) $held->sum('attendances_count'),
                'by_course' => $held->groupBy(fn ($s) => $s->practicumClass->course->name)
                    ->map(fn ($group, $course) => ['course' => $course, 'sessions' => $group->count(), 'students' => (int) $group->sum('attendances_count')])
                    ->sortByDesc('sessions')->values()->all(),
            ],
            'bookings' => [
                'approved' => $approved->count(),
                'pending' => $bookings->where('status', BookingStatus::Pending)->count(),
                'rejected' => $bookings->where('status', BookingStatus::Rejected)->count(),
                'by_purpose' => collect(BookingPurpose::cases())->map(fn (BookingPurpose $p) => ['label' => $p->label(), 'count' => $approved->where('purpose', $p)->count()])->all(),
            ],
            'rooms' => $rooms->all(),
            'checklists' => [
                'readiness' => $checkedFor(ChecklistType::Readiness),
                'closing' => $checkedFor(ChecklistType::Closing),
                'k3' => ChecklistRun::query()->where('runnable_type', 'room')->whereBetween('run_at', $range)->count(),
            ],
            'loans' => [
                'requested' => $loans->count(),
                'rejected' => $loans->where('status', LoanStatus::Rejected)->count(),
                'returned' => $returned->count(),
                'late' => $returned->filter(fn (Loan $l) => $l->returned_at !== null && $l->returned_at->gt($l->due_at))->count(),
                'damaged' => $returned->whereNotNull('damage_report_id')->count(),
                'overdue_now' => Loan::query()->where('status', LoanStatus::Borrowed)->where('due_at', '<', now())->count(),
            ],
            'damage' => [
                'reported' => DamageReport::query()->whereBetween('created_at', $range)->count(),
                'resolved' => DamageReport::query()->where('status', DamageStatus::Resolved)->whereBetween('resolved_at', $range)->count(),
                'open_now' => DamageReport::query()->open()->count(),
            ],
            'maintenance' => [
                'routine' => $logs->where('kind', MaintenanceKind::Routine)->count(),
                'repair' => $logs->where('kind', MaintenanceKind::Repair)->count(),
                'cost' => (int) $logs->sum('cost'),
                'overdue_now' => MaintenancePlan::query()->where('is_active', true)->where('next_due_on', '<', today())->count(),
            ],
            'logbook' => [
                'entries' => $logbook->count(),
                'signed' => $logbook->whereNotNull('signed_by')->count(),
                'participants' => (int) $logbook->sum('student_count'),
            ],
        ]);
    }

    public function label(): string
    {
        return $this->from->isSameMonth($this->to) && $this->from->day === 1 && $this->to->isLastOfMonth()
            ? $this->from->translatedFormat('F Y')
            : $this->from->translatedFormat('d M Y').' – '.$this->to->translatedFormat('d M Y');
    }

    /**
     * Ambil nilai bertingkat, mis. get('sessions.held').
     */
    public function get(string $key): mixed
    {
        return data_get($this->data, $key);
    }
}

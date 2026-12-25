<?php

namespace App\Livewire\Lab;

use App\Actions\Lab\CancelBooking;
use App\Actions\Lab\DecideBooking;
use App\Actions\Lab\RequestBooking;
use App\Enums\BookingPurpose;
use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Jadwal pemakaian ruang lab per minggu (sesi praktikum + booking) dan permintaan pemakaian ruang.
 * Laboran (/lab/jadwal) dan Kepala Lab (/admin/jadwal) menyetujui; dosen (/dosen/booking) mengajukan.
 */
class RoomSchedule extends Component
{
    use WithPagination;

    public const ROUTES = ['lab.schedule', 'admin.schedule', 'lecturer.bookings'];

    public const STATUS_FILTERS = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'semua' => 'Semua'];

    #[Locked]
    public string $routeName = 'lab.schedule';

    #[Url(as: 'tab')]
    public string $tab = 'minggu';

    #[Url(as: 'minggu')]
    public string $week = '';

    #[Url(as: 'ruang')]
    public string $roomFilter = '';

    #[Url(as: 'status')]
    public string $statusFilter = 'pending';

    // Form pemesanan
    public string $title = '';

    public string $purpose = 'practicum';

    public string $roomId = '';

    public string $date = '';

    public string $startTime = '08:00';

    public string $endTime = '10:00';

    public string $attendees = '20';

    public string $notes = '';

    #[Locked]
    public ?int $detailId = null;

    public string $reason = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Booking::class);

        $current = (string) request()->route()?->getName();
        $this->routeName = in_array($current, self::ROUTES, true) ? $current : match (true) {
            $this->actor()->hasRole('laboran') => 'lab.schedule',
            Gate::allows('decide', Booking::class) => 'admin.schedule',
            default => 'lecturer.bookings',
        };

        if (! in_array($this->tab, ['minggu', 'daftar'], true)) {
            $this->tab = 'minggu';
        }

        if (! array_key_exists($this->statusFilter, self::STATUS_FILTERS)) {
            $this->statusFilter = 'pending';
        }

        $this->week = $this->weekStart()->toDateString();
    }

    public function isApprover(): bool
    {
        return $this->routeName !== 'lecturer.bookings' && Gate::allows('decide', Booking::class);
    }

    // ---- Navigasi minggu --------------------------------------------------

    public function shiftWeek(int $weeks): void
    {
        $this->week = $this->weekStart()->addWeeks(max(-52, min(52, $weeks)))->toDateString();
    }

    public function thisWeek(): void
    {
        $this->week = CarbonImmutable::now()->startOfWeek()->toDateString();
    }

    public function updatedWeek(): void
    {
        $this->week = $this->weekStart()->toDateString();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'daftar' ? 'daftar' : 'minggu';
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    // ---- Pemesanan --------------------------------------------------------

    public function openCreate(?int $roomId = null, ?string $date = null): void
    {
        Gate::authorize('create', Booking::class);

        $this->reset('title', 'notes', 'purpose', 'startTime', 'endTime', 'attendees');
        $this->resetValidation();
        $this->roomId = $roomId !== null ? (string) $roomId : (string) ($this->roomFilter !== '' ? $this->roomFilter : '');

        $day = $date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? CarbonImmutable::parse($date) : null;
        $this->date = $day !== null && ($day->isToday() || $day->isFuture()) ? $day->toDateString() : CarbonImmutable::tomorrow()->toDateString();

        Flux::modal('booking-form')->show();
    }

    public function save(RequestBooking $request): void
    {
        $this->resetErrorBag();

        try {
            $booking = $request->handle([
                'title' => $this->title,
                'purpose' => $this->purpose,
                'roomId' => $this->roomId,
                'date' => $this->date,
                'startTime' => $this->startTime,
                'endTime' => $this->endTime,
                'attendees' => $this->attendees,
                'notes' => $this->notes,
            ], $this->actor(), approveNow: $this->isApprover());
        } catch (BusinessRuleException $e) {
            $this->addError('roomId', $e->getMessage());

            return;
        }

        Flux::modal('booking-form')->close();
        $this->week = $booking->starts_at->startOfWeek()->toDateString();
        $this->tab = 'minggu';
        Flux::toast($this->isApprover()
            ? "Ruang dipesan untuk {$booking->title}."
            : 'Permintaan terkirim. Laboran akan memeriksa dan menyetujuinya.', variant: 'success');
    }

    public function showDetail(int $id): void
    {
        $this->detailId = Booking::query()->findOrFail($id)->id;
        $this->reason = '';
        $this->resetValidation();
        Flux::modal('booking-detail')->show();
    }

    public function approve(int $id, DecideBooking $decide): void
    {
        $booking = Booking::query()->findOrFail($id);

        try {
            $decide->approve($booking, $this->actor());
            Flux::modal('booking-detail')->close();
            Flux::toast("Disetujui: {$booking->title}.", variant: 'success');
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');
        }
    }

    public function reject(DecideBooking $decide): void
    {
        $this->resetErrorBag();
        $booking = Booking::query()->findOrFail((int) $this->detailId);

        try {
            $decide->reject($booking, $this->reason, $this->actor());
        } catch (ValidationException $e) {
            $this->addError('reason', (string) collect($e->errors())->flatten()->first());

            return;
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return;
        }

        Flux::modal('booking-detail')->close();
        Flux::toast("Permintaan ditolak: {$booking->title}.");
    }

    public function cancel(int $id, CancelBooking $cancel): void
    {
        $cancel->handle(Booking::query()->findOrFail($id), $this->actor());
        Flux::modal('booking-detail')->close();
        Flux::toast('Pemakaian ruang dibatalkan.');
    }

    public function render(): View
    {
        $user = $this->actor();
        $start = $this->weekStart();
        $end = $start->addWeek();
        $rooms = Room::query()->orderBy('name')->get();
        $shownRooms = $this->roomFilter !== '' ? $rooms->where('id', (int) $this->roomFilter)->values() : $rooms;

        $pending = Booking::query()->with(['room', 'requester:id,name'])
            ->where('status', BookingStatus::Pending->value)->where('starts_at', '>', now())
            ->orderBy('starts_at')->get();

        $list = null;
        if ($this->tab === 'daftar') {
            $list = Booking::query()->with(['room', 'requester:id,name', 'approver:id,name'])
                ->when(! $this->isApprover(), fn ($q) => $q->where('requester_id', $user->id))
                ->when($this->isApprover() && $this->statusFilter !== 'semua', fn ($q) => $q->where('status', $this->statusFilter))
                ->orderByDesc('starts_at')
                ->paginate(15);
        }

        return view('livewire.lab.room-schedule', [
            'approver' => $this->isApprover(),
            'rooms' => $rooms,
            'shownRooms' => $shownRooms,
            'days' => collect(range(0, 6))->map(fn (int $i) => $start->addDays($i)),
            'cells' => $this->cells($start, $end),
            'pending' => $pending,
            'overlaps' => $pending->mapWithKeys(fn (Booking $b) => [$b->id => $pending->filter(
                fn (Booking $o) => $o->id !== $b->id && $o->room_id === $b->room_id && $o->starts_at < $b->ends_at && $o->ends_at > $b->starts_at,
            )->count()]),
            'myPendingCount' => $pending->where('requester_id', $user->id)->count(),
            'list' => $list,
            'detail' => $this->detailId ? Booking::query()->with(['room', 'requester:id,name', 'approver:id,name'])->find($this->detailId) : null,
            'purposes' => BookingPurpose::cases(),
            'weekLabel' => $start->translatedFormat('d M').' – '.$end->subDay()->translatedFormat('d M Y'),
        ])->title(match ($this->routeName) {
            'lecturer.bookings' => 'Pemakaian Ruang',
            default => 'Jadwal Ruang',
        });
    }

    /**
     * Isi grid ruang × hari. Setiap kejadian: sesi praktikum atau booking (menunggu/disetujui).
     * Kejadian yang beririsan di ruang yang sama ditandai bentrok.
     *
     * @return array<int, array<string, list<array<string, mixed>>>>
     */
    private function cells(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $events = collect();

        $sessions = PracticumSession::query()->with(['practicumClass.course', 'practicumClass.lecturer:id,name', 'scenario:id,title'])
            ->whereNotNull('room_id')->where('starts_at', '<', $end)->where('ends_at', '>', $start)->get();

        foreach ($sessions as $session) {
            $events->push([
                'kind' => 'session',
                'id' => $session->id,
                'room_id' => (int) $session->room_id,
                'starts_at' => $session->starts_at,
                'ends_at' => $session->ends_at,
                'title' => "{$session->practicumClass->course->code} {$session->practicumClass->name}",
                'subtitle' => $session->scenario->title,
                'who' => $session->practicumClass->lecturer->name,
                'status' => $session->status->label(),
                'tone' => 'info',
                'hard' => true,
            ]);
        }

        $bookings = Booking::query()->with('requester:id,name')
            ->whereIn('status', BookingStatus::active())->where('starts_at', '<', $end)->where('ends_at', '>', $start)->get();

        foreach ($bookings as $booking) {
            $events->push([
                'kind' => 'booking',
                'id' => $booking->id,
                'room_id' => $booking->room_id,
                'starts_at' => $booking->starts_at,
                'ends_at' => $booking->ends_at,
                'title' => (string) $booking->title,
                'subtitle' => $booking->purpose->label(),
                'who' => $booking->requester->name,
                'status' => $booking->status->label(),
                'tone' => $booking->status->color(),
                'hard' => $booking->status === BookingStatus::Approved,
            ]);
        }

        $cells = [];
        foreach ($events->groupBy(fn (array $e) => $e['room_id'].'|'.$e['starts_at']->toDateString()) as $key => $group) {
            [$roomId, $day] = explode('|', (string) $key);
            $cells[(int) $roomId][$day] = $this->markConflicts($group->sortBy(fn (array $e) => $e['starts_at']->getTimestamp())->values());
        }

        return $cells;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $events
     * @return list<array<string, mixed>>
     */
    private function markConflicts(Collection $events): array
    {
        $marked = [];
        foreach ($events as $i => $event) {
            $event['conflict'] = $events->contains(fn (array $other, int $j) => $j !== $i
                && ($event['hard'] || $other['hard'])
                && $event['starts_at'] < $other['ends_at'] && $event['ends_at'] > $other['starts_at']);
            $marked[] = $event;
        }

        return $marked;
    }

    private function weekStart(): CarbonImmutable
    {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->week) === 1 ? CarbonImmutable::parse($this->week) : CarbonImmutable::now();

        return $date->startOfWeek();
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

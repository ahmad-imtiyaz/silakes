<?php

namespace App\Livewire\Lab;

use App\Actions\Lab\SaveLogbookEntry;
use App\Enums\AppRole;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\LogbookEntry;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Logbook pemakaian lab (Lampiran 3). Isian sesi praktikum dibuat otomatis saat sesi ditutup; pemakaian lain
 * diisi manual. Laboran mengelola & memaraf (/lab/logbook), Kepala Lab melihat semua (/admin/logbook),
 * dosen melihat sesi yang ia ampu (/dosen/logbook).
 */
#[Title('Logbook Lab')]
class LogbookIndex extends Component
{
    use WithPagination;

    public const ROUTES = ['lab.logbook' => 'lab', 'admin.logbook' => 'admin', 'lecturer.logbook' => 'lecturer'];

    #[Locked]
    public string $scope = 'lab';

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $entryId = null;

    #[Locked]
    public bool $entryFromSession = false;

    public string $bookingId = '';

    public string $date = '';

    public string $startTime = '';

    public string $endTime = '';

    public string $roomId = '';

    public string $activity = '';

    public string $picId = '';

    public string $studentCount = '0';

    public string $equipmentUsed = '';

    public string $conditionStart = '';

    public string $conditionEnd = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', LogbookEntry::class);

        $route = (string) request()->route()?->getName();
        $user = $this->actor();
        $this->scope = self::ROUTES[$route] ?? match (true) {
            $user->hasRole(AppRole::Laboran->value) => 'lab',
            $user->hasRole(AppRole::KepalaLab->value) => 'admin',
            default => 'lecturer',
        };
        abort_if($this->scope === 'lab' && ! Gate::allows('manage', LogbookEntry::class), 403);
        $this->month = $this->validMonth($this->month) ?? now()->format('Y-m');
    }

    public function updatedMonth(): void
    {
        $this->month = $this->validMonth($this->month) ?? now()->format('Y-m');
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function shiftMonth(int $months): void
    {
        $this->month = CarbonImmutable::createFromFormat('Y-m-d', $this->month.'-01')->addMonthsNoOverflow($months)->format('Y-m');
        $this->resetPage();
    }

    public function openForm(?int $id = null): void
    {
        $this->guard();
        $this->resetValidation();

        $entry = $id !== null ? LogbookEntry::query()->findOrFail($id) : null;
        if ($entry !== null) {
            Gate::authorize('update', $entry);
        }

        $this->entryId = $entry?->id;
        $this->entryFromSession = $entry?->practicum_session_id !== null;
        $this->bookingId = (string) $entry?->booking_id;
        $this->date = ($entry->started_at ?? now())->format('Y-m-d');
        $this->startTime = $entry?->started_at->format('H:i') ?? '08:00';
        $this->endTime = $entry?->ended_at?->format('H:i') ?? '10:00';
        $this->roomId = (string) $entry?->room_id;
        $this->activity = (string) $entry?->activity;
        $this->picId = (string) $entry?->pic_id;
        $this->studentCount = (string) ($entry->student_count ?? 0);
        $this->equipmentUsed = (string) $entry?->equipment_used;
        $this->conditionStart = (string) $entry?->condition_start;
        $this->conditionEnd = (string) $entry?->condition_end;

        Flux::modal('logbook-form')->show();
    }

    /**
     * Memilih pemesanan ruang mengisi otomatis tanggal, jam, ruang, kegiatan, pemohon, dan peserta.
     */
    public function updatedBookingId(): void
    {
        $booking = $this->bookingId !== '' ? Booking::query()->find((int) $this->bookingId) : null;
        if ($booking === null || $this->entryFromSession) {
            return;
        }

        $this->date = $booking->starts_at->format('Y-m-d');
        $this->startTime = $booking->starts_at->format('H:i');
        $this->endTime = $booking->ends_at->format('H:i');
        $this->roomId = (string) $booking->room_id;
        $this->activity = $booking->title ?? $booking->purpose->label();
        $this->picId = (string) $booking->requester_id;
        $this->studentCount = (string) $booking->attendees;
    }

    public function save(SaveLogbookEntry $save): void
    {
        $this->guard();
        $this->resetErrorBag();

        try {
            $save->handle([
                'bookingId' => $this->bookingId,
                'date' => $this->date,
                'startTime' => $this->startTime,
                'endTime' => $this->endTime,
                'roomId' => $this->roomId,
                'activity' => $this->activity,
                'picId' => $this->picId,
                'studentCount' => $this->studentCount,
                'equipmentUsed' => $this->equipmentUsed,
                'conditionStart' => $this->conditionStart,
                'conditionEnd' => $this->conditionEnd,
            ], $this->entryId ? LogbookEntry::query()->findOrFail($this->entryId) : null, $this->actor());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return;
        }

        Flux::modal('logbook-form')->close();
        Flux::toast($this->entryId ? 'Logbook diperbarui.' : 'Isian logbook ditambahkan.', variant: 'success');
    }

    public function sign(int $id, SaveLogbookEntry $save): void
    {
        $this->guard();
        $save->sign(LogbookEntry::query()->findOrFail($id), $this->actor());
        Flux::toast('Logbook diparaf. Isian ini tidak bisa diubah lagi.', variant: 'success');
    }

    public function render(): View
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d', $this->month.'-01')->startOfMonth();
        $term = trim($this->search);
        $entries = LogbookEntry::query()->with(['room:id,name', 'pic:id,name', 'signer:id,name'])
            ->whereBetween('started_at', [$start, $start->endOfMonth()])
            ->when($this->scope === 'lecturer', fn (Builder $q) => $q->where('pic_id', auth()->id()))
            ->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('activity', 'like', "%{$term}%")->orWhereHas('pic', fn (Builder $p) => $p->where('name', 'like', "%{$term}%"))))
            ->orderBy('started_at');

        return view('livewire.lab.logbook-index', [
            'entries' => (clone $entries)->paginate(20),
            'totals' => [
                'entries' => (clone $entries)->count(),
                'students' => (int) (clone $entries)->sum('student_count'),
                'unsigned' => (clone $entries)->whereNull('signed_by')->count(),
            ],
            'monthLabel' => $start->translatedFormat('F Y'),
            'canManage' => $this->scope === 'lab',
            'rooms' => Room::query()->orderBy('name')->get(['id', 'name']),
            'pics' => User::query()->where('is_active', true)->whereHas('roles', fn ($q) => $q->whereIn('name', [AppRole::Dosen->value, AppRole::Laboran->value, AppRole::KepalaLab->value]))->orderBy('name')->get(['id', 'name']),
            'bookings' => $this->scope === 'lab'
                ? Booking::query()->with('room:id,name')->where('status', BookingStatus::Approved)->whereNull('practicum_session_id')
                    ->where('starts_at', '<=', now())->where('starts_at', '>=', now()->subDays(60))->latest('starts_at')->get()
                : collect(),
        ])->title($this->scope === 'lecturer' ? 'Logbook Sesi Saya' : 'Logbook Lab');
    }

    private function guard(): void
    {
        abort_unless($this->scope === 'lab', 403);
        Gate::authorize('manage', LogbookEntry::class);
    }

    private function validMonth(string $value): ?string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1 ? $value : null;
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}

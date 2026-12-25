<?php

use App\Actions\Lab\CancelBooking;
use App\Actions\Lab\DecideBooking;
use App\Actions\Lab\RequestBooking;
use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Lab\RoomSchedule;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomAvailability;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->room = Room::query()->create(['name' => 'Ruang Praktik Terpadu', 'capacity' => 20, 'area_m2' => 50]);
    $this->lecturer = User::factory()->dosen()->create(['name' => 'Dosen Pemohon']);
    $this->lab = User::factory()->laboran()->create();
    $this->date = now()->addDays(3)->toDateString();
});

function bookingInput(array $overrides = []): array
{
    return [
        'title' => 'Pelatihan SIMRS',
        'purpose' => 'training',
        'roomId' => test()->room->id,
        'date' => test()->date,
        'startTime' => '09:00',
        'endTime' => '11:00',
        'attendees' => 12,
        ...$overrides,
    ];
}

it('dosen mengajukan (menunggu), laboran memesan langsung (disetujui)', function () {
    $request = app(RequestBooking::class)->handle(bookingInput(), $this->lecturer);
    expect($request->status)->toBe(BookingStatus::Pending)->and($request->approved_by)->toBeNull();

    $direct = app(RequestBooking::class)->handle(bookingInput(['title' => 'Rapat lab', 'startTime' => '13:00', 'endTime' => '14:00']), $this->lab, approveNow: true);
    expect($direct->status)->toBe(BookingStatus::Approved)->and($direct->approved_by)->toBe($this->lab->id);

    expect(fn () => app(RequestBooking::class)->handle(bookingInput(), $this->lecturer, approveNow: true))->toThrow(AuthorizationException::class)
        ->and(fn () => app(RequestBooking::class)->handle(bookingInput(), User::factory()->mahasiswa()->create()))->toThrow(AuthorizationException::class);
});

it('menolak bentrok dengan booking disetujui dan sesi praktikum; jam bersambung boleh', function () {
    app(RequestBooking::class)->handle(bookingInput(), $this->lab, approveNow: true);

    expect(fn () => app(RequestBooking::class)->handle(bookingInput(['startTime' => '10:00', 'endTime' => '12:00']), $this->lecturer))
        ->toThrow(BusinessRuleException::class, 'Ruang Praktik Terpadu sudah dipesan pada 09:00–11:00.');

    // Tepat bersambung (mulai 11:00) tidak dianggap bentrok.
    expect(app(RequestBooking::class)->handle(bookingInput(['startTime' => '11:00', 'endTime' => '12:00']), $this->lecturer)->status)->toBe(BookingStatus::Pending);

    $session = createPracticumSession();
    $session->update(['room_id' => $this->room->id, 'starts_at' => $this->date.' 13:00', 'ends_at' => $this->date.' 14:40']);
    expect(fn () => app(RequestBooking::class)->handle(bookingInput(['startTime' => '14:00', 'endTime' => '15:00']), $this->lecturer))
        ->toThrow(BusinessRuleException::class, 'sudah dipakai TST-001 Kelas Uji pada 13:00–14:40');
});

it('menolak peserta melebihi kapasitas ruang dan tanggal yang sudah lewat', function () {
    expect(fn () => app(RequestBooking::class)->handle(bookingInput(['attendees' => 25]), $this->lecturer))
        ->toThrow(BusinessRuleException::class, 'Ruang Praktik Terpadu berkapasitas 20 orang, sedangkan peserta 25 orang.');

    expect(fn () => app(RequestBooking::class)->handle(bookingInput(['date' => now()->subDay()->toDateString()]), $this->lecturer))
        ->toThrow(ValidationException::class);
});

it('persetujuan memeriksa ulang bentrok: dari dua permintaan yang beririsan hanya satu yang bisa disetujui', function () {
    $first = app(RequestBooking::class)->handle(bookingInput(), $this->lecturer);
    $second = app(RequestBooking::class)->handle(bookingInput(['title' => 'Praktikum tambahan', 'startTime' => '10:00', 'endTime' => '11:40']), User::factory()->dosen()->create());

    app(DecideBooking::class)->approve($first, $this->lab);
    expect($first->refresh()->status)->toBe(BookingStatus::Approved)->and($first->decided_at)->not->toBeNull();

    expect(fn () => app(DecideBooking::class)->approve($second, $this->lab))->toThrow(BusinessRuleException::class, 'sudah dipesan pada 09:00–11:00');
    expect(fn () => app(DecideBooking::class)->approve($second, $this->lecturer))->toThrow(AuthorizationException::class);

    // Menolak wajib beralasan.
    expect(fn () => app(DecideBooking::class)->reject($second, '', $this->lab))->toThrow(ValidationException::class);
    app(DecideBooking::class)->reject($second, 'Ruang sudah dipakai pelatihan. Silakan pilih hari lain.', $this->lab);
    expect($second->refresh()->status)->toBe(BookingStatus::Rejected)->and($second->decision_note)->toContain('hari lain');

    // Yang sudah diputuskan tidak bisa diputuskan lagi.
    expect(fn () => app(DecideBooking::class)->approve($second, $this->lab))->toThrow(BusinessRuleException::class, 'sudah Ditolak');
});

it('membatalkan: pemohon dan laboran boleh, dosen lain tidak; booking batal membebaskan ruang', function () {
    $booking = app(RequestBooking::class)->handle(bookingInput(), $this->lab, approveNow: true);
    $own = app(RequestBooking::class)->handle(bookingInput(['startTime' => '13:00', 'endTime' => '14:00']), $this->lecturer);

    expect(fn () => app(CancelBooking::class)->handle($own, User::factory()->dosen()->create()))->toThrow(AuthorizationException::class);
    app(CancelBooking::class)->handle($own, $this->lecturer);
    app(CancelBooking::class)->handle($booking, $this->lab);

    expect($booking->refresh()->status)->toBe(BookingStatus::Cancelled)
        ->and(app(RequestBooking::class)->handle(bookingInput(), $this->lecturer)->status)->toBe(BookingStatus::Pending);
});

it('menjadwalkan sesi praktikum menolak ruang yang sudah dipesan', function () {
    app(RequestBooking::class)->handle(bookingInput(), $this->lab, approveNow: true);

    expect(RoomAvailability::label($this->room))->toBe('Ruang Praktik Terpadu');
    expect(fn () => RoomAvailability::ensureFree($this->room, now()->parse($this->date.' 10:00'), now()->parse($this->date.' 12:00')))
        ->toThrow(BusinessRuleException::class, 'sudah dipesan pada 09:00–11:00');
});

it('halaman jadwal: akses per peran, grid minggu, ajukan dan setujui lewat layar', function () {
    $this->actingAs($this->lab)->get(route('lab.schedule'))->assertOk()->assertSee('Jadwal Ruang');
    $this->actingAs($this->lecturer)->get(route('lecturer.bookings'))->assertOk()->assertSee('Pemakaian Ruang');
    $this->actingAs(User::factory()->kepalaLab()->create())->get(route('admin.schedule'))->assertOk();
    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('lecturer.bookings'))->assertForbidden();

    Livewire::actingAs($this->lecturer)->test(RoomSchedule::class)
        ->call('openCreate', $this->room->id, $this->date)
        ->assertSet('roomId', (string) $this->room->id)
        ->set('title', 'Praktikum tambahan')
        ->set('attendees', '30')
        ->call('save')
        ->assertHasErrors('roomId')
        ->set('attendees', '15')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Praktikum tambahan')
        ->assertSee('Menunggu');

    $booking = Booking::query()->where('title', 'Praktikum tambahan')->firstOrFail();

    Livewire::actingAs($this->lab)->test(RoomSchedule::class, ['routeName' => 'lab.schedule'])
        ->assertSee('1 permintaan menunggu persetujuan')
        ->call('showDetail', $booking->id)
        ->call('reject')
        ->assertHasErrors('reason')
        ->call('approve', $booking->id);

    expect($booking->refresh()->status)->toBe(BookingStatus::Approved);
});

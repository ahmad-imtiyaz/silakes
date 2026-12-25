<?php

use App\Actions\Lab\RunChecklist;
use App\Actions\Lab\SaveLogbookEntry;
use App\Actions\Practicum\CloseSession;
use App\Enums\ChecklistType;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Lab\ActivityReport;
use App\Livewire\Lab\ActivityReportPage;
use App\Livewire\Lab\ChecklistIndex;
use App\Livewire\Lab\LogbookIndex;
use App\Models\Attendance;
use App\Models\ChecklistTemplate;
use App\Models\LogbookEntry;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->lab = User::factory()->laboran()->create(['name' => 'Laboran Satu']);
    $this->room = Room::query()->create(['name' => 'Ruang Praktik Terpadu', 'capacity' => 20, 'area_m2' => 50]);
    $this->readiness = ChecklistTemplate::query()->create(['type' => ChecklistType::Readiness, 'name' => 'Kesiapan', 'items' => ['Ruang bersih', 'Komputer menyala']]);
    $this->closing = ChecklistTemplate::query()->create(['type' => ChecklistType::Closing, 'name' => 'Penutupan', 'items' => ['Alat dikembalikan', 'Akun keluar']]);
    $this->k3 = ChecklistTemplate::query()->create(['type' => ChecklistType::K3, 'name' => 'K3', 'items' => ['APAR tersedia', 'P3K lengkap']]);
});

it('checklist: butir yang belum terpenuhi wajib dicatat; jenis dan sasaran harus cocok', function () {
    $session = createPracticumSession();

    expect(fn () => app(RunChecklist::class)->handle($this->readiness, $session, [['ok' => true], ['ok' => false]], $this->lab))
        ->toThrow(ValidationException::class, 'Butir yang belum terpenuhi wajib diberi catatan.');

    $run = app(RunChecklist::class)->handle($this->readiness, $session, [['ok' => true], ['ok' => false, 'note' => 'PC 4 mati']], $this->lab);
    expect($run->all_ok)->toBeFalse()->and($run->results[1])->toBe(['item' => 'Komputer menyala', 'ok' => false, 'note' => 'PC 4 mati']);

    expect(fn () => app(RunChecklist::class)->handle($this->k3, $session, [], $this->lab))->toThrow(BusinessRuleException::class, 'per ruang')
        ->and(fn () => app(RunChecklist::class)->handle($this->readiness, $this->room, [], $this->lab))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(RunChecklist::class)->handle($this->k3, $this->room, [], User::factory()->kepalaLab()->create()))->toThrow(AuthorizationException::class);

    $k3 = app(RunChecklist::class)->handle($this->k3, $this->room, [['ok' => true], ['ok' => true]], $this->lab);
    expect($k3->all_ok)->toBeTrue()->and($k3->runnable->is($this->room))->toBeTrue();

    // Penutupan baru bisa setelah kegiatan dimulai.
    $session->update(['starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
    expect(fn () => app(RunChecklist::class)->handle($this->closing, $session->fresh(), [['ok' => true], ['ok' => true]], $this->lab))
        ->toThrow(BusinessRuleException::class, 'setelah kegiatan dimulai');
});

it('menutup sesi membuat logbook otomatis (Lampiran 3) dengan kondisi dari checklist', function () {
    $session = createPracticumSession();
    $session->update(['room_id' => $this->room->id, 'status' => SessionStatus::Running, 'starts_at' => now()->subHours(2), 'ends_at' => now()->subMinutes(10)]);
    $student = User::factory()->mahasiswa()->create();
    Attendance::query()->create(['practicum_session_id' => $session->id, 'user_id' => $student->id, 'checked_in_at' => now()->subHours(2), 'method' => 'code']);

    app(RunChecklist::class)->handle($this->readiness, $session, [['ok' => true], ['ok' => true]], $this->lab);
    app(CloseSession::class)->handle($session->fresh(), $session->practicumClass->lecturer);

    $entry = LogbookEntry::query()->where('practicum_session_id', $session->id)->sole();
    expect($entry->room_id)->toBe($this->room->id)
        ->and($entry->pic_id)->toBe($session->practicumClass->lecturer_id)
        ->and($entry->student_count)->toBe(1)
        ->and($entry->activity)->toContain('Praktikum')->toContain($session->scenario->title)
        ->and($entry->condition_start)->toBe('Baik (semua butir checklist terpenuhi)')
        ->and($entry->condition_end)->toBeNull();

    // Checklist penutupan sesudahnya mengisi kondisi akhir.
    app(RunChecklist::class)->handle($this->closing, $session->fresh(), [['ok' => true], ['ok' => false, 'note' => 'Satu akun belum keluar']], $this->lab);
    expect($entry->fresh()->condition_end)->toBe('Ada catatan: Akun keluar: Satu akun belum keluar');

    // Setelah diparaf, isian terkunci.
    app(SaveLogbookEntry::class)->sign($entry->fresh(), $this->lab);
    expect(fn () => app(SaveLogbookEntry::class)->sign($entry->fresh(), $this->lab))->toThrow(AuthorizationException::class);
    app(RunChecklist::class)->handle($this->closing, $session->fresh(), [['ok' => true], ['ok' => true]], $this->lab);
    expect($entry->fresh()->condition_end)->toBe('Ada catatan: Akun keluar: Satu akun belum keluar');
});

it('logbook manual: diisi laboran untuk kegiatan yang sudah berlangsung', function () {
    $input = ['date' => today()->subDay()->toDateString(), 'startTime' => '09:00', 'endTime' => '11:00', 'roomId' => $this->room->id, 'activity' => 'Pelatihan asisten', 'studentCount' => 8];

    $entry = app(SaveLogbookEntry::class)->handle($input, null, $this->lab);
    expect($entry->started_at->format('H:i'))->toBe('09:00')->and($entry->ended_at->format('H:i'))->toBe('11:00')->and($entry->student_count)->toBe(8);

    expect(fn () => app(SaveLogbookEntry::class)->handle([...$input, 'date' => today()->addDay()->toDateString()], null, $this->lab))->toThrow(ValidationException::class)
        ->and(fn () => app(SaveLogbookEntry::class)->handle([...$input, 'endTime' => '08:00'], null, $this->lab))->toThrow(ValidationException::class)
        ->and(fn () => app(SaveLogbookEntry::class)->handle($input, null, User::factory()->kepalaLab()->create()))->toThrow(AuthorizationException::class);
});

it('laporan kegiatan menghitung sesi, kehadiran, checklist, dan logbook pada periode', function () {
    $session = createPracticumSession();
    $session->update(['room_id' => $this->room->id, 'status' => SessionStatus::Closed, 'starts_at' => now()->startOfMonth()->addDays(2)->setTime(8, 0), 'ends_at' => now()->startOfMonth()->addDays(2)->setTime(10, 0)]);
    Attendance::query()->create(['practicum_session_id' => $session->id, 'user_id' => User::factory()->mahasiswa()->create()->id, 'checked_in_at' => now(), 'method' => 'code']);
    app(RunChecklist::class)->handle($this->readiness, $session, [['ok' => true], ['ok' => true]], $this->lab);

    $report = ActivityReport::for(CarbonImmutable::now()->startOfMonth(), CarbonImmutable::now()->endOfMonth());

    expect($report->get('sessions.planned'))->toBe(1)
        ->and($report->get('sessions.held'))->toBe(1)
        ->and($report->get('sessions.attendance'))->toBe(1)
        ->and($report->get('checklists.readiness'))->toBe(1)
        ->and(collect($report->get('rooms'))->firstWhere('name', 'Ruang Praktik Terpadu')['hours'])->toBe(2.0);

    // Bulan lain tidak ikut dihitung.
    expect(ActivityReport::for(CarbonImmutable::now()->addMonths(2)->startOfMonth(), CarbonImmutable::now()->addMonths(2)->endOfMonth())->get('sessions.planned'))->toBe(0);
});

it('halaman checklist, logbook, laporan dan versi cetaknya dibatasi per peran', function () {
    $head = User::factory()->kepalaLab()->create();
    $lecturer = User::factory()->dosen()->create();

    foreach (['lab.checklist', 'lab.logbook', 'lab.report', 'lab.logbook.print', 'lab.report.print'] as $route) {
        $this->actingAs($this->lab)->get(route($route))->assertOk();
        $this->actingAs($lecturer)->get(route($route))->assertForbidden();
    }
    foreach (['admin.checklist', 'admin.logbook', 'admin.report', 'admin.report.print'] as $route) {
        $this->actingAs($head)->get(route($route))->assertOk();
    }
    $this->actingAs($lecturer)->get(route('lecturer.logbook'))->assertOk()->assertSee('Logbook Sesi Saya');
    $this->actingAs($lecturer)->get(route('lecturer.logbook.print'))->assertOk();
    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('lecturer.logbook'))->assertForbidden();
});

it('alur Livewire: isi checklist K3, tambah dan paraf logbook, laporan per bulan', function () {
    Livewire::actingAs($this->lab)->test(ChecklistIndex::class)
        ->assertSee('Ruang Praktik Terpadu')
        ->call('openRun', 'k3', 'room', $this->room->id)
        ->set('answers.0.ok', true)
        ->call('save')->assertHasErrors('answers.1.note')
        ->call('checkAll')->call('save')->assertHasNoErrors()
        ->assertSee('Aman');

    Livewire::actingAs(User::factory()->kepalaLab()->create())->test(ChecklistIndex::class)
        ->call('openRun', 'k3', 'room', $this->room->id)->assertForbidden();

    $lecturer = User::factory()->dosen()->create(['name' => 'Dosen PIC']);
    Livewire::actingAs($this->lab)->test(LogbookIndex::class)
        ->call('openForm')
        ->set('date', today()->toDateString())->set('startTime', '00:00')->set('endTime', '00:30')
        ->set('roomId', (string) $this->room->id)->set('activity', 'Rapat persiapan praktikum')->set('picId', (string) $lecturer->id)->set('studentCount', '3')
        ->call('save')->assertHasNoErrors()
        ->assertSee('Rapat persiapan praktikum');

    $entry = LogbookEntry::query()->sole();
    Livewire::actingAs($this->lab)->test(LogbookIndex::class)->call('sign', $entry->id)->assertSee('Laboran Satu');
    expect($entry->fresh()->isSigned())->toBeTrue();

    // Dosen hanya melihat isian yang ia menjadi PIC-nya.
    Livewire::actingAs($lecturer)->test(LogbookIndex::class)->assertSee('Rapat persiapan praktikum');
    Livewire::actingAs(User::factory()->dosen()->create())->test(LogbookIndex::class)->assertDontSee('Rapat persiapan praktikum');

    Livewire::actingAs($this->lab)->test(ActivityReportPage::class)
        ->assertSee('Laporan Kegiatan Lab')->assertSee('Isian logbook (diparaf)')
        ->call('shiftMonth', -1)->assertSet('mode', 'bulan');
});

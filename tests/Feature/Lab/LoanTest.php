<?php

use App\Actions\Lab\ProcessLoan;
use App\Actions\Lab\ReportDamage;
use App\Actions\Lab\RequestLoan;
use App\Enums\DamageStatus;
use App\Enums\ItemCondition;
use App\Enums\LoanStatus;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Lab\LoanIndex;
use App\Livewire\Lab\LoanRequestPage;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use App\Models\Loan;
use App\Models\User;
use App\Support\LoanAvailability;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2027-02-15 08:00:00');
    $this->lab = User::factory()->laboran()->create(['name' => 'Laboran Satu']);
    $this->student = User::factory()->mahasiswa()->create(['name' => 'Capa Mahasiswa']);
    $this->item = InventoryItem::query()->create(['code' => 'U03-001', 'name' => 'Laptop', 'quantity' => 3, 'condition' => ItemCondition::Good, 'qr_label' => 'U03-001']);
});

afterEach(fn () => Carbon::setTestNow());

function loanInput(array $overrides = []): array
{
    return ['quantity' => 1, 'purpose' => 'Latihan olah data kelompok', 'startsAt' => '2027-02-16T09:00', 'dueAt' => '2027-02-16T12:00', ...$overrides];
}

function requestLoan(User $user, array $overrides = []): Loan
{
    return app(RequestLoan::class)->handle(test()->item, loanInput($overrides), $user, $user);
}

it('mahasiswa dan dosen mengajukan; laboran dan Kepala Lab tidak lewat jalur pengajuan', function () {
    $loan = requestLoan($this->student);
    expect($loan->status)->toBe(LoanStatus::Requested)->and($loan->borrower_id)->toBe($this->student->id);

    expect(requestLoan(User::factory()->dosen()->create())->status)->toBe(LoanStatus::Requested);
    expect(fn () => requestLoan(User::factory()->kepalaLab()->create()))->toThrow(AuthorizationException::class);
});

it('stok dihitung per rentang waktu: yang disetujui/dipinjam dan rusak berat mengurangi', function () {
    $first = requestLoan($this->student, ['quantity' => 2]);

    // Masih "menunggu" belum memakai stok.
    expect(LoanAvailability::for($this->item, Carbon::parse('2027-02-16 10:00'), Carbon::parse('2027-02-16 11:00')))->toBe(3);

    app(ProcessLoan::class)->approve($first, $this->lab);
    expect(LoanAvailability::for($this->item, Carbon::parse('2027-02-16 10:00'), Carbon::parse('2027-02-16 11:00')))->toBe(1)
        // Setelah batas kembali, stok kembali penuh.
        ->and(LoanAvailability::for($this->item, Carbon::parse('2027-02-16 12:00'), Carbon::parse('2027-02-16 14:00')))->toBe(3);

    expect(fn () => requestLoan(User::factory()->mahasiswa()->create(), ['quantity' => 2, 'startsAt' => '2027-02-16T11:00', 'dueAt' => '2027-02-16T13:00']))
        ->toThrow(BusinessRuleException::class, 'Hanya tersisa 1 unit pada waktu itu.');

    // Laporan rusak berat yang belum selesai mengurangi stok.
    app(ReportDamage::class)->handle($this->item, ['severity' => 'major', 'quantity' => 1, 'description' => 'Laptop nomor 3 mati total.'], null, $this->student);
    expect(LoanAvailability::now($this->item))->toBe(2);

    // Alat sedang diperbaiki tidak bisa dipinjam sama sekali.
    $this->item->update(['condition' => ItemCondition::InService]);
    expect(LoanAvailability::now($this->item))->toBe(0)
        ->and(fn () => requestLoan($this->student, ['startsAt' => '2027-02-20T09:00', 'dueAt' => '2027-02-20T10:00']))->toThrow(BusinessRuleException::class, 'sedang Diperbaiki');
});

it('menolak waktu yang tidak masuk akal dan alat yang tidak dipinjamkan', function () {
    expect(fn () => requestLoan($this->student, ['startsAt' => '2027-02-14T09:00', 'dueAt' => '2027-02-14T12:00']))->toThrow(BusinessRuleException::class, 'Waktu ambil sudah lewat')
        ->and(fn () => requestLoan($this->student, ['dueAt' => '2027-02-16T08:00']))->toThrow(BusinessRuleException::class, 'Batas kembali harus setelah waktu ambil')
        ->and(fn () => requestLoan($this->student, ['dueAt' => '2027-03-10T09:00']))->toThrow(BusinessRuleException::class, 'paling lama 14 hari')
        ->and(fn () => requestLoan($this->student, ['quantity' => 4]))->toThrow(ValidationException::class)
        ->and(fn () => requestLoan($this->student, ['purpose' => 'x']))->toThrow(ValidationException::class);

    $this->item->update(['is_loanable' => false]);
    expect(fn () => requestLoan($this->student))->toThrow(BusinessRuleException::class, 'tidak untuk dipinjamkan');
});

it('alur lengkap: setujui → serahkan → terima kembali; tidak bisa melompati status', function () {
    $loan = requestLoan($this->student);

    expect(fn () => app(ProcessLoan::class)->receive($loan, ['condition' => 'good'], $this->lab))->toThrow(BusinessRuleException::class)
        ->and(fn () => app(ProcessLoan::class)->approve($loan, User::factory()->kepalaLab()->create()))->toThrow(AuthorizationException::class);

    app(ProcessLoan::class)->approve($loan, $this->lab);
    expect($loan->fresh()->status)->toBe(LoanStatus::Approved);

    // Diserahkan lebih awal: waktu ambil disesuaikan ke saat penyerahan.
    app(ProcessLoan::class)->handOver($loan->fresh(), $this->lab);
    $loan->refresh();
    expect($loan->status)->toBe(LoanStatus::Borrowed)
        ->and($loan->starts_at->toDateTimeString())->toBe('2027-02-15 08:00:00')
        ->and($loan->handed_over_by)->toBe($this->lab->id);

    Carbon::setTestNow('2027-02-16 13:00:00');
    expect($loan->isOverdue())->toBeTrue();
    // Alat terlambat tetap dihitung keluar.
    expect(LoanAvailability::now($this->item))->toBe(2);

    app(ProcessLoan::class)->receive($loan, ['condition' => 'good', 'note' => 'Lengkap.'], $this->lab);
    $loan->refresh();
    expect($loan->status)->toBe(LoanStatus::Returned)
        ->and($loan->return_condition)->toBe(ItemCondition::Good)
        ->and($loan->damage_report_id)->toBeNull()
        ->and(LoanAvailability::now($this->item))->toBe(3);
    $this->assertDatabaseHas('activity_log', ['event' => 'loan_returned', 'description' => 'Alat dikembalikan Capa Mahasiswa (terlambat), kondisi Baik: U03-001 Laptop (1 unit)']);
});

it('alat yang kembali rusak otomatis menjadi laporan kerusakan', function () {
    $loan = requestLoan($this->student);
    app(ProcessLoan::class)->handOver($loan, $this->lab);

    expect(fn () => app(ProcessLoan::class)->receive($loan->fresh(), ['condition' => 'minor_damage', 'note' => ''], $this->lab))->toThrow(ValidationException::class)
        ->and(fn () => app(ProcessLoan::class)->receive($loan->fresh(), ['condition' => 'in_service'], $this->lab))->toThrow(ValidationException::class);

    app(ProcessLoan::class)->receive($loan->fresh(), ['condition' => 'minor_damage', 'note' => 'Engsel layar longgar.'], $this->lab);

    $report = DamageReport::query()->sole();
    expect($loan->fresh()->damage_report_id)->toBe($report->id)
        ->and($report->status)->toBe(DamageStatus::Reported)
        ->and($report->reporter_id)->toBe($this->lab->id)
        ->and($report->description)->toContain('Dikembalikan rusak oleh Capa Mahasiswa')->toContain('Engsel layar longgar.');
});

it('tolak wajib beralasan; peminjam bisa batal sebelum diambil; persetujuan cek ulang stok dan batas waktu', function () {
    $loan = requestLoan($this->student);
    expect(fn () => app(ProcessLoan::class)->reject($loan, 'no', $this->lab))->toThrow(ValidationException::class);
    app(ProcessLoan::class)->reject($loan, 'Laptop dipakai ujian hari itu.', $this->lab);
    expect($loan->fresh()->status)->toBe(LoanStatus::Rejected);

    $mine = requestLoan($this->student);
    expect(fn () => app(ProcessLoan::class)->cancel($mine, User::factory()->mahasiswa()->create()))->toThrow(AuthorizationException::class);
    app(ProcessLoan::class)->cancel($mine, $this->student);
    expect($mine->fresh()->status)->toBe(LoanStatus::Cancelled);

    // Dua permintaan menunggu melebihi stok: yang kedua gagal disetujui.
    $a = requestLoan($this->student, ['quantity' => 2]);
    $b = requestLoan(User::factory()->mahasiswa()->create(), ['quantity' => 2]);
    app(ProcessLoan::class)->approve($a, $this->lab);
    expect(fn () => app(ProcessLoan::class)->approve($b, $this->lab))->toThrow(BusinessRuleException::class, 'Hanya tersisa 1 unit');

    Carbon::setTestNow('2027-02-16 12:30:00');
    expect(fn () => app(ProcessLoan::class)->handOver($b->fresh(), $this->lab))->toThrow(BusinessRuleException::class, 'Batas kembali peminjaman ini sudah lewat');
});

it('laboran bisa mencatat peminjaman langsung (langsung dipinjam)', function () {
    $loan = app(RequestLoan::class)->handle($this->item, ['quantity' => 1, 'purpose' => 'Presentasi tugas', 'dueAt' => '2027-02-15T12:00'], $this->student, $this->lab, direct: true);

    expect($loan->status)->toBe(LoanStatus::Borrowed)
        ->and($loan->starts_at->toDateTimeString())->toBe('2027-02-15 08:00:00')
        ->and($loan->handed_over_by)->toBe($this->lab->id);

    expect(fn () => app(RequestLoan::class)->handle($this->item, loanInput(), $this->student, User::factory()->dosen()->create(), direct: true))->toThrow(AuthorizationException::class);
});

it('halaman dan alur Livewire peminjaman', function () {
    $lecturer = User::factory()->dosen()->create();
    $this->actingAs($this->student)->get(route('student.loans'))->assertOk()->assertSee('Laptop');
    $this->actingAs($lecturer)->get(route('lecturer.loans'))->assertOk();
    $this->actingAs($this->lab)->get(route('lab.loans'))->assertOk();
    $this->actingAs(User::factory()->kepalaLab()->create())->get(route('admin.loans'))->assertOk()->assertSee('Mode lihat');
    $this->actingAs($this->student)->get(route('lab.loans'))->assertForbidden();

    Livewire::actingAs($this->student)->test(LoanRequestPage::class)
        ->assertSee('Tersedia 3/3')
        ->call('openLoanForm', $this->item->id)
        ->set('loanStartsAt', '2027-02-16T09:00')->set('loanDueAt', '2027-02-16T12:00')->set('loanQuantity', '5')
        ->call('submitLoan')->assertHasErrors('loanQuantity')
        ->set('loanQuantity', '1')->set('loanPurpose', 'Latihan olah data kelompok')
        ->call('submitLoan')->assertHasNoErrors()
        ->assertSee('Menunggu persetujuan');

    $loan = Loan::query()->sole();
    Livewire::actingAs($this->lab)->test(LoanIndex::class)
        ->assertSee('Capa Mahasiswa')
        ->call('showDetail', $loan->id)->assertSee('3 unit')
        ->call('handOver')
        ->call('setTab', 'dipinjam')->assertSee('Laptop')
        ->call('showDetail', $loan->id)
        ->set('returnCondition', 'major_damage')->set('returnNote', '')->call('receive')->assertHasErrors('returnNote')
        ->set('returnNote', 'Layar retak di pojok kanan bawah.')->call('receive')->assertHasNoErrors();

    expect($loan->fresh()->status)->toBe(LoanStatus::Returned)
        ->and(DamageReport::query()->count())->toBe(1);

    // Peminjaman langsung lewat pencarian peminjam.
    Livewire::actingAs($this->lab)->test(LoanIndex::class)
        ->call('openDirect')
        ->set('borrowerSearch', 'Capa')->assertSee('Capa Mahasiswa')
        ->call('chooseBorrower', $this->student->id)
        ->set('directItemId', (string) $this->item->id)->set('directPurpose', 'Presentasi tugas')
        ->call('saveDirect')->assertHasNoErrors();
    expect(Loan::query()->where('status', LoanStatus::Borrowed)->count())->toBe(1);
});

<?php

use App\Actions\Lab\DeleteInventoryItem;
use App\Actions\Lab\HandleDamageReport;
use App\Actions\Lab\RecordMaintenance;
use App\Actions\Lab\ReportDamage;
use App\Actions\Lab\SaveInventoryItem;
use App\Actions\Lab\SaveMaintenancePlan;
use App\Actions\Lab\SetInventoryPhoto;
use App\Enums\DamageStatus;
use App\Enums\ItemCondition;
use App\Enums\MaintenanceKind;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Lab\DamageIndex;
use App\Livewire\Lab\InventoryIndex;
use App\Livewire\Lab\ItemCard;
use App\Livewire\Lab\MaintenanceIndex;
use App\Livewire\Lab\ReportDamagePage;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use App\Models\MaintenanceLog;
use App\Models\MaintenancePlan;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use App\Support\InventoryCode;
use App\Support\LabPhoto;
use App\Support\QrCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->unit = Unit::query()->create(['code' => 'U-03', 'name' => 'Sistem Informasi Manajemen Kesehatan']);
    $this->room = Room::query()->create(['name' => 'Area Komputer', 'capacity' => 20, 'area_m2' => 50]);
    $this->lab = User::factory()->laboran()->create(['name' => 'Laboran Satu']);
    $this->item = InventoryItem::query()->create([
        'code' => 'U03-001', 'name' => 'Komputer', 'unit_id' => $this->unit->id, 'room_id' => $this->room->id,
        'quantity' => 10, 'condition' => ItemCondition::Good, 'qr_label' => 'U03-001',
    ]);
});

function itemInput(array $overrides = []): array
{
    return ['name' => 'Printer jaringan', 'unitId' => test()->unit->id, 'roomId' => test()->room->id, 'quantity' => 1, 'condition' => 'good', ...$overrides];
}

it('kode inventaris berurutan per unit (format Lampiran 2) dan tidak dipakai ulang setelah dihapus', function () {
    expect(InventoryCode::next($this->unit))->toBe('U03-002')
        ->and(InventoryCode::next(null))->toBe('LAB-001');

    $printer = app(SaveInventoryItem::class)->handle(itemInput(), null, $this->lab);
    expect($printer->code)->toBe('U03-002')->and($printer->qr_label)->toBe('U03-002');

    app(DeleteInventoryItem::class)->handle($printer, 'Rusak berat, dihapusbukukan', $this->lab);
    expect($printer->fresh()->trashed())->toBeTrue()
        ->and(InventoryCode::next($this->unit))->toBe('U03-003');

    // Kode manual yang sudah dipakai (termasuk alat terhapus) ditolak.
    expect(fn () => app(SaveInventoryItem::class)->handle(itemInput(['code' => 'u03-002']), null, $this->lab))
        ->toThrow(ValidationException::class, 'Kode ini sudah dipakai');
});

it('hanya laboran yang mengelola inventaris; perubahan kondisi tercatat di jejak', function () {
    expect(fn () => app(SaveInventoryItem::class)->handle(itemInput(), null, User::factory()->kepalaLab()->create()))->toThrow(AuthorizationException::class)
        ->and(fn () => app(SaveInventoryItem::class)->handle(itemInput(), null, User::factory()->dosen()->create()))->toThrow(AuthorizationException::class);

    app(SaveInventoryItem::class)->handle(itemInput(['name' => 'Komputer', 'code' => 'U03-001', 'quantity' => 10, 'condition' => 'minor_damage']), $this->item, $this->lab);

    expect($this->item->fresh()->condition)->toBe(ItemCondition::MinorDamage);
    $this->assertDatabaseHas('activity_log', ['log_name' => 'app', 'event' => 'inventory_updated', 'description' => 'Kondisi alat U03-001 diubah: Baik → Rusak ringan']);

    expect(fn () => app(DeleteInventoryItem::class)->handle($this->item, 'ok', $this->lab))->toThrow(ValidationException::class);
});

it('foto alat diperkecil ke lebar maks. 1600px dan disimpan di disk privat', function () {
    Storage::fake('local');

    $item = app(SetInventoryPhoto::class)->handle($this->item, UploadedFile::fake()->image('alat.png', 2400, 1200), $this->lab);

    expect($item->photo_path)->toStartWith('lab/inventaris/')->toEndWith('.jpg');
    Storage::disk('local')->assertExists($item->photo_path);
    [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($item->photo_path));
    expect($width)->toBe(LabPhoto::MAX_WIDTH)->and($height)->toBe(800);

    $old = $item->photo_path;
    app(SetInventoryPhoto::class)->handle($item, null, $this->lab);
    Storage::disk('local')->assertMissing($old);
    expect($item->fresh()->photo_path)->toBeNull();
});

it('label QR memuat tautan kartu alat dan halaman cetak label bisa dibuka', function () {
    expect(QrCode::svg(route('items.show', 'U03-001')))->toStartWith('<svg')->toContain('</svg>');

    $this->actingAs($this->lab)->get(route('lab.inventory.labels'))->assertOk()->assertSee('U03-001')->assertSee('Komputer');
    $this->actingAs(User::factory()->kepalaLab()->create())->get(route('admin.inventory.labels', ['unit' => $this->unit->id]))->assertOk()->assertSee('U03-001');
    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('lab.inventory.labels'))->assertForbidden();
});

it('semua peran bisa melapor kerusakan; jumlah tidak boleh melebihi jumlah alat', function () {
    Storage::fake('local');
    $student = User::factory()->mahasiswa()->create();

    $report = app(ReportDamage::class)->handle($this->item, ['severity' => 'minor', 'quantity' => 1, 'description' => 'Laptop nomor 7 sering mati sendiri.'], UploadedFile::fake()->image('rusak.jpg', 800, 600), $student);

    expect($report->status)->toBe(DamageStatus::Reported)
        ->and($report->photo_path)->toStartWith('lab/kerusakan/');

    expect(fn () => app(ReportDamage::class)->handle($this->item, ['severity' => 'minor', 'quantity' => 11, 'description' => 'Semua komputer mati total.'], null, $student))
        ->toThrow(ValidationException::class, 'tidak boleh lebih dari jumlah alat');
    expect(fn () => app(ReportDamage::class)->handle($this->item, ['severity' => 'minor', 'quantity' => 1, 'description' => 'rusak'], null, $student))
        ->toThrow(ValidationException::class);

    // Foto kerusakan hanya untuk pelapor, laboran, dan Kepala Lab.
    $url = LabPhoto::url($report->photo_path);
    $this->actingAs($student)->get($url)->assertOk();
    $this->actingAs($this->lab)->get($url)->assertOk();
    $this->actingAs(User::factory()->mahasiswa()->create())->get($url)->assertForbidden();
});

it('laboran menangani laporan: mulai, selesai (kondisi alat + log perbaikan), atau ditutup beralasan', function () {
    $student = User::factory()->mahasiswa()->create();
    $report = app(ReportDamage::class)->handle($this->item, ['severity' => 'major', 'quantity' => 1, 'description' => 'Komputer nomor 3 tidak menyala.'], null, $student);

    expect(fn () => app(HandleDamageReport::class)->start($report, User::factory()->kepalaLab()->create()))->toThrow(AuthorizationException::class);

    app(HandleDamageReport::class)->start($report, $this->lab);
    expect($report->fresh()->status)->toBe(DamageStatus::InProgress)
        ->and(fn () => app(HandleDamageReport::class)->start($report->fresh(), $this->lab))->toThrow(BusinessRuleException::class);

    expect(fn () => app(HandleDamageReport::class)->resolve($report->fresh(), ['note' => '', 'condition' => 'good'], $this->lab))->toThrow(ValidationException::class);

    app(HandleDamageReport::class)->resolve($report->fresh(), ['note' => 'Kabel daya diganti, menyala normal.', 'condition' => 'good', 'cost' => 50000], $this->lab);

    $report->refresh();
    $log = MaintenanceLog::query()->where('damage_report_id', $report->id)->sole();
    expect($report->status)->toBe(DamageStatus::Resolved)
        ->and($report->resolved_at)->not->toBeNull()
        ->and($log->kind)->toBe(MaintenanceKind::Repair)
        ->and($log->cost)->toBe(50000)
        ->and($log->performer)->toBe('Laboran Satu');

    // Laporan yang sudah selesai tidak bisa ditangani lagi.
    expect(fn () => app(HandleDamageReport::class)->dismiss($report, 'Sudah selesai sebelumnya', $this->lab))->toThrow(AuthorizationException::class);

    $other = app(ReportDamage::class)->handle($this->item, ['severity' => 'minor', 'quantity' => 1, 'description' => 'Keyboard terasa lengket.'], null, $student);
    expect(fn () => app(HandleDamageReport::class)->dismiss($other, 'ok', $this->lab))->toThrow(ValidationException::class);
    app(HandleDamageReport::class)->dismiss($other, 'Keyboard normal saat diperiksa.', $this->lab);
    expect($other->fresh()->status)->toBe(DamageStatus::Dismissed);

    // Penyelesaian dengan kondisi berbeda memperbarui kondisi alat.
    $third = app(ReportDamage::class)->handle($this->item, ['severity' => 'major', 'quantity' => 2, 'description' => 'Dua monitor bergaris.'], null, $student);
    app(HandleDamageReport::class)->resolve($third, ['note' => 'Menunggu suku cadang, sementara dipakai terbatas.', 'condition' => 'minor_damage'], $this->lab);
    expect($this->item->fresh()->condition)->toBe(ItemCondition::MinorDamage);
});

it('mencatat pemeliharaan dari rencana memajukan jadwal berikutnya sesuai frekuensi', function () {
    $plan = app(SaveMaintenancePlan::class)->handle([
        'title' => 'Pemeliharaan perangkat komputer', 'itemId' => $this->item->id, 'frequency' => 'semiannual', 'nextDueOn' => today()->subDays(3)->toDateString(),
    ], null, $this->lab);

    expect($plan->dueState())->toBe('overdue');

    $log = app(RecordMaintenance::class)->handle(['performedOn' => today()->toDateString(), 'description' => 'Semua komputer dibersihkan.', 'conditionAfter' => 'good'], $plan, $this->lab);

    expect($log->kind)->toBe(MaintenanceKind::Routine)
        ->and($log->title)->toBe('Pemeliharaan perangkat komputer')
        ->and($plan->fresh()->next_due_on->toDateString())->toBe(today()->addMonthsNoOverflow(6)->toDateString())
        ->and($plan->fresh()->dueState())->toBe('scheduled');

    expect(fn () => app(RecordMaintenance::class)->handle(['performedOn' => today()->addDay()->toDateString()], $plan, $this->lab))->toThrow(ValidationException::class)
        ->and(fn () => app(RecordMaintenance::class)->handle(['performedOn' => today()->toDateString(), 'title' => 'X'], null, User::factory()->kepalaLab()->create()))->toThrow(AuthorizationException::class);

    // Catatan di luar rencana untuk seluruh lab.
    $adhoc = app(RecordMaintenance::class)->handle(['performedOn' => today()->toDateString(), 'title' => 'Ganti toner printer', 'kind' => 'repair'], null, $this->lab);
    expect($adhoc->inventory_item_id)->toBeNull()->and($adhoc->kind)->toBe(MaintenanceKind::Repair);
    expect(MaintenancePlan::DUE_SOON_DAYS)->toBe(14);
});

it('halaman inventaris, kerusakan, pemeliharaan dibatasi per peran', function () {
    $head = User::factory()->kepalaLab()->create();
    $lecturer = User::factory()->dosen()->create();
    $student = User::factory()->mahasiswa()->create();

    foreach (['lab.inventory.index', 'lab.damage', 'lab.maintenance'] as $route) {
        $this->actingAs($this->lab)->get(route($route))->assertOk();
        $this->actingAs($lecturer)->get(route($route))->assertForbidden();
    }
    foreach (['admin.inventory.index', 'admin.damage', 'admin.maintenance'] as $route) {
        $this->actingAs($head)->get(route($route))->assertOk()->assertSee('Mode lihat');
    }
    $this->actingAs($this->lab)->get(route('lab.inventory.show', $this->item))->assertOk()->assertSee('U03-001');

    // Kartu alat (hasil pindai QR) dan Lapor Kerusakan terbuka untuk semua peran.
    $this->actingAs($student)->get(route('items.show', 'U03-001'))->assertOk()->assertSee('Laporkan kerusakan');
    $this->actingAs($lecturer)->get(route('damage.report'))->assertOk();
    $this->actingAs($student)->get(route('items.show', 'TIDAK-ADA'))->assertNotFound();
});

it('alur Livewire: tambah alat, lapor dari kartu alat, tangani, catat pemeliharaan', function () {
    Livewire::actingAs($this->lab)->test(InventoryIndex::class)
        ->call('openItemForm')
        ->set('itemName', 'UPS')->set('itemUnitId', (string) $this->unit->id)->set('itemQuantity', '1')
        ->call('saveItem')
        ->assertHasNoErrors()
        ->assertRedirect(route('lab.inventory.show', InventoryItem::query()->where('name', 'UPS')->sole()));

    Livewire::actingAs($this->lab)->test(InventoryIndex::class)
        ->set('search', 'kompu')->assertSee('U03-001')->assertDontSee('UPS')
        ->call('filterCondition', 'good')->assertSee('U03-001');

    $student = User::factory()->mahasiswa()->create();
    Livewire::actingAs($student)->test(ItemCard::class, ['code' => 'U03-001'])
        ->call('openDamageForm', $this->item->id)
        ->set('damageDescription', 'pendek')->call('submitDamage')->assertHasErrors('damageDescription')
        ->set('damageDescription', 'Layar komputer nomor 2 berkedip terus.')->set('damageSeverity', 'minor')
        ->call('submitDamage')->assertHasNoErrors();

    Livewire::actingAs($student)->test(ReportDamagePage::class)->assertSee('Layar komputer nomor 2 berkedip terus.')
        ->set('search', 'U03')->assertSee('Komputer');

    $report = DamageReport::query()->sole();
    Livewire::actingAs($this->lab)->test(DamageIndex::class)
        ->assertSee('Komputer')
        ->call('showDetail', $report->id)->call('start')
        ->set('note', 'Kabel VGA diganti.')->set('condition', 'good')->call('resolve')->assertHasNoErrors();
    expect($report->fresh()->status)->toBe(DamageStatus::Resolved);

    // Kepala Lab hanya melihat.
    Livewire::actingAs(User::factory()->kepalaLab()->create())->test(DamageIndex::class)
        ->call('showDetail', $report->id)->call('start')->assertForbidden();

    $plan = MaintenancePlan::query()->create(['title' => 'Cek UPS', 'frequency' => 'quarterly', 'next_due_on' => today()]);
    Livewire::actingAs($this->lab)->test(MaintenanceIndex::class)
        ->assertSee('Cek UPS')
        ->call('openRecordForm', $plan->id)->call('saveRecord')->assertHasNoErrors()
        ->call('setTab', 'riwayat')->assertSee('Perbaikan Komputer')->assertSee('Cek UPS');
    expect($plan->fresh()->next_due_on->toDateString())->toBe(today()->addMonthsNoOverflow(3)->toDateString());
});

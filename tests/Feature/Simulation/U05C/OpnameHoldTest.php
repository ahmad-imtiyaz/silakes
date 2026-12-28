<?php

use App\Actions\Simulation\Logistics\CountStockOpname;
use App\Actions\Simulation\Logistics\DecideStockOpname;
use App\Actions\Simulation\Logistics\HoldStock;
use App\Actions\Simulation\Logistics\RecordStockUsage;
use App\Actions\Simulation\Logistics\ResolveStockHold;
use App\Actions\Simulation\Logistics\StartStockOpname;
use App\Enums\SimRole;
use App\Enums\StockHoldReason;
use App\Enums\StockHoldStatus;
use App\Enums\StockMovementType;
use App\Enums\StockOpnameStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimStockOpname;
use App\Models\Simulation\SimSupplier;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Logistics\StockLedger;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

/*
 * U-05C stok opname dan retur & penarikan (langkah 15-4). Rancangan: docs/erd/11-u05c-logistik.md.
 * Jebakan paket data: SPT-2512X (spuit, kedaluwarsa) di Gudang Farmasi; SRT-2603R (sarung tangan,
 * ditarik pemasok) di Gudang Farmasi dan IGD.
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function stockLoc(string $code): SimStockLocation
{
    return SimStockLocation::query()->where('code', $code)->firstOrFail();
}

function stockBatch(string $item, string $location, string $batch): SimStockBatch
{
    return SimStockBatch::query()
        ->where('sim_item_id', SimItem::query()->where('code', $item)->value('id'))
        ->where('sim_stock_location_id', stockLoc($location)->id)
        ->where('batch_number', $batch)
        ->firstOrFail();
}

function stockQty(SimWorkspace $ws, string $item, string $location, ?string $batch = null): int
{
    return inWorkspace($ws, function () use ($item, $location, $batch) {
        if ($batch !== null) {
            return SimStockBatch::query()
                ->where('sim_item_id', SimItem::query()->where('code', $item)->value('id'))
                ->where('sim_stock_location_id', stockLoc($location)->id)
                ->where('batch_number', $batch)
                ->value('quantity') ?? 0;
        }

        return app(StockLedger::class)->balance(SimItem::query()->where('code', $item)->firstOrFail(), stockLoc($location));
    });
}

function stockHold(SimWorkspace $ws, SimRole $role, string $item, string $location, string $batch, int $quantity, StockHoldReason $reason, string $cause = 'Ditemukan saat pemeriksaan rak (simulasi)'): SimStockHold
{
    return asSimRole($ws, $role, fn () => app(HoldStock::class)->handle(stockBatch($item, $location, $batch), $quantity, $reason, $cause));
}

/**
 * Isi hitungan fisik: kode bets => [fisik, alasan]; bets lain dihitung sama dengan sistem.
 *
 * @param  array<string, array{0: int, 1?: string}>  $differences
 */
function stockCount(SimWorkspace $ws, SimRole $role, SimStockOpname $opname, array $differences): void
{
    asSimRole($ws, $role, function () use ($opname, $differences) {
        $counts = [];

        foreach ($opname->lines()->with('batch')->get() as $line) {
            $diff = $differences[$line->batch->batch_number] ?? null;
            $counts[$line->id] = ['physical_quantity' => $diff[0] ?? $line->system_quantity, 'difference_reason' => $diff[1] ?? null];
        }

        app(CountStockOpname::class)->record($opname, $counts);
    });
}

test('opname: selisih wajib beralasan, koreksi hanya setelah disetujui, saldo setelah koreksi = hitungan fisik', function () {
    $ws = $this->ws;
    $opname = asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(StartStockOpname::class)->handle(stockLoc('GF'), 'Opname akhir bulan (simulasi)'));

    expect($opname->opname_number)->toBe('OPN-0001')
        ->and($opname->status)->toBe(StockOpnameStatus::Counting)
        ->and($opname->lines()->count())->toBe(inWorkspace($ws, fn () => SimStockBatch::query()->where('sim_stock_location_id', stockLoc('GF')->id)->where('quantity', '>', 0)->count()));

    expect(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(StartStockOpname::class)->handle(stockLoc('GF'))))->toThrow(BusinessRuleException::class, 'belum selesai')
        ->and(fn () => asSimRole($ws, SimRole::GeneralWarehouse, fn () => app(StartStockOpname::class)->handle(stockLoc('GF'))))->toThrow(AuthorizationException::class);

    // Kasa KSA-2611A: sistem 8, fisik 6. Spuit SPT-2706: sistem 120, fisik 125. Belum ada alasan → ditolak saat diajukan.
    stockCount($ws, SimRole::PharmacyWarehouse, $opname, ['KSA-2611A' => [6], 'SPT-2706' => [125]]);
    expect(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(CountStockOpname::class)->submit($opname)))->toThrow(BusinessRuleException::class, 'alasan selisih');

    stockCount($ws, SimRole::PharmacyWarehouse, $opname, [
        'KSA-2611A' => [6, '2 bungkus basah terkena rembesan atap (simulasi)'],
        'SPT-2706' => [125, '1 kotak kecil belum tercatat saat penerimaan (simulasi)'],
    ]);
    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(CountStockOpname::class)->submit($opname));

    // Sebelum disetujui saldo belum berubah; petugas gudang tidak bisa menyetujui sendiri.
    expect(stockQty($ws, 'BHP-001', 'GF', 'KSA-2611A'))->toBe(8)
        ->and(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(DecideStockOpname::class)->approve($opname)))->toThrow(AuthorizationException::class)
        ->and(fn () => stockCount($ws, SimRole::PharmacyWarehouse, $opname, []))->toThrow(BusinessRuleException::class, 'sedang dihitung');

    asSimRole($ws, SimRole::Approver, fn () => app(DecideStockOpname::class)->approve($opname, 'Koreksi disetujui'));

    expect($opname->refresh()->status)->toBe(StockOpnameStatus::Approved)
        ->and(stockQty($ws, 'BHP-001', 'GF', 'KSA-2611A'))->toBe(6)
        ->and(stockQty($ws, 'BHP-001', 'GF'))->toBe(18)
        ->and(stockQty($ws, 'BHP-002', 'GF', 'SPT-2706'))->toBe(125);

    inWorkspace($ws, function () use ($opname) {
        $adjustments = SimStockMovement::query()->where('type', StockMovementType::Adjustment->value)->where('reference_number', 'OPN-0001')->orderBy('id')->get();
        expect($adjustments->pluck('quantity')->all())->toBe([-2, 5])
            ->and($adjustments->first()->note)->toBe('2 bungkus basah terkena rembesan atap (simulasi)')
            ->and($adjustments->first()->balance_after)->toBe(18);

        foreach ($opname->lines as $line) {
            expect($line->quantity_after)->toBe($line->physical_quantity);
        }
    });

    expect(Activity::query()->where('event', 'stock_opname_approved')->value('properties')['corrections'] ?? null)->toBe(2);
});

test('opname ditolak bila saldo sistem berubah setelah dibuat; bisa ditolak lalu diulang', function () {
    $ws = $this->ws;
    $opname = asSimRole($ws, SimRole::RequestingUnit, fn () => app(StartStockOpname::class)->handle(stockLoc('IGD')));
    stockCount($ws, SimRole::RequestingUnit, $opname, []);
    asSimRole($ws, SimRole::RequestingUnit, fn () => app(CountStockOpname::class)->submit($opname));

    // Ada pemakaian baru di IGD setelah opname dibuat.
    asSimRole($ws, SimRole::RequestingUnit, fn () => app(RecordStockUsage::class)->handle(stockLoc('IGD'), SimItem::query()->where('code', 'BHP-001')->firstOrFail(), 1, 'Perawatan luka (simulasi)'));

    expect(fn () => asSimRole($ws, SimRole::Approver, fn () => app(DecideStockOpname::class)->approve($opname)))->toThrow(BusinessRuleException::class, 'berubah');

    asSimRole($ws, SimRole::Approver, fn () => app(DecideStockOpname::class)->reject($opname, 'Ada transaksi setelah opname dibuat'));
    expect($opname->refresh()->status)->toBe(StockOpnameStatus::Rejected);

    $again = asSimRole($ws, SimRole::RequestingUnit, fn () => app(StartStockOpname::class)->handle(stockLoc('IGD')));
    asSimRole($ws, SimRole::RequestingUnit, fn () => app(CountStockOpname::class)->cancel($again, 'Ruangan dipakai pelatihan, opname diulang besok'));
    expect($again->refresh()->status)->toBe(StockOpnameStatus::Cancelled);
});

test('tahan stok: bets kedaluwarsa dan bets ditarik pindah ke karantina dan tidak bisa dikeluarkan', function () {
    $ws = $this->ws;

    $expired = stockHold($ws, SimRole::PharmacyWarehouse, 'BHP-002', 'GF', 'SPT-2512X', 30, StockHoldReason::Expired, 'Kedaluwarsa 10 hari lalu');
    $recalledGf = stockHold($ws, SimRole::PharmacyWarehouse, 'BHP-003', 'GF', 'SRT-2603R', 50, StockHoldReason::Recalled, 'Pemberitahuan penarikan TARIK-SUP02-01');
    $recalledIgd = stockHold($ws, SimRole::RequestingUnit, 'BHP-003', 'IGD', 'SRT-2603R', 20, StockHoldReason::Recalled, 'Pemberitahuan penarikan TARIK-SUP02-01');

    expect([$expired->hold_number, $recalledGf->hold_number, $recalledIgd->hold_number])->toBe(['TTH-0001', 'TTH-0002', 'TTH-0003'])
        ->and($expired->status)->toBe(StockHoldStatus::Held)
        ->and(stockQty($ws, 'BHP-002', 'GF'))->toBe(120)
        ->and(stockQty($ws, 'BHP-002', 'KRT', 'SPT-2512X'))->toBe(30)
        ->and(stockQty($ws, 'BHP-003', 'GF', 'SRT-2603R'))->toBe(0)
        ->and(stockQty($ws, 'BHP-003', 'IGD', 'SRT-2603R'))->toBe(0)
        ->and(stockQty($ws, 'BHP-003', 'KRT', 'SRT-2603R'))->toBe(70);

    inWorkspace($ws, function () use ($expired) {
        $moves = SimStockMovement::query()->where('reference_number', 'TTH-0001')->orderBy('id')->get();
        expect($moves->map(fn ($m) => [$m->type, $m->quantity])->all())->toBe([[StockMovementType::HoldOut, -30], [StockMovementType::HoldIn, 30]])
            ->and($expired->quarantine_batch_id)->toBe($moves->last()->sim_stock_batch_id);

        // Stok di karantina tidak pernah layak keluar.
        $ledger = app(StockLedger::class);
        expect($ledger->available(SimItem::query()->where('code', 'BHP-003')->firstOrFail(), stockLoc('KRT')))->toBe(0);
    });

    expect(fn () => stockHold($ws, SimRole::PharmacyWarehouse, 'BHP-001', 'GF', 'KSA-2702B', 2, StockHoldReason::Expired))->toThrow(BusinessRuleException::class, 'belum kedaluwarsa')
        ->and(fn () => stockHold($ws, SimRole::PharmacyWarehouse, 'BHP-001', 'GF', 'KSA-2702B', 2, StockHoldReason::Damaged, 'ok'))->toThrow(BusinessRuleException::class, 'penyebab')
        ->and(fn () => stockHold($ws, SimRole::PharmacyWarehouse, 'BHP-001', 'GF', 'KSA-2702B', 99, StockHoldReason::Damaged))->toThrow(BusinessRuleException::class, 'antara 1 dan 12')
        ->and(fn () => stockHold($ws, SimRole::GeneralWarehouse, 'BHP-001', 'GF', 'KSA-2702B', 2, StockHoldReason::Damaged))->toThrow(AuthorizationException::class)
        ->and(fn () => stockHold($ws, SimRole::RequestingUnit, 'BHP-001', 'GF', 'KSA-2702B', 2, StockHoldReason::Damaged))->toThrow(AuthorizationException::class);
});

test('retur ke pemasok dan pemusnahan yang disetujui mengeluarkan stok dari karantina dengan nomor bukti', function () {
    $ws = $this->ws;
    $expired = stockHold($ws, SimRole::PharmacyWarehouse, 'BHP-002', 'GF', 'SPT-2512X', 30, StockHoldReason::Expired, 'Kedaluwarsa 10 hari lalu');
    $recalledGf = stockHold($ws, SimRole::PharmacyWarehouse, 'BHP-003', 'GF', 'SRT-2603R', 50, StockHoldReason::Recalled, 'Pemberitahuan penarikan TARIK-SUP02-01');
    $recalledIgd = stockHold($ws, SimRole::RequestingUnit, 'BHP-003', 'IGD', 'SRT-2603R', 20, StockHoldReason::Recalled, 'Pemberitahuan penarikan TARIK-SUP02-01');
    $supplier = inWorkspace($ws, fn () => SimSupplier::query()->where('code', 'SUP-02')->firstOrFail());

    expect(fn () => asSimRole($ws, SimRole::GeneralWarehouse, fn () => app(ResolveStockHold::class)->returnToSupplier($recalledGf, $supplier)))->toThrow(AuthorizationException::class);

    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ResolveStockHold::class)->returnToSupplier($recalledGf, $supplier, 'Dikirim kembali bersama kurir pemasok'));

    expect($recalledGf->refresh()->status)->toBe(StockHoldStatus::Returned)
        ->and($recalledGf->follow_up_number)->toBe('RTR-0001')
        ->and($recalledGf->supplier->code)->toBe('SUP-02')
        ->and(stockQty($ws, 'BHP-003', 'KRT', 'SRT-2603R'))->toBe(20);

    // Pemusnahan: diajukan gudang, diputuskan Pemberi Persetujuan.
    expect(fn () => asSimRole($ws, SimRole::Approver, fn () => app(ResolveStockHold::class)->requestDisposal($expired, 'Dimusnahkan oleh pihak ketiga (simulasi)')))->toThrow(AuthorizationException::class);

    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ResolveStockHold::class)->requestDisposal($expired, 'Dimusnahkan oleh pihak ketiga berizin (simulasi)'));
    expect($expired->refresh()->status)->toBe(StockHoldStatus::DisposalRequested)
        ->and(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ResolveStockHold::class)->approveDisposal($expired)))->toThrow(AuthorizationException::class)
        ->and(fn () => asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ResolveStockHold::class)->returnToSupplier($expired, $supplier)))->toThrow(BusinessRuleException::class, 'Pemusnahan diajukan');

    asSimRole($ws, SimRole::Approver, fn () => app(ResolveStockHold::class)->approveDisposal($expired, 'Disetujui'));
    expect($expired->refresh()->status)->toBe(StockHoldStatus::Disposed)
        ->and($expired->follow_up_number)->toBe('MUS-0001')
        ->and(stockQty($ws, 'BHP-002', 'KRT', 'SPT-2512X'))->toBe(0);

    // Pengajuan pemusnahan yang ditolak kembali menjadi tertahan.
    asSimRole($ws, SimRole::PharmacyWarehouse, fn () => app(ResolveStockHold::class)->requestDisposal($recalledIgd, 'Usul dimusnahkan saja (simulasi)'));
    asSimRole($ws, SimRole::Approver, fn () => app(ResolveStockHold::class)->rejectDisposal($recalledIgd, 'Pemasok meminta bets ini diretur'));
    expect($recalledIgd->refresh()->status)->toBe(StockHoldStatus::Held)
        ->and($recalledIgd->decision_note)->toBe('Pemasok meminta bets ini diretur');

    inWorkspace($ws, function () {
        expect(SimStockMovement::query()->where('reference_number', 'RTR-0001')->value('type'))->toBe(StockMovementType::Return)
            ->and(SimStockMovement::query()->where('reference_number', 'MUS-0001')->value('quantity'))->toBe(-30);
    });

    expect(Activity::query()->whereIn('event', ['stock_held', 'stock_returned', 'stock_disposal_requested', 'stock_disposed', 'stock_disposal_rejected'])->count())->toBe(3 + 1 + 2 + 1 + 1);
});

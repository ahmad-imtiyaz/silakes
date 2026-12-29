<?php

use App\Actions\Practicum\ArchiveAndResetWorkspace;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Finance\SaveCostSheet;
use App\Actions\Simulation\Logistics\DecideAssetDisposal;
use App\Actions\Simulation\Logistics\FetchSensorReadings;
use App\Actions\Simulation\Logistics\HandleTemperatureExcursion;
use App\Actions\Simulation\Logistics\MoveAsset;
use App\Actions\Simulation\Logistics\PostDepreciation;
use App\Actions\Simulation\Logistics\ReceiveGoods;
use App\Actions\Simulation\Logistics\RecordManualTemperature;
use App\Actions\Simulation\Logistics\RequestAssetDisposal;
use App\Actions\Simulation\Logistics\RequestStock;
use App\Actions\Simulation\Logistics\SaveAsset;
use App\Actions\Simulation\Logistics\SaveItem;
use App\Actions\Simulation\Logistics\VerifyTemperatureExcursion;
use App\Enums\AssetCondition;
use App\Enums\AssetDisposalReason;
use App\Enums\AssetDisposalStatus;
use App\Enums\AssetStatus;
use App\Enums\CostLineSource;
use App\Enums\ExcursionDirection;
use App\Enums\PurchaseOrderStatus;
use App\Enums\SimRole;
use App\Enums\StockHoldReason;
use App\Enums\StorageCondition;
use App\Enums\TemperatureExcursionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimPurchaseOrder;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimStockMovement;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\Simulation\SimTemperaturePoint;
use App\Models\Simulation\SimTemperatureReading;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\Datasets\RsuLogisticsData;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use App\Simulation\Logistics\BarcodeResolver;
use App\Simulation\Logistics\DepreciationSchedule;
use App\Simulation\Logistics\ReorderPlanner;
use App\Simulation\Logistics\TemperatureSensor;
use App\Simulation\SimTables;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
 * U-05C pengembangan (langkah 22-4): pemantauan suhu digital (sensor tiruan, catatan manual, penyimpangan,
 * tindak lanjut, verifikasi) dan integrasi aset (aset dari penerimaan, mutasi, penghapusan, penyusutan garis
 * lurus, penetapan PSY- → lembar biaya U-05B). Rancangan: docs/erd/18-u05c-pengembangan.md (angka buatan sendiri).
 */

beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->ws = seededWorkspace();
    $this->actingAs(User::factory()->mahasiswa()->create());
});

function taPoint(string $code): SimTemperaturePoint
{
    return SimTemperaturePoint::query()->where('code', $code)->firstOrFail();
}

function taAsset(string $name): SimAsset
{
    return SimAsset::query()->where('name', $name)->where('status', '!=', AssetStatus::Disposed->value)->orderBy('id')->firstOrFail();
}

function taLocation(string $code): SimStockLocation
{
    return SimStockLocation::query()->where('code', $code)->firstOrFail();
}

function taExcursion(SimWorkspace $ws, string $number = 'PSU-0001'): SimTemperatureExcursion
{
    return inWorkspace($ws, fn () => SimTemperatureExcursion::query()->where('excursion_number', $number)->firstOrFail());
}

/** @param array<string, array{decision: string, reason?: string}> $decisions kunci = nomor bets */
function taHandle(SimWorkspace $ws, SimTemperatureExcursion $excursion, array $decisions, SimRole $role = SimRole::PharmacyWarehouse): SimTemperatureExcursion
{
    $byId = collect($excursion->affected_batches)->mapWithKeys(fn (array $b) => [$b['batch_id'] => $decisions[$b['batch_number']] ?? []])->all();

    return asSimRole($ws, $role, fn () => app(HandleTemperatureExcursion::class)
        ->handle($excursion, 'Pintu lemari pendingin tidak tertutup rapat (simulasi)', 'Pintu ditutup, suhu dipantau tiap 30 menit sampai normal', $byId));
}

function taReceiveChairs(SimWorkspace $ws, int $delivered = 2, int $accepted = 2): mixed
{
    return asSimRole($ws, SimRole::GeneralWarehouse, function () use ($delivered, $accepted) {
        $order = SimPurchaseOrder::query()->where('po_number', 'PO-0003')->firstOrFail();

        return app(ReceiveGoods::class)->handle($order, [[
            'line_id' => $order->lines()->sole()->id, 'delivered' => $delivered, 'accepted' => $accepted,
            'condition_note' => $delivered > $accepted ? 'Roda patah saat diterima (simulasi)' : null,
        ]], 'SJ-ALKES-0091 (fiktif)');
    });
}

describe('paket data', function () {
    it('memuat reagen dingin, dua titik pantau dengan riwayat 7 hari, dan penyimpangan PSU-0001 terbuka', function () {
        inWorkspace($this->ws, function () {
            $reagen = SimItem::query()->where('code', 'BHP-006')->sole();
            $lp = taPoint('LP-GF');
            $excursion = SimTemperatureExcursion::query()->sole();

            expect($reagen->storage_condition)->toBe(StorageCondition::Cold)
                ->and($reagen->stability_note)->toContain('lebih dari 2 jam')
                ->and($lp->rangeLabel())->toBe('2,0–8,0 °C')
                ->and($lp->asset->name)->toBe('Lemari pendingin farmasi')
                ->and(SimTemperatureReading::query()->where('sim_temperature_point_id', $lp->id)->count())->toBe(7 * 48)
                ->and(SimTemperatureReading::query()->where('sim_temperature_point_id', taPoint('RS-GF')->id)->count())->toBe(7 * 48)
                ->and($excursion->excursion_number)->toBe('PSU-0001')
                ->and($excursion->point->code)->toBe('LP-GF')
                ->and($excursion->direction)->toBe(ExcursionDirection::High)
                ->and($excursion->started_at->format('Y-m-d H:i'))->toBe('2027-02-13 22:00')
                ->and($excursion->ended_at->format('Y-m-d H:i'))->toBe('2027-02-14 01:30')
                ->and((float) $excursion->peak_temp)->toBe(11.2)
                ->and($excursion->duration_minutes)->toBe(210)
                ->and($excursion->reading_count)->toBe(7)
                ->and($excursion->status)->toBe(TemperatureExcursionStatus::Open)
                ->and(collect($excursion->affected_batches)->map(fn ($b) => $b['item_code'].':'.$b['batch_number'].':'.$b['quantity'])->all())->toBe(['BHP-006:RGN-2704:6']);
        });

        $expected = RsuLogisticsData::expectedResults();
        expect($expected['temperature_excursion']['duration_minutes'])->toBe(210)
            ->and(collect(RsuSehatBersamaDataset::traps())->pluck('key'))->toContain('temperature_excursion', 'damaged_asset');
    });

    it('memuat 9 aset awal, barang aset tanpa stok, dan PO-0003 kursi roda', function () {
        inWorkspace($this->ws, function () {
            $assets = SimAsset::query()->orderBy('asset_number')->get();
            $printer = taAsset('Printer');
            $chair = SimItem::query()->where('code', 'UMM-005')->sole();
            $order = SimPurchaseOrder::query()->where('po_number', 'PO-0003')->sole();

            expect($assets->pluck('asset_number')->all())->toBe(['AST-0001', 'AST-0002', 'AST-0003', 'AST-0004', 'AST-0005', 'AST-0006', 'AST-0007', 'AST-0008', 'AST-0009'])
                ->and($assets->firstWhere('name', 'Tensimeter digital')->acquired_on->toDateString())->toBe('2024-08-10')
                ->and($printer->condition)->toBe(AssetCondition::MajorDamage)
                ->and($printer->status)->toBe(AssetStatus::InUse)
                ->and($chair->is_asset)->toBeTrue()
                ->and($chair->account->code)->toBe('5.3.01')
                ->and(SimStockBatch::query()->where('sim_item_id', $chair->id)->exists())->toBeFalse()
                ->and($order->supplier->code)->toBe('SUP-02')
                ->and((float) $order->lines()->sole()->unit_price)->toBe(1500000.0)
                ->and($order->expected_at->toDateString())->toBe('2027-02-20');
        });
    });
});

describe('pemantauan suhu', function () {
    it('sensor tiruan memberi bacaan yang sama untuk jam yang sama dan ambil data tidak menggandakan bacaan', function () {
        $sensor = app(TemperatureSensor::class);
        $point = inWorkspace($this->ws, fn () => taPoint('LP-GF'));
        $at = CarbonImmutable::parse('2027-02-12 08:30');

        expect($sensor->valueAt($point, $at))->toBe($sensor->valueAt($point, $at))
            ->and($sensor->valueAt($point, CarbonImmutable::parse('2027-02-13 23:30')))->toBe(11.2)
            ->and(inWorkspace($this->ws, fn () => (float) SimTemperatureReading::query()->where('sim_temperature_point_id', $point->id)->where('read_at', '2027-02-12 08:30:00')->value('temperature')))
            ->toBe($sensor->valueAt($point, $at));

        $first = asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(FetchSensorReadings::class)->handle());
        expect($first['readings'])->toBe(0);

        $this->travel(65)->minutes();
        $second = asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(FetchSensorReadings::class)->handle());
        $again = asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(FetchSensorReadings::class)->handle(inWorkspace($this->ws, fn () => taPoint('LP-GF'))));

        expect($second['readings'])->toBe(4) // 2 titik × (09.30, 10.00)
            ->and($second['excursions'])->toBe([])
            ->and($again['readings'])->toBe(0)
            ->and(inWorkspace($this->ws, fn () => SimTemperatureReading::query()->where('sim_temperature_point_id', $point->id)->count()))->toBe(7 * 48 + 2);
    });

    it('bacaan manual di luar batas membuat penyimpangan yang belum bisa ditindaklanjuti sebelum suhu normal', function () {
        $point = inWorkspace($this->ws, fn () => taPoint('LP-GF'));
        $result = asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(RecordManualTemperature::class)->handle($point, '2027-02-15 09:00', '9,1', 'Pemeriksaan pagi'));

        $excursion = $result['excursions'][0];
        expect($excursion->excursion_number)->toBe('PSU-0002')
            ->and($excursion->isOngoing())->toBeTrue()
            ->and($excursion->duration_minutes)->toBeNull()
            ->and((float) $result['reading']->temperature)->toBe(9.1)
            ->and(fn () => taHandle($this->ws, $excursion, ['RGN-2704' => ['decision' => 'hold']]))->toThrow(BusinessRuleException::class, 'masih berlangsung')
            ->and(fn () => asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(RecordManualTemperature::class)->handle($point, '2027-02-15 09:00', '9,0')))->toThrow(BusinessRuleException::class, 'Sudah ada catatan manual')
            ->and(fn () => asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(RecordManualTemperature::class)->handle($point, '2027-02-15 11:00', '5')))->toThrow(BusinessRuleException::class, 'masa depan');

        // Ambil data sensor 09.30: suhu normal → penyimpangan selesai, lama diketahui.
        $this->travel(35)->minutes();
        asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(FetchSensorReadings::class)->handle($point));
        $excursion->refresh();

        expect($excursion->ended_at->format('H:i'))->toBe('09:30')
            ->and($excursion->duration_minutes)->toBe(30)
            ->and(SimTemperatureExcursion::query()->withoutGlobalScopes()->where('sim_workspace_id', $this->ws->id)->count())->toBe(2);
    });

    it('tindak lanjut menahan bets reagen dengan penyebab suhu menyimpang, lalu diverifikasi Pemberi Persetujuan', function () {
        $excursion = taExcursion($this->ws);

        expect(fn () => taHandle($this->ws, $excursion, ['RGN-2704' => ['decision' => 'keep']]))->toThrow(BusinessRuleException::class, 'alasan bets tetap dipakai')
            ->and(fn () => taHandle($this->ws, $excursion, []))->toThrow(BusinessRuleException::class, 'pilih keputusan')
            ->and(fn () => taHandle($this->ws, $excursion, ['RGN-2704' => ['decision' => 'hold']], SimRole::GeneralWarehouse))->toThrow(AuthorizationException::class);

        $handled = taHandle($this->ws, $excursion, ['RGN-2704' => ['decision' => 'hold', 'reason' => 'Lebih dari 2 jam di atas 8 °C']]);

        inWorkspace($this->ws, function () use ($handled) {
            $hold = SimStockHold::query()->sole();

            expect($handled->status)->toBe(TemperatureExcursionStatus::Handled)
                ->and($handled->batch_decisions[0]['hold_number'])->toBe($hold->hold_number)
                ->and($handled->batch_decisions[0]['quantity'])->toBe(6)
                ->and($hold->reason)->toBe(StockHoldReason::Temperature)
                ->and($hold->cause)->toContain('PSU-0001')
                ->and(SimStockBatch::query()->whereHas('location', fn ($q) => $q->where('code', 'GF'))->where('batch_number', 'RGN-2704')->value('quantity'))->toBe(0);
        });

        expect(fn () => asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(VerifyTemperatureExcursion::class)->approve($handled)))->toThrow(AuthorizationException::class);

        // Dikembalikan → terbuka lagi; bets yang sudah ditahan tidak ditahan dua kali.
        $returned = asSimRole($this->ws, SimRole::Approver, fn () => app(VerifyTemperatureExcursion::class)->return($handled, 'Lengkapi dugaan penyebab dengan hasil cek pintu'));
        expect($returned->status)->toBe(TemperatureExcursionStatus::Open);

        $again = taHandle($this->ws, $returned, []);
        $verified = asSimRole($this->ws, SimRole::Approver, fn () => app(VerifyTemperatureExcursion::class)->approve($again, 'Sesuai'));

        expect($verified->status)->toBe(TemperatureExcursionStatus::Verified)
            ->and(inWorkspace($this->ws, fn () => SimStockHold::query()->count()))->toBe(1)
            ->and(fn () => asSimRole($this->ws, SimRole::Approver, fn () => app(VerifyTemperatureExcursion::class)->approve($verified)))->toThrow(BusinessRuleException::class, 'Terverifikasi');
    });
});

describe('aset', function () {
    it('menerima PO-0003 membentuk 2 aset kursi roda tanpa kartu stok, lalu mutasi ke IGD', function () {
        taReceiveChairs($this->ws);

        inWorkspace($this->ws, function () {
            $order = SimPurchaseOrder::query()->where('po_number', 'PO-0003')->sole();
            $assets = SimAsset::query()->where('sim_item_id', SimItem::query()->where('code', 'UMM-005')->value('id'))->whereNotNull('sim_goods_receipt_line_id')->orderBy('asset_number')->get();

            expect($order->status)->toBe(PurchaseOrderStatus::Completed)
                ->and($assets->pluck('asset_number')->all())->toBe(['AST-0010', 'AST-0011'])
                ->and($assets->every(fn (SimAsset $a) => (float) $a->acquisition_cost === 1500000.0 && $a->acquired_on->toDateString() === '2027-02-15'
                    && $a->status === AssetStatus::InStorage && $a->location->code === 'GU' && $a->useful_life_months === 60))->toBeTrue()
                ->and(SimStockMovement::query()->where('sim_item_id', SimItem::query()->where('code', 'UMM-005')->value('id'))->exists())->toBeFalse()
                ->and($order->receipts()->sole()->lines()->sole()->batch_number)->toBeNull();
        });

        $asset = inWorkspace($this->ws, fn () => SimAsset::query()->where('asset_number', 'AST-0010')->sole());
        $igd = inWorkspace($this->ws, fn () => taLocation('IGD'));

        expect(fn () => asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(MoveAsset::class)->handle($asset, $igd, 'Penempatan di IGD')))->toThrow(AuthorizationException::class);

        $movement = asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(MoveAsset::class)->handle($asset, $igd, 'Penempatan kursi roda baru di IGD'));
        expect($movement->movement_number)->toBe('MTA-0001')
            ->and($asset->refresh()->status)->toBe(AssetStatus::InUse)
            ->and($asset->location->code)->toBe('IGD')
            ->and(fn () => asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(MoveAsset::class)->handle($asset, $igd, 'Penempatan ulang')))->toThrow(BusinessRuleException::class, 'sudah berada');

        $back = asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(MoveAsset::class)->handle($asset->refresh(), inWorkspace($this->ws, fn () => taLocation('GU')), 'Dikembalikan ke gudang untuk diperiksa'));
        expect($back->movement_number)->toBe('MTA-0002')
            ->and($asset->refresh()->status)->toBe(AssetStatus::InStorage);
    });

    it('menghitung penyusutan garis lurus mulai bulan berikutnya dan tidak turun di bawah nilai sisa', function () {
        inWorkspace($this->ws, function () {
            $tensimeter = taAsset('Tensimeter digital');
            $fridge = taAsset('Lemari pendingin farmasi');
            $new = new SimAsset(['acquired_on' => '2027-02-10', 'acquisition_cost' => 1200000, 'useful_life_months' => 60, 'residual_value' => 0]);

            expect(DepreciationSchedule::monthly($tensimeter))->toBe(20000.0)
                ->and(DepreciationSchedule::amountFor($new, CarbonImmutable::parse('2027-02-01')))->toBe(0.0)
                ->and(DepreciationSchedule::amountFor($new, CarbonImmutable::parse('2027-03-01')))->toBe(20000.0)
                ->and(DepreciationSchedule::bookValue($tensimeter))->toBe(1200000.0 - 29 * 20000.0)
                ->and(DepreciationSchedule::monthly($fridge))->toBe(140000.0)
                ->and(DepreciationSchedule::bookValueAfter($fridge, CarbonImmutable::parse('2030-02-01')))->toBe(600000.0)
                ->and(DepreciationSchedule::amountFor($fridge, CarbonImmutable::parse('2030-03-01')))->toBe(0.0);
        });
    });

    it('mengajukan dan menyetujui penghapusan printer rusak berat: nilai buku beku, penyusutan berhenti', function () {
        $printer = inWorkspace($this->ws, fn () => taAsset('Printer'));

        expect(fn () => asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(RequestAssetDisposal::class)->handle($printer, AssetDisposalReason::MajorDamage, 'Rusak')))->toThrow(BusinessRuleException::class, 'minimal 10');

        $disposal = asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(RequestAssetDisposal::class)->handle($printer, AssetDisposalReason::MajorDamage, 'Papan sirkuit rusak, tidak bisa diperbaiki (simulasi)'));

        expect($disposal->disposal_number)->toBe('PHA-0001')
            ->and(fn () => asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(RequestAssetDisposal::class)->handle($printer, AssetDisposalReason::MajorDamage, 'Pengajuan kedua untuk printer')))->toThrow(BusinessRuleException::class, 'menunggu keputusan')
            ->and(fn () => asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(MoveAsset::class)->handle($printer, inWorkspace($this->ws, fn () => taLocation('GU')), 'Tarik ke gudang')))->toThrow(BusinessRuleException::class, 'sedang diajukan')
            ->and(fn () => asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(DecideAssetDisposal::class)->approve($disposal)))->toThrow(AuthorizationException::class);

        $approved = asSimRole($this->ws, SimRole::Approver, fn () => app(DecideAssetDisposal::class)->approve($disposal, 'Disetujui'));
        $printer->refresh();

        // Diperoleh 10 Feb 2024; bulan Februari 2027 = bulan ke-36 (masih disusutkan) → 2.400.000 − 36 × 50.000.
        expect($approved->status)->toBe(AssetDisposalStatus::Approved)
            ->and((float) $approved->book_value)->toBe(600000.0)
            ->and($printer->status)->toBe(AssetStatus::Disposed)
            ->and($printer->disposed_on->toDateString())->toBe('2027-02-15')
            ->and(DepreciationSchedule::amountFor($printer, CarbonImmutable::parse('2027-02-01')))->toBe(50000.0)
            ->and(DepreciationSchedule::amountFor($printer, CarbonImmutable::parse('2027-03-01')))->toBe(0.0)
            ->and(fn () => asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(SaveAsset::class)->handle($printer, ['name' => 'Printer', 'condition' => 'good'])))->toThrow(BusinessRuleException::class, 'sudah dihapus');
    });

    it('menetapkan penyusutan bulan lalu Rp523.750 per pusat biaya, sekali saja, lalu ditarik lembar biaya', function () {
        expect(fn () => asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(PostDepreciation::class)->handle('2027-01')))->toThrow(AuthorizationException::class)
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-02')))->toThrow(BusinessRuleException::class, 'bulan yang sudah lewat');

        $run = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01'));

        $byCenter = inWorkspace($this->ws, fn () => $run->lines()->with('costCenter')->get()
            ->groupBy(fn ($line) => $line->costCenter->code)->map(fn ($lines) => (float) $lines->sum('amount'))->sortKeys()->all());

        expect($run->run_number)->toBe('PSY-2027-01')
            ->and((float) $run->total)->toBe(523750.0)
            ->and($run->asset_count)->toBe(9)
            ->and($byCenter)->toBe(array_map('floatval', RsuLogisticsData::expectedResults()['depreciation']['by_cost_center']))
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01')))->toThrow(BusinessRuleException::class, 'sudah ditetapkan');

        $sheetInput = fn (string $center) => inWorkspace($this->ws, fn () => [
            'sim_cost_center_id' => SimCostCenter::query()->where('code', $center)->value('id'),
            'sim_service_type_id' => SimServiceType::query()->where('code', 'KONS-UMUM')->value('id'),
            'period' => '2027-01',
            'volume_source' => 'manual',
            'volume' => 100,
            'volume_note' => 'Kasus latihan dosen',
            'lines' => [['kind' => 'direct', 'source' => 'depreciation', 'description' => '', 'amount' => '']],
        ]);

        $sheet = asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveCostSheet::class)->handle($sheetInput('PB-09')));
        $line = $sheet->lines()->sole();

        expect($line->source)->toBe(CostLineSource::Depreciation)
            ->and((float) $line->amount)->toBe(237500.0)
            ->and($line->description)->toBe('Penyusutan aset (U-05C)')
            ->and($line->source_meta['numbers'])->toBe(['PSY-2027-01'])
            ->and($line->source_meta['assets'])->toBe(['AST-0005', 'AST-0006', 'AST-0007'])
            ->and(fn () => asSimRole($this->ws, SimRole::FinanceOfficer, fn () => app(SaveCostSheet::class)->handle($sheetInput('PB-11'))))->toThrow(BusinessRuleException::class, 'Belum ada penyusutan');
    });

    it('barang aset tidak ikut stok, permintaan, maupun pemesanan ulang, dan nomor aset dikenali pemindai', function () {
        inWorkspace($this->ws, function () {
            $codes = app(ReorderPlanner::class)->rows()->map(fn ($row) => $row['item']->code);

            expect($codes)->not->toContain('UMM-005')->not->toContain('UMM-006')->toContain('BHP-006')
                ->and(app(BarcodeResolver::class)->resolveAsset(' ast-0004 ')?->name)->toBe('Lemari pendingin farmasi')
                ->and(app(BarcodeResolver::class)->resolve('AST-0004'))->toBeNull();
        });

        expect(fn () => asSimRole($this->ws, SimRole::RequestingUnit, fn () => app(RequestStock::class)->handle(
            taLocation('IGD'), taLocation('GU'), [SimItem::query()->where('code', 'UMM-005')->value('id') => 1], 'Butuh kursi roda'
        )))->toThrow(BusinessRuleException::class);

        $other = seededWorkspace('B');
        inWorkspace($other, fn () => expect(app(BarcodeResolver::class)->resolveAsset('AST-0004')?->sim_workspace_id)->toBe($other->id));
    });

    it('menyimpan tanda aset dan kondisi simpan di data barang', function () {
        $item = asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(SaveItem::class)->handle([
            'code' => 'UMM-007', 'name' => 'Lemari obat besi', 'category' => 'general', 'base_unit' => 'unit', 'package_unit' => 'dus', 'package_size' => 4,
            'has_expiry' => true, 'warehouse_id' => taLocation('GU')->id, 'min_stock' => 3, 'max_stock' => 9,
            'is_asset' => true, 'asset_group' => 'furniture', 'useful_life_months' => 96, 'residual_value' => '',
        ]));

        expect($item->is_asset)->toBeTrue()
            ->and($item->package_unit)->toBeNull()
            ->and($item->has_expiry)->toBeFalse()
            ->and($item->max_stock)->toBeNull()
            ->and($item->useful_life_months)->toBe(96)
            ->and(fn () => asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle([
                'code' => 'BHP-099', 'name' => 'Vaksin simulasi', 'category' => 'bmhp', 'base_unit' => 'vial', 'has_expiry' => true,
                'warehouse_id' => taLocation('GF')->id, 'min_stock' => 1, 'is_asset' => true, 'asset_group' => 'medical', 'useful_life_months' => 60,
            ])))->toThrow(BusinessRuleException::class, 'barang Umum');

        $cold = asSimRole($this->ws, SimRole::PharmacyWarehouse, fn () => app(SaveItem::class)->handle([
            'code' => 'BHP-099', 'name' => 'Vaksin simulasi', 'category' => 'bmhp', 'base_unit' => 'vial', 'has_expiry' => true,
            'warehouse_id' => taLocation('GF')->id, 'min_stock' => 1, 'storage_condition' => 'cold', 'stability_note' => 'Fiktif: maksimal 1 jam di luar 2–8 °C',
        ]));
        expect($cold->storage_condition)->toBe(StorageCondition::Cold);

        // Barang lama yang sudah punya kartu stok tidak bisa dijadikan aset.
        $soap = inWorkspace($this->ws, fn () => SimItem::query()->where('code', 'UMM-004')->sole());
        expect(fn () => asSimRole($this->ws, SimRole::GeneralWarehouse, fn () => app(SaveItem::class)->handle([
            ...$soap->only(['code', 'name', 'base_unit', 'package_unit', 'package_size', 'has_expiry', 'warehouse_id', 'min_stock', 'max_stock']),
            'category' => 'general', 'is_asset' => true, 'asset_group' => 'office', 'useful_life_months' => 24,
        ], $soap)))->toThrow(BusinessRuleException::class, 'tanda aset tidak bisa diubah');
    });

    it('mendaftarkan semua tabel baru di daftar tabel simulasi (arsip, reset, cadangan)', function () {
        expect(SimTables::inDependencyOrder())->toContain('sim_assets', 'sim_asset_movements', 'sim_asset_disposals', 'sim_depreciation_runs',
            'sim_asset_depreciations', 'sim_temperature_points', 'sim_temperature_readings', 'sim_temperature_excursions');
    });
});

test('tabel suhu & aset ikut diarsipkan, dan reset memulihkan keadaan awal paket', function () {
    Storage::fake(ArchiveAndResetWorkspace::DISK);
    $session = createPracticumSession(studentCount: 2, groupSize: 1);
    $lecturer = $session->practicumClass->lecturer;
    [$workspace, $other] = app(PrepareSession::class)->handle($session, $lecturer)->all();
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    taHandle($workspace, taExcursion($workspace), ['RGN-2704' => ['decision' => 'hold']]);
    asSimRole($workspace, SimRole::FinanceOfficer, fn () => app(PostDepreciation::class)->handle('2027-01'));
    $printer = inWorkspace($workspace, fn () => taAsset('Printer'));
    $disposal = asSimRole($workspace, SimRole::GeneralWarehouse, fn () => app(RequestAssetDisposal::class)->handle($printer, AssetDisposalReason::MajorDamage, 'Papan sirkuit rusak (simulasi)'));
    asSimRole($workspace, SimRole::Approver, fn () => app(DecideAssetDisposal::class)->approve($disposal));

    expect(taExcursion($other)->status)->toBe(TemperatureExcursionStatus::Open)
        ->and(DB::table('sim_depreciation_runs')->where('sim_workspace_id', $other->id)->count())->toBe(0);

    $archive = app(ArchiveAndResetWorkspace::class)->handle($workspace, $lecturer, 'Mengulang latihan suhu & aset');
    $snapshot = json_decode(Storage::disk('local')->get($archive->snapshot_path), true);

    expect($snapshot['tables']['sim_depreciation_runs'])->toHaveCount(1)
        ->and($snapshot['tables']['sim_asset_disposals'])->toHaveCount(1)
        ->and($snapshot['tables']['sim_asset_depreciations'])->toHaveCount(9)
        ->and(collect($snapshot['tables']['sim_temperature_excursions'])->pluck('status')->all())->toBe(['handled'])
        ->and(taExcursion($workspace)->status)->toBe(TemperatureExcursionStatus::Open)
        ->and(DB::table('sim_depreciation_runs')->where('sim_workspace_id', $workspace->id)->count())->toBe(0)
        ->and(DB::table('sim_asset_disposals')->where('sim_workspace_id', $workspace->id)->count())->toBe(0)
        ->and(inWorkspace($workspace, fn () => taAsset('Printer')->status))->toBe(AssetStatus::InUse)
        ->and(inWorkspace($workspace, fn () => SimAsset::query()->count()))->toBe(9)
        ->and(DB::table('sim_temperature_readings')->where('sim_workspace_id', $workspace->id)->count())->toBe(2 * 7 * 48);
});

<?php

use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;
use App\Simulation\Logistics\BarcodeMatch;
use App\Simulation\Logistics\BarcodeResolver;
use App\Support\Barcode;

/*
 * Kode batang U-05C (langkah 22-2): Code 128 untuk label barang (kode barang) dan bets (kode barang/nomor bets),
 * dibaca dengan pemindai USB atau diketik. Rancangan: docs/erd/18-u05c-pengembangan.md.
 */

test('SVG Code 128 sebaris dengan teks alternatif, tanpa deklarasi XML', function () {
    $svg = Barcode::svg('BHP-001/KSA-2702B');

    expect($svg)->toStartWith('<svg')
        ->toContain('aria-label="Kode batang BHP-001/KSA-2702B"')
        ->toContain('viewBox=')
        ->not->toContain('<?xml')
        ->and(substr_count($svg, '<rect'))->toBeGreaterThan(10);
});

test('kode barang dan kode bets terbaca di ruang simulasi aktif', function () {
    $ws = seededWorkspace();

    inWorkspace($ws, function () {
        $resolver = app(BarcodeResolver::class);
        $item = $resolver->resolve(" bhp-001\r\n");
        $batch = $resolver->resolve('BHP-001/KSA-2702B');

        expect($item->type)->toBe(BarcodeMatch::ITEM)
            ->and($item->item->code)->toBe('BHP-001')
            ->and($item->isBatch())->toBeFalse()
            ->and($batch->isBatch())->toBeTrue()
            ->and($batch->batchNumber)->toBe('KSA-2702B')
            ->and($batch->batches)->not->toBeEmpty()
            ->and($batch->batches->every(fn (SimStockBatch $b) => $b->batch_number === 'KSA-2702B'))->toBeTrue()
            ->and($resolver->resolve('BHP-001/TIDAK-ADA'))->toBeNull()
            ->and($resolver->resolve('XYZ-999'))->toBeNull()
            ->and($resolver->resolve(''))->toBeNull();

        $first = SimStockBatch::query()->with('item')->where('batch_number', 'KSA-2702B')->first();
        expect($first->barcode())->toBe('BHP-001/KSA-2702B')
            ->and(SimItem::query()->where('code', 'FRM-002')->first()->barcode())->toBe('FRM-002');
    });
});

test('kode dari paket lain tidak dikenali di ruang tanpa data logistik', function () {
    seededWorkspace();
    $puskesmas = puskesmasWorkspace('B');

    inWorkspace($puskesmas, fn () => expect(app(BarcodeResolver::class)->resolve('BHP-001'))->toBeNull());
});

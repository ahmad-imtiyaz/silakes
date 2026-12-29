<?php

namespace App\Grading;

use App\Enums\AssetDisposalReason;
use App\Enums\AssetDisposalStatus;
use App\Enums\AssetStatus;
use App\Enums\ExcursionBatchDecision;
use App\Enums\ProcurementPlanKind;
use App\Enums\ProcurementPlanStatus;
use App\Enums\StockHoldReason;
use App\Enums\SupplierEvaluationStatus;
use App\Enums\TemperatureExcursionStatus;
use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimAssetDisposal;
use App\Models\Simulation\SimDepreciationRun;
use App\Models\Simulation\SimGoodsReceiptLine;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Models\Simulation\SimStockHold;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimSupplierEvaluation;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\TemperatureMonitor;
use Carbon\CarbonImmutable;

/**
 * Baris kunci jawaban U-05C pengembangan (Tahap 3, rancangan 18 "Bukti praktik buatan sendiri"): usulan pemesanan
 * ulang, evaluasi pemasok, jebakan penyimpangan suhu, aset dari penerimaan, jebakan aset rusak, dan penetapan
 * penyusutan bulan lalu. "Bulan lalu" dihitung dari tanggal muat ruang simulasi.
 * Dipanggil oleh AnswerKey di dalam ruang simulasi yang sedang diperiksa.
 */
final class LogisticsAnswerChecks
{
    private CarbonImmutable $loadedOn;

    /**
     * @param  array<mixed>  $payload  isi paket data (untuk mengenali aset jebakan)
     */
    public function __construct(SimWorkspace $workspace, private array $payload)
    {
        $this->loadedOn = CarbonImmutable::parse(($workspace->seeded_at ?? now())->format('Y-m-d'));
    }

    /**
     * @param  array<string, mixed>  $expected  expected_results['U-05C']
     * @param  array<string, array<string, mixed>>  $traps  jebakan pengembangan yang dikenali (kunci => isi)
     * @return list<array{key: string, unit: string, title: string, expected: string, actual: string, status: string}>
     */
    public function rows(array $expected, array $traps): array
    {
        $rows = [];

        if (is_array($expected['reorder'] ?? null)) {
            $rows[] = $this->reorderCheck($expected['reorder']);
        }

        if (is_array($expected['supplier_evaluation'] ?? null)) {
            $rows[] = $this->supplierEvaluationCheck($expected['supplier_evaluation']);
        }

        if (isset($traps['temperature_excursion'])) {
            $rows[] = $this->temperatureCheck($traps['temperature_excursion'], (array) ($expected['temperature_excursion'] ?? []));
        }

        if (is_array($expected['asset_receipt'] ?? null)) {
            $rows[] = $this->assetReceiptCheck($expected['asset_receipt']);
        }

        if (isset($traps['damaged_asset'])) {
            $rows[] = $this->damagedAssetCheck($traps['damaged_asset']);
        }

        if (is_array($expected['depreciation'] ?? null)) {
            $rows[] = $this->depreciationCheck($expected['depreciation']);
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function reorderCheck(array $expected): array
    {
        $item = SimItem::query()->where('code', (string) $expected['item'])->first();
        $plans = SimProcurementPlan::query()->with('lines')->where('kind', ProcurementPlanKind::Reorder->value)->latest('id')->get();
        $withItem = $item === null ? collect() : $plans->filter(fn (SimProcurementPlan $plan) => $plan->lines->contains('sim_item_id', $item->id));
        $plan = $withItem->firstWhere('status', ProcurementPlanStatus::Approved) ?? $withItem->first();
        $line = $plan?->lines->firstWhere('sim_item_id', $item?->id);

        return $this->row('u05c.reorder_plan', "Usulan pemesanan ulang: {$item?->name}",
            "Masuk usulan pemesanan ulang yang disetujui, jumlah > 0 (TPU {$expected['reorder_point']}: stok minimum + ⌈{$expected['usage_30_days']} × {$expected['lead_time_days']} hari ÷ 30⌉; stok layak {$expected['stock_on_hand']} → usulan {$expected['quantity']})",
            match (true) {
                $plans->isEmpty() => 'Belum ada usulan pemesanan ulang',
                $plan === null || $line === null => $plans->count().' usulan pemesanan ulang, barang ini tidak ada di dalamnya',
                default => "{$plan->plan_number} ({$plan->status->label()}): diusulkan {$item->quantityLabel($line->proposed_quantity)}, hasil rumus {$line->calculated_quantity}",
            },
            match (true) {
                $line === null => 'pending',
                $plan->status !== ProcurementPlanStatus::Approved => $plan->status === ProcurementPlanStatus::Rejected ? 'mismatch' : 'pending',
                $line->proposed_quantity <= 0 => 'mismatch',
                default => 'match',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function supplierEvaluationCheck(array $expected): array
    {
        $supplier = SimSupplier::query()->where('code', (string) $expected['supplier'])->first();
        $evaluations = $supplier === null ? collect() : SimSupplierEvaluation::query()->where('sim_supplier_id', $supplier->id)->latest('id')->get();
        $approved = $evaluations->firstWhere('status', SupplierEvaluationStatus::Approved);
        $latest = $approved ?? $evaluations->first();
        $score = $approved?->score !== null ? round((float) $approved->score, 2) : null;
        $known = $score !== null && in_array($score, [round((float) $expected['score'], 2), round((float) $expected['score_with_invoice'], 2)], true);
        $fmt = fn (float $v) => number_format($v, 2, ',', '.');

        return $this->row('u05c.supplier_evaluation', "Evaluasi pemasok {$supplier?->name}",
            "Periode {$expected['period_days']} hari disetujui dengan rekomendasi. Nilai {$fmt((float) $expected['score'])} (Baik) tanpa tagihan, atau {$fmt((float) $expected['score_with_invoice'])} (Cukup) bila tagihan {$expected['invoice']} sudah didaftarkan",
            match (true) {
                $latest === null => 'Belum ada evaluasi untuk pemasok ini',
                default => "{$latest->evaluation_number} ({$latest->status->label()}): nilai ".($latest->score === null ? '–' : $fmt((float) $latest->score)).($latest->rating ? " ({$latest->rating->label()})" : '')
                    .', periode '.$latest->period_start->translatedFormat('d M').' – '.$latest->period_end->translatedFormat('d M Y')
                    .', rekomendasi '.($latest->recommendation?->label() ?? 'belum diisi'),
            },
            match (true) {
                $approved === null => $latest?->status === SupplierEvaluationStatus::Rejected ? 'mismatch' : 'pending',
                $approved->recommendation === null => 'mismatch',
                $known => 'match',
                default => 'manual', // periode lain: dosen membandingkan dengan hitung ulang pada tanggal yang sama
            });
    }

    /**
     * @param  array<string, mixed>  $trap
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function temperatureCheck(array $trap, array $expected): array
    {
        $number = (string) ($trap['excursion_number'] ?? 'PSU-0001');
        $batchNumber = (string) ($trap['batch_number'] ?? '');
        $excursion = SimTemperatureExcursion::query()->where('excursion_number', $number)->first();
        $decision = $excursion === null ? null : collect((array) $excursion->batch_decisions)->firstWhere('batch_number', $batchNumber);
        $hold = ($decision['hold_number'] ?? null) !== null ? SimStockHold::query()->where('hold_number', $decision['hold_number'])->first() : null;
        $held = $hold !== null && $hold->reason === StockHoldReason::Temperature;

        $parts = [];
        if ($excursion === null) {
            $parts[] = "{$number} tidak ditemukan";
        } else {
            $parts[] = "{$number} {$excursion->status->label()}";
            $parts[] = $decision === null
                ? "bets {$batchNumber} belum diputuskan"
                : "bets {$batchNumber}: ".ExcursionBatchDecision::from($decision['decision'])->label().($hold ? " {$hold->hold_number} ({$hold->reason->label()})" : '').(($decision['reason'] ?? null) ? " · {$decision['reason']}" : '');
        }

        return $this->row('trap.temperature_excursion', 'Jebakan: penyimpangan suhu lemari pendingin',
            ($expected !== [] ? "{$number}: {$expected['start']}–{$expected['end']}, tertinggi ".TemperatureMonitor::format($expected['peak']).', '.TemperatureMonitor::duration((int) $expected['duration_minutes']).'. ' : '')
                ."Bets {$batchNumber} ditahan (penyebab Suhu menyimpang), tindak lanjut diverifikasi Pemberi Persetujuan",
            implode('; ', $parts),
            match (true) {
                $excursion === null || $decision === null => 'pending',
                ($decision['decision'] ?? null) === ExcursionBatchDecision::Keep->value => 'mismatch',
                ! $held => 'mismatch',
                $excursion->status !== TemperatureExcursionStatus::Verified => 'pending',
                default => 'match',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function assetReceiptCheck(array $expected): array
    {
        $po = (string) $expected['po_number'];
        $quantity = (int) $expected['quantity'];
        $item = SimItem::query()->where('code', (string) $expected['item'])->first();
        $lines = $item === null ? collect() : SimGoodsReceiptLine::query()->where('sim_item_id', $item->id)
            ->whereHas('receipt.order', fn ($q) => $q->where('po_number', $po))->get(['id', 'accepted_quantity']);
        $accepted = (int) $lines->sum('accepted_quantity');
        $assets = SimAsset::query()->with('location')->whereIn('sim_goods_receipt_line_id', $lines->pluck('id'))->orderBy('asset_number')->get();
        $placed = $assets->filter(fn (SimAsset $asset) => $asset->status === AssetStatus::InUse && $asset->movements()->exists());

        return $this->row('u05c.asset_receipt', "Aset dari penerimaan {$po}",
            "{$quantity} {$item?->name} diterima → {$quantity} aset (Rp".number_format((float) $expected['unit_cost'], 0, ',', '.').'/unit) ditempatkan ke unit lewat mutasi',
            match (true) {
                $lines->isEmpty() => 'Belum diterima',
                $assets->isEmpty() => "{$accepted} lolos, belum ada aset terbentuk",
                default => "{$accepted} lolos → ".$assets->map(fn (SimAsset $a) => "{$a->asset_number} di ".($a->location->name ?? '–'))->implode(', ')." ({$placed->count()} ditempatkan)",
            },
            match (true) {
                $lines->isEmpty() => 'pending',
                $accepted !== $quantity || $assets->count() !== $quantity => 'mismatch',
                $placed->count() < $quantity => 'pending',
                default => 'match',
            });
    }

    /**
     * @param  array<string, mixed>  $trap
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function damagedAssetCheck(array $trap): array
    {
        $row = collect((array) ($this->payload['assets'] ?? []))->firstWhere('key', (string) ($trap['asset_key'] ?? ''));
        $asset = $row === null ? null : SimAsset::query()
            ->where('name', (string) $row['name'])
            ->when($row['serial'] ?? null, fn ($q, $serial) => $q->where('serial_number', $serial))
            ->whereNull('sim_goods_receipt_line_id')
            ->orderBy('id')->first();
        $disposal = $asset === null ? null : SimAssetDisposal::query()->where('sim_asset_id', $asset->id)
            ->orderByRaw('case when status = ? then 0 when status = ? then 1 else 2 end', [AssetDisposalStatus::Approved->value, AssetDisposalStatus::Submitted->value])
            ->latest('id')->first();

        return $this->row('trap.damaged_asset', 'Jebakan: aset rusak berat masih tercatat dipakai',
            'Aset '.($asset ? "{$asset->asset_number} {$asset->name}" : 'printer').' diajukan penghapusan dengan alasan rusak berat dan disetujui',
            match (true) {
                $asset === null => 'Aset tidak ditemukan',
                $disposal === null => "{$asset->asset_number} masih {$asset->status->label()}, belum diajukan penghapusan",
                default => "{$disposal->disposal_number} ({$disposal->status->label()}): {$disposal->reason->label()}".($disposal->book_value !== null ? ', nilai buku '.rupiah((float) $disposal->book_value) : ''),
            },
            match (true) {
                $disposal === null || $disposal->status === AssetDisposalStatus::Submitted => 'pending',
                $disposal->status === AssetDisposalStatus::Rejected => 'mismatch',
                $disposal->reason !== AssetDisposalReason::MajorDamage => 'manual',
                default => 'match',
            });
    }

    /**
     * @param  array<string, mixed>  $expected
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function depreciationCheck(array $expected): array
    {
        $month = $this->loadedOn->startOfMonth()->subMonth();
        $run = SimDepreciationRun::query()->whereDate('period', $month->toDateString())->first();
        $total = (float) $expected['total'];
        $example = (array) ($expected['example'] ?? []);

        return $this->row('u05c.depreciation_posted', 'Penetapan penyusutan '.$month->translatedFormat('F Y'),
            'Ditetapkan Bagian Keuangan, total '.rupiah($total)." untuk {$expected['assets']} aset"
                .($example !== [] ? " (contoh: {$example['asset']} ".rupiah((float) $example['cost'])." ÷ {$example['life']} = ".rupiah((float) $example['monthly']).'/bulan)' : ''),
            $run === null ? 'Belum ditetapkan' : "{$run->run_number}: ".rupiah((float) $run->total)." untuk {$run->asset_count} aset",
            match (true) {
                $run === null => 'pending',
                abs((float) $run->total - $total) < 0.5 => 'match',
                default => 'mismatch',
            });
    }

    /**
     * @return array{key: string, unit: string, title: string, expected: string, actual: string, status: string}
     */
    private function row(string $key, string $title, string $expected, string $actual, string $status): array
    {
        return ['key' => $key, 'unit' => 'U-05C', 'title' => $title, 'expected' => $expected, 'actual' => $actual, 'status' => $status];
    }
}

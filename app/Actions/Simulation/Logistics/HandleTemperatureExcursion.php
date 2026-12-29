<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\ExcursionBatchDecision;
use App\Enums\SimAbility;
use App\Enums\StockHoldReason;
use App\Enums\TemperatureExcursionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockBatch;
use App\Models\Simulation\SimTemperatureExcursion;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Gudang Farmasi menindaklanjuti penyimpangan suhu (rancangan 18 bagian D): dugaan penyebab, tindakan
 * segera, dan keputusan **per bets terdampak**: *tahan* (stok tertahan baru penyebab "Suhu menyimpang", lewat
 * aturan tahan stok Tahap 2) atau *tetap dipakai* dengan alasan. Aplikasi tidak menilai kelayakan barang:
 * mahasiswa memutuskan dari catatan stabilitas fiktif di data barang.
 *
 * Penyimpangan yang masih berlangsung belum bisa ditindaklanjuti. Bila dikembalikan oleh Pemberi Persetujuan,
 * bets yang sudah ditahan tetap tertahan; keputusan bets lain boleh diubah.
 */
class HandleTemperatureExcursion
{
    public function __construct(private SimContext $sim, private HoldStock $hold) {}

    /**
     * @param  array<int|string, array{decision?: ?string, reason?: ?string}>  $decisions  id bets terdampak => keputusan
     */
    public function handle(SimTemperatureExcursion $excursion, ?string $suspectedCause, ?string $immediateAction, array $decisions): SimTemperatureExcursion
    {
        $this->sim->authorize(SimAbility::MonitorTemperature);
        $this->sim->assertInWorkspace($excursion);

        $cause = LogisticsRules::text($suspectedCause);
        $action = LogisticsRules::text($immediateAction);

        if ($cause === null || mb_strlen($cause) < 5) {
            throw new BusinessRuleException('Tulis dugaan penyebab penyimpangan (minimal 5 karakter).');
        }

        if ($action === null || mb_strlen($action) < 5) {
            throw new BusinessRuleException('Tulis tindakan segera yang sudah dilakukan (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($excursion, $cause, $action, $decisions): SimTemperatureExcursion {
            $excursion = SimTemperatureExcursion::query()->with('point')->lockForUpdate()->findOrFail($excursion->id);

            if ($excursion->status !== TemperatureExcursionStatus::Open) {
                throw new BusinessRuleException("Penyimpangan {$excursion->excursion_number} berstatus {$excursion->status->label()}; hanya penyimpangan terbuka yang bisa ditindaklanjuti.");
            }

            if ($excursion->isOngoing()) {
                throw new BusinessRuleException("Penyimpangan {$excursion->excursion_number} masih berlangsung (belum ada bacaan yang kembali normal). Ambil data sensor atau catat suhu manual lebih dulu.");
            }

            $previous = collect((array) $excursion->batch_decisions)->keyBy('batch_id');
            $result = [];

            foreach ((array) $excursion->affected_batches as $affected) {
                $batchId = (int) $affected['batch_id'];
                $label = "{$affected['item_name']} bets {$affected['batch_number']}";
                $earlier = $previous->get($batchId);

                if ($earlier !== null && ($earlier['hold_number'] ?? null) !== null) {
                    $result[] = $earlier; // sudah ditahan pada tindak lanjut sebelumnya

                    continue;
                }

                $row = (array) ($decisions[$batchId] ?? $decisions[(string) $batchId] ?? []);
                $decision = ExcursionBatchDecision::tryFrom((string) ($row['decision'] ?? ''))
                    ?? throw new BusinessRuleException("{$label}: pilih keputusan (tahan atau tetap dipakai).");
                $reason = LogisticsRules::text(isset($row['reason']) ? (string) $row['reason'] : null);

                if ($decision === ExcursionBatchDecision::Keep && ($reason === null || mb_strlen($reason) < 5)) {
                    throw new BusinessRuleException("{$label}: tulis alasan bets tetap dipakai (minimal 5 karakter), mis. dasar dari catatan stabilitas.");
                }

                $entry = ['batch_id' => $batchId, 'item_code' => $affected['item_code'], 'batch_number' => $affected['batch_number'],
                    'decision' => $decision->value, 'reason' => $reason, 'quantity' => null, 'hold_number' => null];

                if ($decision === ExcursionBatchDecision::Hold) {
                    $batch = SimStockBatch::query()->find($batchId);

                    if ($batch === null || $batch->quantity <= 0) {
                        throw new BusinessRuleException("{$label}: saldo bets ini sudah habis di lokasi titik pantau, jadi tidak ada yang bisa ditahan. Pilih tetap dipakai dan tulis keterangannya.");
                    }

                    $hold = $this->hold->handle($batch, $batch->quantity, StockHoldReason::Temperature,
                        "Penyimpangan suhu {$excursion->excursion_number} ({$excursion->point->name}, puncak "
                        .number_format((float) $excursion->peak_temp, 1, ',', '.').' °C, '.$excursion->duration_minutes.' menit)'.($reason ? ". {$reason}" : ''));
                    $entry['quantity'] = $hold->quantity;
                    $entry['hold_number'] = $hold->hold_number;
                }

                $result[] = $entry;
            }

            $excursion->update([
                'suspected_cause' => $cause,
                'immediate_action' => $action,
                'batch_decisions' => $result,
                'status' => TemperatureExcursionStatus::Handled,
                'handled_at' => now(),
                'handled_by' => auth()->id(),
                'handler_sim_role' => $this->sim->current->role()?->value,
            ]);

            $this->sim->activity->log('temperature_excursion_handled', "Menindaklanjuti penyimpangan suhu {$excursion->excursion_number} ({$excursion->point->name})", $excursion, [
                'held' => collect($result)->pluck('hold_number')->filter()->values()->all(),
                'kept' => collect($result)->where('decision', ExcursionBatchDecision::Keep->value)->pluck('batch_number')->values()->all(),
            ], $cause);

            return $excursion;
        });
    }
}

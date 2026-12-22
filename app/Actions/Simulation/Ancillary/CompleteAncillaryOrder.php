<?php

namespace App\Actions\Simulation\Ancillary;

use App\Enums\AncillaryOrderStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAncillaryOrder;
use App\Simulation\SimContext;
use App\Simulation\VisitServiceRecorder;
use Illuminate\Support\Facades\DB;

/**
 * Menyelesaikan pemeriksaan penunjang. Teks hasil diambil dari paket data (FIKTIF, disiapkan dosen);
 * aplikasi tidak menafsirkan hasil. Layanannya otomatis dicatat untuk ditagihkan.
 */
class CompleteAncillaryOrder
{
    public const FALLBACK_RESULT = 'Hasil pemeriksaan (fiktif) tersedia sesuai paket data praktik.';

    public function __construct(private SimContext $sim, private VisitServiceRecorder $services) {}

    public function handle(SimAncillaryOrder $order): SimAncillaryOrder
    {
        $this->sim->authorize(SimAbility::ProcessAncillary);
        $this->sim->assertInWorkspace($order);

        if ($order->status !== AncillaryOrderStatus::Processing) {
            throw new BusinessRuleException('Terima dan proses permintaan ini terlebih dulu sebelum menyelesaikannya.');
        }

        $results = $this->sim->workspace()->datasetPayload()['ancillary_results'] ?? [];
        $resultText = $results[$order->serviceType->code] ?? self::FALLBACK_RESULT;

        DB::transaction(function () use ($order, $resultText) {
            $now = now();
            $order->update(['status' => AncillaryOrderStatus::Done, 'completed_at' => $now, 'result_text' => $resultText]);
            $this->services->record($order->visit, $order->serviceType, order: $order, performedAt: $now);
            $this->sim->activity->log('ancillary_completed', "Hasil {$order->serviceType->name} kunjungan {$order->visit->visit_number} diserahkan", $order);
        });

        return $order;
    }
}

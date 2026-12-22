<?php

namespace App\Actions\Simulation\Ancillary;

use App\Enums\AncillaryOrderStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimAncillaryOrder;
use App\Simulation\SimContext;

/**
 * Petugas penunjang menerima permintaan dan mulai memprosesnya.
 */
class StartAncillaryOrder
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimAncillaryOrder $order): SimAncillaryOrder
    {
        $this->sim->authorize(SimAbility::ProcessAncillary);
        $this->sim->assertInWorkspace($order);

        if ($order->status !== AncillaryOrderStatus::Requested) {
            throw new BusinessRuleException('Permintaan ini sudah diproses.');
        }

        $order->update(['status' => AncillaryOrderStatus::Processing, 'processing_at' => now()]);

        return $order;
    }
}

<?php

namespace App\Simulation\Ledger;

use App\Enums\JournalSourceType;
use App\Simulation\Ledger\Sources\AssetDisposalSource;
use App\Simulation\Ledger\Sources\BillAdjustmentSource;
use App\Simulation\Ledger\Sources\BillSource;
use App\Simulation\Ledger\Sources\ClaimPaymentSource;
use App\Simulation\Ledger\Sources\DeductionRemittanceSource;
use App\Simulation\Ledger\Sources\DepreciationSource;
use App\Simulation\Ledger\Sources\JournalSource;
use App\Simulation\Ledger\Sources\PaymentSource;
use App\Simulation\Ledger\Sources\PayrollPaymentSource;
use App\Simulation\Ledger\Sources\PayrollSource;
use App\Simulation\Ledger\Sources\SupplierInvoiceSource;
use App\Simulation\Ledger\Sources\SupplierPaymentSource;

/**
 * Semua jenis dokumen sumber jurnal, urut alur transaksi (tagihan → kuitansi → belanja → aset → gaji → klaim).
 */
final class SourceRegistry
{
    /** @var array<string, class-string<JournalSource>> */
    private const SOURCES = [
        JournalSourceType::Bill->value => BillSource::class,
        JournalSourceType::BillAdjustment->value => BillAdjustmentSource::class,
        JournalSourceType::Payment->value => PaymentSource::class,
        JournalSourceType::SupplierInvoice->value => SupplierInvoiceSource::class,
        JournalSourceType::SupplierPayment->value => SupplierPaymentSource::class,
        JournalSourceType::Depreciation->value => DepreciationSource::class,
        JournalSourceType::AssetDisposal->value => AssetDisposalSource::class,
        JournalSourceType::Payroll->value => PayrollSource::class,
        JournalSourceType::PayrollPayment->value => PayrollPaymentSource::class,
        JournalSourceType::DeductionRemittance->value => DeductionRemittanceSource::class,
        JournalSourceType::ClaimPayment->value => ClaimPaymentSource::class,
    ];

    /**
     * @return list<JournalSource>
     */
    public function all(): array
    {
        return array_values(array_map(fn (string $class) => app($class), self::SOURCES));
    }

    public function for(JournalSourceType $type): JournalSource
    {
        return app(self::SOURCES[$type->value]);
    }
}

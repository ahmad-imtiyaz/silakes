<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis dokumen sumber yang diubah menjadi usulan jurnal (rancangan 20 bagian B). Satu dokumen = satu jurnal.
 * Daftar gaji, pembayaran gaji, setoran potongan, dan pembayaran klaim ditambahkan di langkah 24-4.
 */
enum JournalSourceType: string
{
    use HasOptions;

    case Bill = 'bill';
    case BillAdjustment = 'bill_adjustment';
    case Payment = 'payment';
    case SupplierInvoice = 'supplier_invoice';
    case SupplierPayment = 'supplier_payment';
    case Depreciation = 'depreciation';
    case AssetDisposal = 'asset_disposal';
    case Payroll = 'payroll';
    case PayrollPayment = 'payroll_payment';
    case DeductionRemittance = 'deduction_remittance';
    case ClaimPayment = 'claim_payment';

    public function label(): string
    {
        return match ($this) {
            self::Bill => 'Tagihan pasien final',
            self::BillAdjustment => 'Koreksi rincian tagihan',
            self::Payment => 'Kuitansi kasir',
            self::SupplierInvoice => 'Tagihan pemasok disetujui',
            self::SupplierPayment => 'Bukti kas keluar pemasok',
            self::Depreciation => 'Penetapan penyusutan',
            self::AssetDisposal => 'Penghapusan aset',
            self::Payroll => 'Daftar gaji disetujui',
            self::PayrollPayment => 'Pembayaran gaji',
            self::DeductionRemittance => 'Setoran potongan gaji',
            self::ClaimPayment => 'Pembayaran klaim penjamin',
        };
    }

    public function module(): string
    {
        return match ($this) {
            self::Bill, self::BillAdjustment, self::Payment => 'Tagihan & Kasir',
            self::SupplierInvoice, self::SupplierPayment => 'Belanja & Utang Pemasok',
            self::Depreciation, self::AssetDisposal => 'Aset & Penyusutan (U-05C)',
            self::Payroll, self::PayrollPayment, self::DeductionRemittance => 'Penggajian',
            self::ClaimPayment => 'Klaim Penjamin',
        };
    }
}

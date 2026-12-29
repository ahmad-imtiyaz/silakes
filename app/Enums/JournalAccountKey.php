<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Pemetaan akun jurnal (rancangan 20 bagian A): akun yang dipakai usulan jurnal otomatis selain akun
 * pendapatan per jenis layanan dan akun belanja per barang (sudah dipasang sejak Langkah 16).
 * Disalin dari paket, bisa diubah Bagian Keuangan; setiap kunci hanya menerima akun berjenis tertentu.
 */
enum JournalAccountKey: string
{
    use HasOptions;

    case Cash = 'cash';
    case Bank = 'bank';
    case PatientReceivable = 'patient_receivable';
    case PayerReceivable = 'payer_receivable';
    case FixedAsset = 'fixed_asset';
    case AccumulatedDepreciation = 'accumulated_depreciation';
    case SupplierPayable = 'supplier_payable';
    case SalaryPayable = 'salary_payable';
    case DeductionPayable = 'deduction_payable';
    case Equity = 'equity';
    case DefaultRevenue = 'default_revenue';
    case ClaimDifference = 'claim_difference';
    case SalaryExpense = 'salary_expense';
    case DepreciationExpense = 'depreciation_expense';
    case DisposalLoss = 'disposal_loss';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Kas tunai',
            self::Bank => 'Bank',
            self::PatientReceivable => 'Piutang pasien',
            self::PayerReceivable => 'Piutang penjamin',
            self::FixedAsset => 'Aset tetap',
            self::AccumulatedDepreciation => 'Akumulasi penyusutan',
            self::SupplierPayable => 'Utang pemasok',
            self::SalaryPayable => 'Utang gaji',
            self::DeductionPayable => 'Utang potongan gaji',
            self::Equity => 'Ekuitas (penyeimbang saldo awal)',
            self::DefaultRevenue => 'Pendapatan bila rincian tidak diketahui',
            self::ClaimDifference => 'Selisih klaim penjamin',
            self::SalaryExpense => 'Beban pegawai (gaji)',
            self::DepreciationExpense => 'Beban penyusutan',
            self::DisposalLoss => 'Kerugian penghapusan aset',
        };
    }

    /** Dokumen sumber yang memakai akun ini (keterangan di tab Pemetaan jurnal). */
    public function usage(): string
    {
        return match ($this) {
            self::Cash => 'Kuitansi tunai, bukti kas keluar tunai',
            self::Bank => 'Kuitansi non-tunai, bukti kas keluar transfer, pembayaran gaji, penerimaan klaim',
            self::PatientReceivable => 'Tagihan pasien final, koreksi rincian, semua kuitansi kasir',
            self::PayerReceivable => 'Kuitansi cara penjamin, pembayaran klaim',
            self::FixedAsset => 'Tagihan pemasok barang aset, penghapusan aset',
            self::AccumulatedDepreciation => 'Penetapan penyusutan, penghapusan aset',
            self::SupplierPayable => 'Tagihan pemasok disetujui, bukti kas keluar pemasok',
            self::SalaryPayable => 'Daftar gaji disetujui, pembayaran gaji',
            self::DeductionPayable => 'Daftar gaji disetujui, setoran potongan',
            self::Equity => 'Jurnal saldo awal',
            self::DefaultRevenue => 'Koreksi rincian tagihan tanpa rincian asal',
            self::ClaimDifference => 'Pembayaran klaim (selisih tarif paket)',
            self::SalaryExpense => 'Daftar gaji disetujui',
            self::DepreciationExpense => 'Penetapan penyusutan',
            self::DisposalLoss => 'Penghapusan aset (nilai buku)',
        };
    }

    public function accountType(): AccountType
    {
        return match ($this) {
            self::Cash, self::Bank => AccountType::Cash,
            self::PatientReceivable, self::PayerReceivable => AccountType::Receivable,
            self::FixedAsset, self::AccumulatedDepreciation => AccountType::FixedAsset,
            self::SupplierPayable, self::SalaryPayable, self::DeductionPayable => AccountType::Payable,
            self::Equity => AccountType::Equity,
            self::DefaultRevenue, self::ClaimDifference => AccountType::Revenue,
            self::SalaryExpense, self::DepreciationExpense, self::DisposalLoss => AccountType::Expense,
        };
    }
}

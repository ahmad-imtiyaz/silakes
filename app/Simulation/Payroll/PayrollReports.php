<?php

namespace App\Simulation\Payroll;

use App\Livewire\Simulation\Finance\PayrollShow;
use App\Models\Simulation\SimPayroll;
use App\Models\Simulation\SimPayrollLine;
use App\Simulation\Finance\FinanceReportSection;
use App\Simulation\Finance\FinanceReportTable;

/**
 * Cetak & ekspor daftar gaji DG- (langkah 24-5): baris per pegawai dan rekap beban per pusat biaya. Angkanya dibaca
 * dari baris yang tersimpan, sama dengan layar.
 */
final class PayrollReports
{
    public function payroll(SimPayroll $payroll): FinanceReportTable
    {
        $lines = $payroll->lines()->orderBy('employee_number')->get();
        $settings = PayrollSettings::fromFrozen((array) $payroll->settings);

        $rows = $lines->map(fn (SimPayrollLine $line) => [
            $line->employee_number,
            $line->employee_name,
            trim($line->profession.($line->position ? ' · '.$line->position : '')),
            $line->payroll_group->label(),
            implode(', ', array_map(fn (array $part) => (string) ($part['code'] ?? '–'), (array) $line->cost_split)),
            "{$line->days_paid}/{$line->days_in_month}",
            (float) $line->base_salary,
            (float) $line->allowance,
            (float) $line->salary_amount,
            (float) $line->overtime,
            implode(', ', $line->overtimeRecaps()),
            (float) $line->gross,
            (float) $line->contribution,
            (float) $line->tax,
            (float) $line->net,
        ])->all();

        $recap = array_map(fn (array $row) => [$row['code'], $row['name'], $row['employees'], $row['salary'], $row['overtime'], $row['total']], PayrollShow::costCenterRecap($lines));

        return new FinanceReportTable(
            'daftar-gaji',
            "Daftar Gaji {$payroll->payroll_number}",
            'Gaji pokok, tunjangan, dan honor fiktif dari data pegawai; lembur dari rekap RLB- yang diteruskan; potongan dengan persentase latihan (bukan aturan pajak atau iuran resmi).',
            array_filter([
                'Nomor' => $payroll->payroll_number,
                'Bulan gaji' => $payroll->period->translatedFormat('F Y'),
                'Status' => $payroll->status->label(),
                'Jumlah pegawai' => (string) $payroll->employee_count,
                'Angka latihan' => 'Iuran '.angka($settings->contributionRate).'% (kelompok gaji) · pajak '.angka($settings->taxRate).'% di atas '.rupiah($settings->taxThreshold),
                'Bukti kas keluar gaji' => $payroll->payment_number,
                'Bukti kas keluar setoran potongan' => $payroll->remittance_number,
            ]),
            [
                new FinanceReportSection(
                    'Gaji per pegawai',
                    ['No. pegawai', 'Nama', 'Profesi · jabatan', 'Kelompok', 'Pusat biaya', 'Hari dibayar', 'Gaji pokok', 'Tunjangan', 'Gaji & tunjangan', 'Lembur', 'Rekap lembur', 'Bruto', 'Iuran', 'Pajak', 'Neto'],
                    $rows,
                    [6, 7, 8, 9, 11, 12, 13, 14],
                    [null, 'Jumlah', null, null, null, null, null, null, (float) $payroll->total_salary, (float) $payroll->total_overtime, null, (float) $payroll->total_gross, (float) $payroll->total_contribution, (float) $payroll->total_tax, (float) $payroll->total_net],
                    'Tidak ada pegawai yang digaji.',
                ),
                new FinanceReportSection(
                    'Beban per pusat biaya',
                    ['Kode', 'Pusat biaya', 'Pegawai', 'Gaji & tunjangan', 'Lembur', 'Jumlah beban'],
                    $recap,
                    [3, 4, 5],
                    [null, 'Jumlah', null, (float) $payroll->total_salary, (float) $payroll->total_overtime, (float) $payroll->total_gross],
                ),
            ],
            'penggajian',
        );
    }
}

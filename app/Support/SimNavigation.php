<?php

namespace App\Support;

use App\Enums\SimAbility;
use App\Simulation\SimGate;

/**
 * Menu ruang simulasi. Menu hanya tampil bila peran aktif memiliki salah satu izinnya
 * (AGENT.md §2.5b: peran simulasi membatasi menu dan tindakan). Dosen pengampu melihat semuanya (§4.2).
 */
final class SimNavigation
{
    /**
     * @return list<array{heading: string, items: list<array{label: string, route: string, icon: string, also: list<string>}>}>
     */
    public static function for(SimGate $gate, bool $supervisor = false): array
    {
        $menu = [];

        foreach (self::groups() as $heading => $items) {
            // Dosen pengampu (mode pantau) melihat semua menu dalam mode baca.
            $visible = array_values(array_filter($items, fn (array $item) => $supervisor || $item['abilities'] === [] || collect($item['abilities'])->contains(fn (SimAbility $a) => $gate->canView($a))));

            if ($visible !== []) {
                $menu[] = [
                    'heading' => $heading,
                    'items' => array_map(fn (array $item) => ['label' => $item['label'], 'route' => $item['route'], 'icon' => $item['icon'], 'also' => $item['also'] ?? []], $visible),
                ];
            }
        }

        return $menu;
    }

    /**
     * Seluruh menu per grup beserta izin yang membukanya (abilities kosong = selalu tampil).
     * 'also' = rute sub-halaman yang ikut menyalakan menu ini di sidebar.
     *
     * @return array<string, list<array{label: string, route: string, icon: string, abilities: list<SimAbility>, also?: list<string>}>>
     */
    private static function groups(): array
    {
        return [
            'Pelayanan (U-01)' => [
                ['label' => 'Pendaftaran', 'route' => 'sim.registration', 'icon' => 'identification', 'abilities' => [SimAbility::RegisterPatient, SimAbility::RegisterVisit]],
                ['label' => 'Antrean & Poli', 'route' => 'sim.queue', 'icon' => 'queue-list', 'abilities' => [SimAbility::ServeVisit, SimAbility::RegisterVisit, SimAbility::ViewClinicalContent]],
                ['label' => 'Penunjang', 'route' => 'sim.ancillary', 'icon' => 'beaker', 'abilities' => [SimAbility::ProcessAncillary, SimAbility::OrderAncillary]],
                ['label' => 'Rawat Inap', 'route' => 'sim.inpatient', 'icon' => 'home-modern', 'abilities' => [SimAbility::ManageAdmission, SimAbility::ViewClinicalContent]],
            ],
            'Rekam Medis (U-02)' => [
                ['label' => 'Indeks & Berkas', 'route' => 'sim.records.index', 'icon' => 'folder-open', 'abilities' => [SimAbility::ManageRecordFiles, SimAbility::ViewClinicalContent]],
                ['label' => 'Daftar RME', 'route' => 'sim.records', 'icon' => 'document-text', 'abilities' => [SimAbility::ViewClinicalContent, SimAbility::EditRecordDraft, SimAbility::CodeRecord]],
                ['label' => 'Indeks Kasus', 'route' => 'sim.records.cases', 'icon' => 'list-bullet', 'abilities' => [SimAbility::ViewClinicalContent]],
                ['label' => 'Kerahasiaan', 'route' => 'sim.records.privacy', 'icon' => 'shield-check', 'abilities' => [SimAbility::ApproveRelease]],
            ],
            'Sistem Informasi (U-03)' => [
                ['label' => 'Dasbor', 'route' => 'sim.reports.dashboard', 'icon' => 'chart-bar', 'abilities' => [SimAbility::ViewReports]],
                ['label' => 'Rekap & Indikator', 'route' => 'sim.reports.recap', 'icon' => 'table-cells', 'abilities' => [SimAbility::ViewReports]],
                ['label' => 'Laporan', 'route' => 'sim.reports.index', 'icon' => 'document-chart-bar', 'abilities' => [SimAbility::ViewReports]],
                ['label' => 'Data Sumber', 'route' => 'sim.reports.source', 'icon' => 'magnifying-glass-circle', 'abilities' => [SimAbility::ViewSourceData]],
                ['label' => 'Impor & Validasi', 'route' => 'sim.imports.index', 'icon' => 'arrow-up-tray', 'abilities' => [SimAbility::ViewReports, SimAbility::ImportData, SimAbility::VerifyImport]],
                ['label' => 'Kamus Data', 'route' => 'sim.imports.dictionary', 'icon' => 'book-open', 'abilities' => [SimAbility::ViewReports]],
                ['label' => 'Pertukaran Data', 'route' => 'sim.exchange.index', 'icon' => 'arrows-right-left', 'abilities' => [SimAbility::ViewReports, SimAbility::ExchangeData]],
            ],
            // U-05A: urutan menu = tabel fitur dokumen Bu Arum (rancangan 13).
            'SDM (U-05A)' => [
                ['label' => 'Data Pegawai & Organisasi', 'route' => 'sim.hr.employees', 'icon' => 'user-group', 'abilities' => [SimAbility::ViewHr], 'also' => ['sim.hr.employee']],
                ['label' => 'Analisis Jabatan', 'route' => 'sim.hr.jobs', 'icon' => 'briefcase', 'abilities' => [SimAbility::ViewHrPlanning], 'also' => ['sim.hr.job', 'sim.hr.job.create']],
                ['label' => 'Analisis Beban Kerja', 'route' => 'sim.hr.workloads', 'icon' => 'calculator', 'abilities' => [SimAbility::ViewHrPlanning], 'also' => ['sim.hr.workload', 'sim.hr.workload.create']],
                ['label' => 'Jadwal & Shift', 'route' => 'sim.hr.schedule', 'icon' => 'calendar-days', 'abilities' => [SimAbility::ViewSchedule]],
                ['label' => 'Kehadiran, Cuti & Lembur', 'route' => 'sim.hr.attendance', 'icon' => 'clock', 'abilities' => [SimAbility::ViewAttendance]],
                ['label' => 'Dokumen & Kompetensi', 'route' => 'sim.hr.documents', 'icon' => 'document-check', 'abilities' => [SimAbility::ViewHr]],
                ['label' => 'Dasbor Ketenagaan', 'route' => 'sim.hr.dashboard', 'icon' => 'presentation-chart-bar', 'abilities' => [SimAbility::ViewHrDashboard]],
            ],
            // U-05B: urutan menu = tabel fitur dokumen Bu Arum (Tahap 1 + lanjutan Tahap 2).
            'Keuangan (U-05B)' => [
                ['label' => 'Akun, Pusat Biaya & Tarif', 'route' => 'sim.finance.setup', 'icon' => 'book-open', 'abilities' => [SimAbility::ViewFinance]],
                ['label' => 'Rencana Anggaran', 'route' => 'sim.finance.budgets', 'icon' => 'building-library', 'abilities' => [SimAbility::ViewFinance], 'also' => ['sim.finance.budget', 'sim.finance.budget.create']],
                ['label' => 'Tagihan & Kasir', 'route' => 'sim.billing', 'icon' => 'banknotes', 'abilities' => [SimAbility::ManageBilling, SimAbility::RecordPayment, SimAbility::ApprovePaymentCorrection, SimAbility::ViewReconciliation]],
                ['label' => 'Rekap Kas', 'route' => 'sim.billing.cash', 'icon' => 'calculator', 'abilities' => [SimAbility::ManageBilling, SimAbility::RecordPayment, SimAbility::ApprovePaymentCorrection, SimAbility::ViewReports]],
                ['label' => 'Belanja & Utang Pemasok', 'route' => 'sim.finance.invoices', 'icon' => 'document-text', 'abilities' => [SimAbility::ViewFinance], 'also' => ['sim.finance.invoice']],
                ['label' => 'Biaya Layanan & Unit', 'route' => 'sim.finance.costs', 'icon' => 'chart-pie', 'abilities' => [SimAbility::ViewFinance], 'also' => ['sim.finance.cost', 'sim.finance.cost.create']],
                ['label' => 'Rekonsiliasi & Laporan', 'route' => 'sim.finance.reconciliation', 'icon' => 'scale', 'abilities' => [SimAbility::ViewReconciliation]],
            ],
            // U-05C: urutan menu = tabel fitur dokumen Bu Arum. Semua peran logistik (dan Bagian Keuangan)
            // melihat; tombol ubah mengikuti kewenangan per gudang. Pimpinan hanya Dasbor Persediaan.
            'Logistik (U-05C)' => [
                ['label' => 'Data Barang & Pemasok', 'route' => 'sim.logistics.items', 'icon' => 'archive-box', 'abilities' => [SimAbility::ViewStock]],
                ['label' => 'Perencanaan & Pengadaan', 'route' => 'sim.logistics.procurement', 'icon' => 'clipboard-document-list', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.plan']],
                ['label' => 'Penerimaan', 'route' => 'sim.logistics.receipts', 'icon' => 'inbox-arrow-down', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.receive']],
                ['label' => 'Stok', 'route' => 'sim.logistics.stock', 'icon' => 'cube', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.card']],
                ['label' => 'Permintaan & Distribusi', 'route' => 'sim.logistics.distribution', 'icon' => 'truck', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.transfer']],
                ['label' => 'Stok Opname', 'route' => 'sim.logistics.opnames', 'icon' => 'clipboard-document-check', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.opname']],
                ['label' => 'Retur & Penarikan', 'route' => 'sim.logistics.holds', 'icon' => 'arrow-uturn-left', 'abilities' => [SimAbility::ViewStock]],
                ['label' => 'Dasbor Persediaan', 'route' => 'sim.logistics.dashboard', 'icon' => 'presentation-chart-bar', 'abilities' => [SimAbility::ViewInventoryDashboard]],
            ],
            // Data induk bersama: semua peran boleh membaca (abilities kosong = selalu tampil).
            'Bersama' => [
                ['label' => 'Data Induk & Tarif', 'route' => 'sim.master', 'icon' => 'circle-stack', 'abilities' => []],
                ['label' => 'Peran & Hak Akses', 'route' => 'sim.access', 'icon' => 'key', 'abilities' => []],
            ],
        ];
    }
}

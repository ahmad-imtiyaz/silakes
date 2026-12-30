<?php

namespace App\Support;

use App\Enums\FacilityType;
use App\Enums\SimAbility;
use App\Simulation\SimGate;

/**
 * Menu ruang simulasi. Menu hanya tampil bila peran aktif memiliki salah satu izinnya
 * (AGENT.md §2.5b: peran simulasi membatasi menu dan tindakan). Dosen pengampu melihat semuanya (§4.2).
 *
 * Menu juga menyesuaikan jenis fasilitas ruang (rancangan 14, keputusan user 29 Des 2026): menu yang
 * datanya hanya ada di paket rumah sakit (rawat inap, SDM, keuangan lanjutan, logistik) disembunyikan
 * di ruang Puskesmas.
 */
final class SimNavigation
{
    /** Menu yang hanya tampil di ruang rumah sakit. */
    private const HOSPITAL_ONLY = [FacilityType::Hospital];

    /** Menu yang hanya tampil di ruang Puskesmas. */
    private const PUSKESMAS_ONLY = [FacilityType::Puskesmas];

    /**
     * @return list<array{heading: string, items: list<array{label: string, route: string, icon: string, also: list<string>}>}>
     */
    public static function for(SimGate $gate, bool $supervisor = false, ?FacilityType $facility = null): array
    {
        $menu = [];
        $facility ??= FacilityType::Hospital;

        foreach (self::groups() as $heading => $items) {
            $items = array_filter($items, fn (array $item) => ! isset($item['facilities']) || in_array($facility, $item['facilities'], true));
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
     * 'also' = rute sub-halaman yang ikut menyalakan menu ini di sidebar; 'facilities' = jenis fasilitas
     * tempat menu tampil (tidak diisi = semua).
     *
     * @return array<string, list<array{label: string, route: string, icon: string, abilities: list<SimAbility>, also?: list<string>, facilities?: list<FacilityType>}>>
     */
    private static function groups(): array
    {
        return [
            // U-06: urutan menu = tabel fitur dokumen Bu Arum (rancangan 14); hanya di ruang Puskesmas.
            'Puskesmas (U-06)' => [
                ['label' => 'Profil Fasilitas & Wilayah', 'route' => 'sim.puskesmas.profile', 'icon' => 'map', 'abilities' => [SimAbility::ViewPuskesmas], 'facilities' => self::PUSKESMAS_ONLY],
                ['label' => 'Pendaftaran & Pelayanan Dasar', 'route' => 'sim.puskesmas.services', 'icon' => 'clipboard-document-list', 'abilities' => [SimAbility::ViewPuskesmas, SimAbility::RegisterVisit, SimAbility::ServeVisit], 'facilities' => self::PUSKESMAS_ONLY],
                ['label' => 'Profil Program & Indikator', 'route' => 'sim.puskesmas.programs', 'icon' => 'flag', 'abilities' => [SimAbility::ViewPuskesmas], 'also' => ['sim.puskesmas.program'], 'facilities' => self::PUSKESMAS_ONLY],
                ['label' => 'Perencanaan Kegiatan', 'route' => 'sim.puskesmas.plans', 'icon' => 'calendar-days', 'abilities' => [SimAbility::ViewPuskesmas], 'also' => ['sim.puskesmas.plan'], 'facilities' => self::PUSKESMAS_ONLY],
                ['label' => 'Pencatatan Kegiatan & Sasaran', 'route' => 'sim.puskesmas.activities', 'icon' => 'user-group', 'abilities' => [SimAbility::ViewPuskesmas], 'also' => ['sim.puskesmas.activity'], 'facilities' => self::PUSKESMAS_ONLY],
                ['label' => 'Pelaporan & Profil Puskesmas', 'route' => 'sim.puskesmas.reports', 'icon' => 'document-chart-bar', 'abilities' => [SimAbility::ViewPuskesmas], 'also' => ['sim.puskesmas.report'], 'facilities' => self::PUSKESMAS_ONLY],
                ['label' => 'Evaluasi & Tindak Lanjut', 'route' => 'sim.puskesmas.evaluations', 'icon' => 'arrow-trending-up', 'abilities' => [SimAbility::ViewPuskesmas], 'also' => ['sim.puskesmas.evaluation'], 'facilities' => self::PUSKESMAS_ONLY],
            ],
            'Pelayanan (U-01)' => [
                ['label' => 'Pendaftaran', 'route' => 'sim.registration', 'icon' => 'identification', 'abilities' => [SimAbility::RegisterPatient, SimAbility::RegisterVisit]],
                ['label' => 'Antrean & Poli', 'route' => 'sim.queue', 'icon' => 'queue-list', 'abilities' => [SimAbility::ServeVisit, SimAbility::RegisterVisit, SimAbility::ViewClinicalContent]],
                ['label' => 'Penunjang', 'route' => 'sim.ancillary', 'icon' => 'beaker', 'abilities' => [SimAbility::ProcessAncillary, SimAbility::OrderAncillary]],
                ['label' => 'Rawat Inap', 'route' => 'sim.inpatient', 'icon' => 'home-modern', 'abilities' => [SimAbility::ManageAdmission, SimAbility::ViewClinicalContent], 'facilities' => self::HOSPITAL_ONLY],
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
            // U-04: urutan menu = tabel lima menu kiriman Bu Arum (rancangan 21); hanya di ruang rumah sakit.
            'Mutu (U-04)' => [
                ['label' => 'Dashboard Mutu', 'route' => 'sim.quality.dashboard', 'icon' => 'presentation-chart-line', 'abilities' => [SimAbility::ViewQualityDashboard], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Indikator Mutu', 'route' => 'sim.quality.indicators', 'icon' => 'chart-bar-square', 'abilities' => [SimAbility::ViewQuality], 'also' => ['sim.quality.indicator'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Tindak Lanjut Perbaikan', 'route' => 'sim.quality.actions', 'icon' => 'clipboard-document-check', 'abilities' => [SimAbility::ViewQuality], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Insiden Keselamatan Pasien', 'route' => 'sim.quality.incidents', 'icon' => 'shield-exclamation', 'abilities' => [SimAbility::ReportIncidents, SimAbility::ViewIncidentRegister], 'also' => ['sim.quality.incident'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Audit Mutu Internal', 'route' => 'sim.quality.audits', 'icon' => 'clipboard-document-list', 'abilities' => [SimAbility::ViewQuality], 'also' => ['sim.quality.audit'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Register Risiko', 'route' => 'sim.quality.risks', 'icon' => 'fire', 'abilities' => [SimAbility::ViewQuality], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'FMEA', 'route' => 'sim.quality.fmeas', 'icon' => 'squares-2x2', 'abilities' => [SimAbility::ViewQuality], 'also' => ['sim.quality.fmea'], 'facilities' => self::HOSPITAL_ONLY],
            ],
            // U-05A: urutan menu = tabel fitur dokumen Bu Arum (rancangan 13).
            'SDM (U-05A)' => [
                ['label' => 'Data Pegawai & Organisasi', 'route' => 'sim.hr.employees', 'icon' => 'user-group', 'abilities' => [SimAbility::ViewHr], 'also' => ['sim.hr.employee'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Analisis Jabatan', 'route' => 'sim.hr.jobs', 'icon' => 'briefcase', 'abilities' => [SimAbility::ViewHrPlanning], 'also' => ['sim.hr.job', 'sim.hr.job.create'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Analisis Beban Kerja', 'route' => 'sim.hr.workloads', 'icon' => 'calculator', 'abilities' => [SimAbility::ViewHrPlanning], 'also' => ['sim.hr.workload', 'sim.hr.workload.create'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Jadwal & Shift', 'route' => 'sim.hr.schedule', 'icon' => 'calendar-days', 'abilities' => [SimAbility::ViewSchedule], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Kehadiran, Cuti & Lembur', 'route' => 'sim.hr.attendance', 'icon' => 'clock', 'abilities' => [SimAbility::ViewAttendance], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Dokumen & Kompetensi', 'route' => 'sim.hr.documents', 'icon' => 'document-check', 'abilities' => [SimAbility::ViewHr], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Dasbor Ketenagaan', 'route' => 'sim.hr.dashboard', 'icon' => 'presentation-chart-bar', 'abilities' => [SimAbility::ViewHrDashboard], 'facilities' => self::HOSPITAL_ONLY],
                // U-05A pengembangan (Tahap 3, rancangan 19): urut siklus pegawai.
                ['label' => 'Rekrutmen', 'route' => 'sim.hr.recruitment', 'icon' => 'user-plus', 'abilities' => [SimAbility::ViewHrPlanning], 'also' => ['sim.hr.staff-request', 'sim.hr.staff-request.create'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Orientasi', 'route' => 'sim.hr.orientations', 'icon' => 'map', 'abilities' => [SimAbility::ViewHrPlanning, SimAbility::ViewSchedule], 'also' => ['sim.hr.orientation'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Pelatihan', 'route' => 'sim.hr.trainings', 'icon' => 'academic-cap', 'abilities' => [SimAbility::ViewHrPlanning, SimAbility::ViewSchedule], 'also' => ['sim.hr.training', 'sim.hr.training.create'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Kredensial', 'route' => 'sim.hr.credentials', 'icon' => 'shield-check', 'abilities' => [SimAbility::ViewHrPlanning, SimAbility::ViewSchedule], 'also' => ['sim.hr.credential'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Penilaian Kinerja', 'route' => 'sim.hr.performances', 'icon' => 'chart-bar', 'abilities' => [SimAbility::ViewHrPlanning, SimAbility::ViewSchedule], 'also' => ['sim.hr.performance', 'sim.hr.performance.create'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Mutasi & Akhir Masa Kerja', 'route' => 'sim.hr.changes', 'icon' => 'arrows-right-left', 'abilities' => [SimAbility::ViewHrPlanning, SimAbility::ViewSchedule], 'also' => ['sim.hr.transfer', 'sim.hr.ending'], 'facilities' => self::HOSPITAL_ONLY],
            ],
            // U-05B: urutan menu = tabel fitur dokumen Bu Arum (Tahap 1 + lanjutan Tahap 2).
            'Keuangan (U-05B)' => [
                ['label' => 'Akun, Pusat Biaya & Tarif', 'route' => 'sim.finance.setup', 'icon' => 'book-open', 'abilities' => [SimAbility::ViewFinance], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Rencana Anggaran', 'route' => 'sim.finance.budgets', 'icon' => 'building-library', 'abilities' => [SimAbility::ViewFinance], 'also' => ['sim.finance.budget', 'sim.finance.budget.create'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Tagihan & Kasir', 'route' => 'sim.billing', 'icon' => 'banknotes', 'abilities' => [SimAbility::ManageBilling, SimAbility::RecordPayment, SimAbility::ApprovePaymentCorrection, SimAbility::ViewReconciliation]],
                ['label' => 'Rekap Kas', 'route' => 'sim.billing.cash', 'icon' => 'calculator', 'abilities' => [SimAbility::ManageBilling, SimAbility::RecordPayment, SimAbility::ApprovePaymentCorrection, SimAbility::ViewReports]],
                ['label' => 'Belanja & Utang Pemasok', 'route' => 'sim.finance.invoices', 'icon' => 'document-text', 'abilities' => [SimAbility::ViewFinance], 'also' => ['sim.finance.invoice'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Biaya Layanan & Unit', 'route' => 'sim.finance.costs', 'icon' => 'chart-pie', 'abilities' => [SimAbility::ViewFinance], 'also' => ['sim.finance.cost', 'sim.finance.cost.create'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Rekonsiliasi & Laporan', 'route' => 'sim.finance.reconciliation', 'icon' => 'scale', 'abilities' => [SimAbility::ViewReconciliation], 'facilities' => self::HOSPITAL_ONLY],
                // Tahap 3 (rancangan 20): urutan teks Bu Arum "jurnal berpasangan, buku besar, laporan keuangan, penggajian, klaim".
                ['label' => 'Jurnal', 'route' => 'sim.finance.journals', 'icon' => 'pencil-square', 'abilities' => [SimAbility::ViewLedger], 'also' => ['sim.finance.journal', 'sim.finance.journal.create', 'sim.finance.journal.edit'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Buku Besar', 'route' => 'sim.finance.ledger', 'icon' => 'book-open', 'abilities' => [SimAbility::ViewLedger], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Laporan Keuangan', 'route' => 'sim.finance.statements', 'icon' => 'document-chart-bar', 'abilities' => [SimAbility::ViewFinancialStatements], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Penggajian', 'route' => 'sim.finance.payrolls', 'icon' => 'wallet', 'abilities' => [SimAbility::ViewPayroll], 'also' => ['sim.finance.payroll'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Klaim Penjamin', 'route' => 'sim.finance.claims', 'icon' => 'shield-check', 'abilities' => [SimAbility::ViewClaims], 'also' => ['sim.finance.claim'], 'facilities' => self::HOSPITAL_ONLY],
            ],
            // U-05C: urutan menu = tabel fitur dokumen Bu Arum. Semua peran logistik (dan Bagian Keuangan)
            // melihat; tombol ubah mengikuti kewenangan per gudang. Pimpinan hanya Dasbor Persediaan.
            'Logistik (U-05C)' => [
                ['label' => 'Data Barang & Pemasok', 'route' => 'sim.logistics.items', 'icon' => 'archive-box', 'abilities' => [SimAbility::ViewStock], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Perencanaan & Pengadaan', 'route' => 'sim.logistics.procurement', 'icon' => 'clipboard-document-list', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.plan'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Penerimaan', 'route' => 'sim.logistics.receipts', 'icon' => 'inbox-arrow-down', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.receive'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Stok', 'route' => 'sim.logistics.stock', 'icon' => 'cube', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.card'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Permintaan & Distribusi', 'route' => 'sim.logistics.distribution', 'icon' => 'truck', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.transfer'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Stok Opname', 'route' => 'sim.logistics.opnames', 'icon' => 'clipboard-document-check', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.opname'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Retur & Penarikan', 'route' => 'sim.logistics.holds', 'icon' => 'arrow-uturn-left', 'abilities' => [SimAbility::ViewStock], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Dasbor Persediaan', 'route' => 'sim.logistics.dashboard', 'icon' => 'presentation-chart-bar', 'abilities' => [SimAbility::ViewInventoryDashboard], 'facilities' => self::HOSPITAL_ONLY],
                // Tahap 3 (rancangan 18): menyusul delapan menu Tahap 2, urut nama fitur "Pengembangan".
                ['label' => 'Pindai Kode Batang', 'route' => 'sim.logistics.scan', 'icon' => 'qr-code', 'abilities' => [SimAbility::ViewStock], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Evaluasi Pemasok', 'route' => 'sim.logistics.evaluations', 'icon' => 'star', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.evaluation'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Pemantauan Suhu', 'route' => 'sim.logistics.temperature', 'icon' => 'fire', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.excursion'], 'facilities' => self::HOSPITAL_ONLY],
                ['label' => 'Aset & Penyusutan', 'route' => 'sim.logistics.assets', 'icon' => 'building-office', 'abilities' => [SimAbility::ViewStock], 'also' => ['sim.logistics.asset'], 'facilities' => self::HOSPITAL_ONLY],
            ],
            // Data induk bersama: semua peran boleh membaca (abilities kosong = selalu tampil).
            'Bersama' => [
                ['label' => 'Data Induk & Tarif', 'route' => 'sim.master', 'icon' => 'circle-stack', 'abilities' => []],
                ['label' => 'Peran & Hak Akses', 'route' => 'sim.access', 'icon' => 'key', 'abilities' => []],
            ],
        ];
    }
}

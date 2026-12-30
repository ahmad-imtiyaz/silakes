<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Tindakan di dalam simulasi yang dibatasi per peran simulasi (lihat SimRole::can()).
 */
enum SimAbility: string
{
    use HasOptions;

    // U-01 Pelayanan
    case RegisterPatient = 'register_patient';
    case RegisterVisit = 'register_visit';
    case ServeVisit = 'serve_visit';
    case OrderAncillary = 'order_ancillary';
    case ProcessAncillary = 'process_ancillary';
    case ManageAdmission = 'manage_admission';

    // U-02 Rekam Medis
    case ViewClinicalContent = 'view_clinical_content';
    case EditRecordDraft = 'edit_record_draft';
    case VerifyRecord = 'verify_record';
    case AddAddendum = 'add_addendum';
    case CodeRecord = 'code_record';
    case ManageRecordFiles = 'manage_record_files';
    case ApproveRelease = 'approve_release';

    // U-05B Tagihan & Kasir
    case ManageBilling = 'manage_billing';
    case RecordPayment = 'record_payment';
    case ApprovePaymentCorrection = 'approve_payment_correction';
    case ManageTariffs = 'manage_tariffs';

    // U-05B Keuangan lanjutan (Tahap 2)
    case ViewFinance = 'view_finance';
    case ManageFinanceSetup = 'manage_finance_setup';
    case ProposeBudget = 'propose_budget';
    case ManageSupplierInvoices = 'manage_supplier_invoices';
    case ApproveFinance = 'approve_finance';
    case RequestBillAdjustment = 'request_bill_adjustment';
    case ManageCostSheets = 'manage_cost_sheets';
    case ViewReconciliation = 'view_reconciliation';
    case ManageReconciliation = 'manage_reconciliation';
    // U-05B pengembangan (Tahap 3, docs/erd/20-u05b-pengembangan.md)
    case ManageJournals = 'manage_journals';
    case ApproveJournals = 'approve_journals';
    case ViewLedger = 'view_ledger';
    case ViewPayroll = 'view_payroll';
    case ManagePayroll = 'manage_payroll';
    case ApprovePayroll = 'approve_payroll';
    case ViewClaims = 'view_claims';
    case ManageClaims = 'manage_claims';
    case ViewFinancialStatements = 'view_financial_statements';
    case CloseBooks = 'close_books';

    // U-03 Laporan
    case ViewReports = 'view_reports';
    case ManageReports = 'manage_reports';
    case ViewSourceData = 'view_source_data';
    case ImportData = 'import_data';
    case VerifyImport = 'verify_import';
    case ExchangeData = 'exchange_data';

    // U-05C Logistik
    case ViewStock = 'view_stock';
    case ManagePharmacyStock = 'manage_pharmacy_stock';
    case ManageGeneralStock = 'manage_general_stock';
    case RequestStock = 'request_stock';
    case ManageProcurement = 'manage_procurement';
    case ApproveLogistics = 'approve_logistics';
    case ViewInventoryDashboard = 'view_inventory_dashboard';
    case ManageSupplierEvaluations = 'manage_supplier_evaluations';
    case MonitorTemperature = 'monitor_temperature';
    case ManageAssets = 'manage_assets';
    case PostDepreciation = 'post_depreciation';

    // U-05A SDM (docs/erd/13-u05a-sdm.md)
    case ViewHr = 'view_hr';
    case ViewHrPlanning = 'view_hr_planning';
    case ManageEmployees = 'manage_employees';
    case ManageJobDescriptions = 'manage_job_descriptions';
    case ApproveJobDescriptions = 'approve_job_descriptions';
    case ManageWorkload = 'manage_workload';
    case ViewSchedule = 'view_schedule';
    case ManageSchedule = 'manage_schedule';
    case ViewAttendance = 'view_attendance';
    case ManageAttendance = 'manage_attendance';
    case RequestLeave = 'request_leave';
    case ApproveLeave = 'approve_leave';
    case ViewHrDashboard = 'view_hr_dashboard';

    // U-05A pengembangan (docs/erd/19-u05a-pengembangan.md)
    case ManageRecruitment = 'manage_recruitment';
    case InterviewApplicants = 'interview_applicants';
    case ManageOrientation = 'manage_orientation';
    case ManageTraining = 'manage_training';
    case ManageCredentials = 'manage_credentials';
    case RecommendCredentials = 'recommend_credentials';
    case AssessPerformance = 'assess_performance';
    case RespondPerformance = 'respond_performance';
    case FinalizePerformance = 'finalize_performance';
    case ManageEmploymentChanges = 'manage_employment_changes';
    case SubmitResignation = 'submit_resignation';
    case ConfirmHandover = 'confirm_handover';
    case ApproveHrDecisions = 'approve_hr_decisions';

    // U-06 Puskesmas (docs/erd/14-u06-puskesmas.md)
    case ViewPuskesmas = 'view_puskesmas';
    case ManagePuskesmasProfile = 'manage_puskesmas_profile';
    case RegisterTargets = 'register_targets';
    case ManagePrograms = 'manage_programs';
    case RecordProgramActivities = 'record_program_activities';
    case ManageActivityPlans = 'manage_activity_plans';
    case ApproveActivityPlans = 'approve_activity_plans';
    case ManageProgramEvaluations = 'manage_program_evaluations';

    // U-04 Mutu & Keselamatan Pasien (docs/erd/21-u04-mutu.md)
    case ViewQuality = 'view_quality';
    case ManageQualityIndicators = 'manage_quality_indicators';
    case RecordQualityMeasurements = 'record_quality_measurements';
    case ViewQualityDashboard = 'view_quality_dashboard';
    case ReportIncidents = 'report_incidents';
    case ViewIncidentRegister = 'view_incident_register';
    case ViewIncidentDetails = 'view_incident_details';
    case ReviewIncidents = 'review_incidents';
    case ManageAudits = 'manage_audits';
    case ManageRisks = 'manage_risks';
    case ManageFmea = 'manage_fmea';
    case ManageQualityActions = 'manage_quality_actions';
    case RecordActionEvidence = 'record_action_evidence';
    case VerifyQualityActions = 'verify_quality_actions';

    public function label(): string
    {
        return match ($this) {
            self::RegisterPatient => 'mendaftarkan pasien',
            self::RegisterVisit => 'mendaftarkan kunjungan',
            self::ServeVisit => 'melayani kunjungan dan antrean',
            self::OrderAncillary => 'meminta pemeriksaan penunjang',
            self::ProcessAncillary => 'memproses pemeriksaan penunjang',
            self::ManageAdmission => 'mengelola admisi dan tempat tidur',
            self::ViewClinicalContent => 'melihat isi klinis rekam medis',
            self::EditRecordDraft => 'mengisi draf rekam medis',
            self::VerifyRecord => 'memverifikasi dan memfinalisasi rekam medis',
            self::AddAddendum => 'menambahkan adendum rekam medis',
            self::CodeRecord => 'mengode diagnosis dan tindakan',
            self::ManageRecordFiles => 'mengelola berkas rekam medis',
            self::ApproveRelease => 'menyetujui pelepasan data rekam medis',
            self::ManageBilling => 'mengelola tagihan',
            self::RecordPayment => 'mencatat pembayaran',
            self::ApprovePaymentCorrection => 'menyetujui koreksi pembayaran',
            self::ManageTariffs => 'mengubah tarif layanan',
            self::ViewFinance => 'melihat ringkasan anggaran dan register tagihan pemasok',
            self::ManageFinanceSetup => 'mengubah akun, pusat biaya, dan pemasangannya ke layanan, barang, dan lokasi',
            self::ProposeBudget => 'menyusun dan mengajukan usulan anggaran',
            self::ManageSupplierInvoices => 'mencatat dan mencocokkan tagihan pemasok, mengajukan, dan membayarnya',
            self::ApproveFinance => 'menyetujui usulan anggaran, pembayaran tagihan pemasok, dan koreksi rincian tagihan',
            self::RequestBillAdjustment => 'mengajukan koreksi rincian tagihan layanan',
            self::ManageCostSheets => 'menyusun dan memfinalisasi lembar biaya layanan',
            self::ViewReconciliation => 'melihat rekonsiliasi dan laporan keuangan',
            self::ManageReconciliation => 'memfinalisasi berita rekonsiliasi',
            self::ManageJournals => 'mengusulkan dan memposting jurnal dari dokumen sumber, menyusun jurnal umum dan jurnal balik, serta mengatur pemetaan akun jurnal',
            self::ApproveJournals => 'menyetujui atau menolak jurnal umum dan jurnal balik',
            self::ViewLedger => 'melihat jurnal, buku besar, dan neraca saldo',
            self::ViewPayroll => 'melihat daftar gaji dan slip gaji',
            self::ManagePayroll => 'menyusun dan mengajukan daftar gaji, membayar gaji, dan menyetor potongan',
            self::ApprovePayroll => 'menyetujui atau mengembalikan daftar gaji',
            self::ViewClaims => 'melihat berkas klaim penjamin dan hasil verifikasinya',
            self::ManageClaims => 'menyusun dan mengajukan berkas klaim penjamin serta mencatat pembayarannya',
            self::ViewFinancialStatements => 'melihat laporan keuangan (laba rugi, neraca, arus kas)',
            self::CloseBooks => 'menetapkan laporan keuangan bulanan dan menutup buku',
            self::ViewReports => 'melihat laporan',
            self::ManageReports => 'menyusun dan memfinalisasi laporan',
            self::ViewSourceData => 'menelusuri angka laporan ke data sumber',
            self::ImportData => 'mengimpor dan mengoreksi data',
            self::VerifyImport => 'memverifikasi dan memfinalisasi impor data',
            self::ExchangeData => 'mengirim data kunjungan ke penerima tiruan (demo pertukaran data)',
            self::ViewStock => 'melihat stok dan kartu stok',
            self::ManagePharmacyStock => 'mengelola barang dan stok Gudang Farmasi (terima, kirim, data barang farmasi & BMHP)',
            self::ManageGeneralStock => 'mengelola barang dan stok Gudang Umum (terima, kirim, data barang umum)',
            self::RequestStock => 'meminta barang ke gudang, menerima kiriman, dan mencatat pemakaian di unit',
            self::ManageProcurement => 'mengelola pemasok, rencana kebutuhan, usulan pemesanan ulang, dan pesanan',
            self::ApproveLogistics => 'menyetujui permintaan barang, rencana kebutuhan, usulan pemesanan ulang, evaluasi pemasok, koreksi opname, dan pemusnahan',
            self::ViewInventoryDashboard => 'melihat dasbor persediaan dan laporan persediaan bulanan',
            self::ManageSupplierEvaluations => 'menyusun evaluasi pemasok (catatan dan rekomendasi)',
            self::MonitorTemperature => 'memantau suhu penyimpanan dan menangani penyimpangan suhu',
            self::ManageAssets => 'mengelola aset (data, penempatan, pengajuan penghapusan)',
            self::PostDepreciation => 'menetapkan penyusutan aset bulanan',
            self::ViewHr => 'melihat data pegawai, organisasi, dan dokumen pegawai',
            self::ViewHrPlanning => 'melihat uraian jabatan dan lembar analisis beban kerja',
            self::ManageEmployees => 'mengubah data pegawai serta mencatat dan memverifikasi dokumen pegawai',
            self::ManageJobDescriptions => 'menyusun dan mengajukan uraian jabatan',
            self::ApproveJobDescriptions => 'menyetujui atau menolak uraian jabatan',
            self::ManageWorkload => 'menyusun dan memfinalisasi analisis beban kerja',
            self::ViewSchedule => 'melihat jadwal dinas, kebutuhan shift, dan daftar kekosongan',
            self::ManageSchedule => 'menyusun jadwal dinas dan menunjuk pengganti',
            self::ViewAttendance => 'melihat kehadiran, pengajuan cuti dan lembur, serta rekapnya',
            self::ManageAttendance => 'mengoreksi kehadiran dan meneruskan rekap lembur ke keuangan',
            self::RequestLeave => 'mengajukan cuti dan lembur atas nama pegawai fiktif',
            self::ApproveLeave => 'menyetujui atau menolak cuti dan lembur',
            self::ViewHrDashboard => 'melihat dasbor ketenagaan dan laporan SDM per periode',
            self::ManageRecruitment => 'menyusun permintaan tenaga, menyeleksi administrasi pelamar, dan mengajukan hasil seleksi',
            self::InterviewApplicants => 'mengisi nilai wawancara pelamar',
            self::ManageOrientation => 'mengelola orientasi pegawai baru (kegiatan umum oleh Bagian SDM; pendamping, kegiatan unit, dan evaluasi oleh Kepala Unit)',
            self::ManageTraining => 'menyusun kegiatan pelatihan dan mencatat hasilnya',
            self::ManageCredentials => 'menyiapkan dan mengajukan berkas kredensial (pemeriksaan dokumen & orientasi)',
            self::RecommendCredentials => 'memberi rekomendasi kewenangan kredensial atau mengembalikan berkas',
            self::AssessPerformance => 'menyusun penilaian kinerja (sasaran, target, realisasi, rencana pengembangan)',
            self::RespondPerformance => 'menanggapi penilaian kinerja (setuju atau keberatan)',
            self::FinalizePerformance => 'menetapkan atau mengembalikan penilaian kinerja',
            self::ManageEmploymentChanges => 'menyusun mutasi dan akhir masa kerja, mengerjakan daftar periksa keluar',
            self::SubmitResignation => 'mengajukan pengunduran diri',
            self::ConfirmHandover => 'mengonfirmasi serah terima tugas pegawai yang keluar',
            self::ApproveHrDecisions => 'menyetujui permintaan tenaga, hasil seleksi, dan kegiatan pelatihan; menetapkan SPK, mutasi, dan akhir masa kerja',
            self::ViewPuskesmas => 'melihat profil wilayah, register sasaran, program, rencana, kegiatan, dan laporan Puskesmas',
            self::ManagePuskesmasProfile => 'mengubah profil Puskesmas, wilayah, jejaring, dan tabel sasaran serta merapikan register sasaran',
            self::RegisterTargets => 'menambah dan mengubah data sasaran program (pendataan)',
            self::ManagePrograms => 'menyusun profil program dan kamus indikator',
            self::RecordProgramActivities => 'mencatat kegiatan program dan pesertanya, termasuk mencatat kunjungan poli ke program',
            self::ManageActivityPlans => 'menyusun dan mengajukan Rencana Usulan Kegiatan (RUK) dan Rencana Pelaksanaan Kegiatan (RPK)',
            self::ApproveActivityPlans => 'menyetujui atau mengembalikan RUK dan RPK',
            self::ManageProgramEvaluations => 'menyusun lembar evaluasi program dan rencana tindak lanjut (RTL), serta memperbarui status RTL',
            self::ViewQuality => 'melihat kamus dan pengukuran indikator mutu',
            self::ManageQualityIndicators => 'mengelola master indikator mutu (target, status aktif, penanggung jawab, impor/ekspor), memvalidasi pengukuran, dan menulis analisis tren',
            self::RecordQualityMeasurements => 'mengisi pengukuran indikator mutu (pembilang dan penyebut, manual atau dari data aplikasi)',
            self::ViewQualityDashboard => 'melihat Dashboard Mutu',
            self::ReportIncidents => 'melaporkan insiden keselamatan pasien',
            self::ViewIncidentRegister => 'melihat register insiden',
            self::ViewIncidentDetails => 'membuka detail laporan insiden milik pelapor lain',
            self::ReviewIncidents => 'menelaah insiden (grading, investigasi sederhana, RCA)',
            self::ManageAudits => 'menyusun dan melaksanakan audit mutu internal',
            self::ManageRisks => 'menyusun dan menilai register risiko',
            self::ManageFmea => 'menyusun dan menilai lembar FMEA',
            self::ManageQualityActions => 'membuat tindak lanjut perbaikan',
            self::RecordActionEvidence => 'mencatat bukti pelaksanaan tindak lanjut',
            self::VerifyQualityActions => 'menilai efektivitas dan menutup tindak lanjut',
        };
    }

    /**
     * Modul tempat tindakan ini berada (untuk matriks hak akses).
     */
    public function module(): string
    {
        return match ($this) {
            self::RegisterPatient, self::RegisterVisit, self::ServeVisit, self::OrderAncillary, self::ProcessAncillary, self::ManageAdmission => 'Pelayanan (U-01)',
            self::ViewClinicalContent, self::EditRecordDraft, self::VerifyRecord, self::AddAddendum, self::CodeRecord, self::ManageRecordFiles, self::ApproveRelease => 'Rekam Medis (U-02)',
            self::ViewReports, self::ManageReports, self::ViewSourceData, self::ImportData, self::VerifyImport, self::ExchangeData => 'Sistem Informasi (U-03)',
            self::ManageBilling, self::RecordPayment, self::ApprovePaymentCorrection, self::ManageTariffs,
            self::ViewFinance, self::ManageFinanceSetup, self::ProposeBudget, self::ManageSupplierInvoices, self::ApproveFinance,
            self::RequestBillAdjustment, self::ManageCostSheets, self::ViewReconciliation, self::ManageReconciliation,
            self::ManageJournals, self::ApproveJournals, self::ViewLedger,
            self::ViewPayroll, self::ManagePayroll, self::ApprovePayroll, self::ViewClaims, self::ManageClaims, self::ViewFinancialStatements, self::CloseBooks => 'Keuangan (U-05B)',
            self::ViewStock, self::ManagePharmacyStock, self::ManageGeneralStock, self::RequestStock, self::ManageProcurement, self::ApproveLogistics, self::ViewInventoryDashboard, self::ManageSupplierEvaluations, self::MonitorTemperature, self::ManageAssets, self::PostDepreciation => 'Logistik (U-05C)',
            self::ViewHr, self::ViewHrPlanning, self::ManageEmployees, self::ManageJobDescriptions, self::ApproveJobDescriptions, self::ManageWorkload,
            self::ViewSchedule, self::ManageSchedule, self::ViewAttendance, self::ManageAttendance, self::RequestLeave, self::ApproveLeave, self::ViewHrDashboard,
            self::ManageRecruitment, self::InterviewApplicants, self::ManageOrientation, self::ManageTraining, self::ApproveHrDecisions,
            self::ManageCredentials, self::RecommendCredentials, self::AssessPerformance, self::RespondPerformance, self::FinalizePerformance,
            self::ManageEmploymentChanges, self::SubmitResignation, self::ConfirmHandover => 'SDM (U-05A)',
            self::ViewPuskesmas, self::ManagePuskesmasProfile, self::RegisterTargets, self::ManagePrograms, self::RecordProgramActivities, self::ManageActivityPlans, self::ApproveActivityPlans, self::ManageProgramEvaluations => 'Puskesmas (U-06)',
            self::ViewQuality, self::ManageQualityIndicators, self::RecordQualityMeasurements, self::ViewQualityDashboard,
            self::ReportIncidents, self::ViewIncidentRegister, self::ViewIncidentDetails, self::ReviewIncidents, self::ManageAudits, self::ManageRisks, self::ManageFmea,
            self::ManageQualityActions, self::RecordActionEvidence, self::VerifyQualityActions => 'Mutu (U-04)',
        };
    }
}

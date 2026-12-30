<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Peran yang DIPERANKAN mahasiswa di dalam simulasi (AGENT.md §4.2).
 * Berbeda dengan peran aplikasi (AppRole). Peran Tahap 2 ditambahkan saat modulnya dibangun
 * (logistik: langkah 15; SDM: langkah 17; Puskesmas: langkah 18).
 */
enum SimRole: string
{
    use HasOptions;

    // U-01 Administrasi Pelayanan
    case FrontDesk = 'front_desk';
    case Admission = 'admission';
    case Ancillary = 'ancillary';
    case Cashier = 'cashier';

    // U-05B Keuangan
    case FinanceOfficer = 'finance_officer';

    // U-02 Rekam Medis
    case MedicalRecords = 'medical_records';
    case Coder = 'coder';
    case CareProvider = 'care_provider';

    // U-03 Sistem Informasi
    case DataOperator = 'data_operator';
    case Analyst = 'analyst';
    case Executive = 'executive';

    // U-05C Logistik (docs/erd/11-u05c-logistik.md; dua peran gudang, keputusan user 28 Des 2026)
    case PharmacyWarehouse = 'pharmacy_warehouse';
    case GeneralWarehouse = 'general_warehouse';
    case RequestingUnit = 'requesting_unit';
    case Procurement = 'procurement';
    case Approver = 'approver';

    // U-05A SDM (docs/erd/13-u05a-sdm.md).
    case HrOfficer = 'hr_officer';
    case UnitHead = 'unit_head';
    case Employee = 'employee';

    // U-06 Puskesmas (docs/erd/14-u06-puskesmas.md).
    case PuskesmasOfficer = 'puskesmas_officer';
    case ProgramPic = 'program_pic';
    case DataManager = 'data_manager';
    case PuskesmasHead = 'puskesmas_head';

    // U-04 Mutu & Keselamatan Pasien (Langkah 27)
    case IncidentReporter = 'incident_reporter';
    case QualityTeam = 'quality_team';
    case Auditor = 'auditor';

    public function label(): string
    {
        return match ($this) {
            self::FrontDesk => 'Petugas Loket',
            self::Admission => 'Petugas Admisi/Bangsal',
            self::Ancillary => 'Petugas Penunjang',
            self::Cashier => 'Kasir',
            self::FinanceOfficer => 'Bagian Keuangan',
            self::MedicalRecords => 'Petugas Rekam Medis',
            self::Coder => 'Petugas Pengodean',
            self::CareProvider => 'Petugas Pelayanan',
            self::DataOperator => 'Operator Data',
            self::Analyst => 'Analis',
            self::Executive => 'Pimpinan',
            self::PharmacyWarehouse => 'Petugas Gudang Farmasi',
            self::GeneralWarehouse => 'Petugas Gudang Umum',
            self::RequestingUnit => 'Unit Pemakai',
            self::Procurement => 'Petugas Pengadaan',
            self::Approver => 'Pemberi Persetujuan',
            self::HrOfficer => 'Bagian SDM',
            self::UnitHead => 'Kepala Unit',
            self::Employee => 'Pegawai',
            self::PuskesmasOfficer => 'Petugas Puskesmas',
            self::ProgramPic => 'Penanggung Jawab Program',
            self::DataManager => 'Pengelola Data',
            self::PuskesmasHead => 'Kepala Puskesmas',
            self::IncidentReporter => 'Pelapor',
            self::QualityTeam => 'Tim Mutu',
            self::Auditor => 'Auditor',
        };
    }

    /**
     * Kode unit praktik tempat peran ini terutama bekerja.
     */
    public function unitCode(): string
    {
        return match ($this) {
            self::FrontDesk, self::Admission, self::Ancillary => 'U-01',
            self::Cashier, self::FinanceOfficer => 'U-05',
            self::PharmacyWarehouse, self::GeneralWarehouse, self::RequestingUnit, self::Procurement, self::Approver => 'U-05',
            self::HrOfficer, self::UnitHead, self::Employee => 'U-05',
            self::MedicalRecords, self::Coder, self::CareProvider => 'U-02',
            self::DataOperator, self::Analyst, self::Executive => 'U-03',
            self::PuskesmasOfficer, self::ProgramPic, self::DataManager, self::PuskesmasHead => 'U-06',
            self::IncidentReporter, self::QualityTeam, self::Auditor => 'U-04',
        };
    }

    /**
     * Daftar tindakan yang boleh dilakukan peran ini (AGENT.md §4.2, docs/erd/05).
     *
     * @return list<SimAbility>
     */
    public function abilities(): array
    {
        $abilities = $this->baseAbilities();

        // U-04: semua peran ruang rumah sakit boleh melaporkan insiden (keputusan user 30 Des 2026);
        // Pimpinan dan peran Puskesmas tidak.
        if ($this->unitCode() !== 'U-06' && $this !== self::Executive && ! in_array(SimAbility::ReportIncidents, $abilities, true)) {
            $abilities[] = SimAbility::ReportIncidents;
        }

        return $abilities;
    }

    /**
     * @return list<SimAbility>
     */
    private function baseAbilities(): array
    {
        return match ($this) {
            self::FrontDesk => [SimAbility::RegisterPatient, SimAbility::RegisterVisit, SimAbility::ServeVisit],
            self::Admission => [SimAbility::RegisterPatient, SimAbility::RegisterVisit, SimAbility::ManageAdmission],
            self::Ancillary => [SimAbility::ProcessAncillary],
            // Kasir mengajukan koreksi rincian tagihan; persetujuannya oleh Pemberi Persetujuan (U-05B lanjutan).
            self::Cashier => [SimAbility::ManageBilling, SimAbility::RecordPayment, SimAbility::RequestBillAdjustment, SimAbility::ViewReconciliation],
            // Bagian Keuangan juga melihat stok & nilainya (bahan pencocokan belanja U-05B).
            self::FinanceOfficer => [SimAbility::ManageTariffs, SimAbility::ViewStock, SimAbility::ViewInventoryDashboard, SimAbility::ViewFinance, SimAbility::ManageFinanceSetup, SimAbility::ProposeBudget, SimAbility::ManageSupplierInvoices, SimAbility::ManageCostSheets, SimAbility::ViewReconciliation, SimAbility::ManageReconciliation, SimAbility::PostDepreciation,
                SimAbility::ManageJournals, SimAbility::ViewLedger, SimAbility::ViewPayroll, SimAbility::ManagePayroll, SimAbility::ViewClaims, SimAbility::ManageClaims, SimAbility::ViewFinancialStatements],
            self::MedicalRecords => [SimAbility::ViewClinicalContent, SimAbility::VerifyRecord, SimAbility::AddAddendum, SimAbility::ManageRecordFiles, SimAbility::ApproveRelease],
            self::Coder => [SimAbility::ViewClinicalContent, SimAbility::CodeRecord],
            self::CareProvider => [SimAbility::ServeVisit, SimAbility::OrderAncillary, SimAbility::ViewClinicalContent, SimAbility::EditRecordDraft, SimAbility::AddAddendum],
            // Pemisahan tugas impor U-03: operator memasukkan & mengoreksi, analis memverifikasi.
            self::DataOperator => [SimAbility::ViewReports, SimAbility::ManageReports, SimAbility::ViewSourceData, SimAbility::ImportData, SimAbility::ExchangeData],
            self::Analyst => [SimAbility::ViewReports, SimAbility::ManageReports, SimAbility::ViewSourceData, SimAbility::VerifyImport],
            // Pimpinan juga mengesahkan uraian jabatan U-05A (keputusan user 28 Des 2026) dan melihat dasbor ketenagaan.
            self::Executive => [SimAbility::ViewReports, SimAbility::ApprovePaymentCorrection, SimAbility::ViewInventoryDashboard, SimAbility::ViewHrPlanning, SimAbility::ApproveJobDescriptions, SimAbility::ViewHrDashboard, SimAbility::ApproveHrDecisions,
                // U-05B pengembangan: Pimpinan membaca laporan keuangan dan bisa mengalihkan klaim tidak layak ke pasien.
                SimAbility::ViewClaims, SimAbility::ViewFinancialStatements,
                // U-04: Pimpinan membaca kamus, pengukuran, Dashboard Mutu, register & detail insiden, risiko, FMEA.
                SimAbility::ViewQuality, SimAbility::ViewQualityDashboard, SimAbility::ViewIncidentRegister, SimAbility::ViewIncidentDetails],
            // U-05C: yang mencatat tidak menyetujui transaksinya sendiri (keputusan user 28 Des 2026).
            self::PharmacyWarehouse => [SimAbility::ViewStock, SimAbility::ManagePharmacyStock, SimAbility::MonitorTemperature, SimAbility::ViewInventoryDashboard],
            self::GeneralWarehouse => [SimAbility::ViewStock, SimAbility::ManageGeneralStock, SimAbility::ManageAssets, SimAbility::ViewInventoryDashboard],
            self::RequestingUnit => [SimAbility::ViewStock, SimAbility::RequestStock, SimAbility::ViewInventoryDashboard, SimAbility::ViewFinance, SimAbility::ProposeBudget],
            self::Procurement => [SimAbility::ViewStock, SimAbility::ManageProcurement, SimAbility::ManageSupplierEvaluations, SimAbility::ViewInventoryDashboard, SimAbility::ViewFinance],
            self::Approver => [SimAbility::ViewStock, SimAbility::ApproveLogistics, SimAbility::ViewInventoryDashboard, SimAbility::ViewFinance, SimAbility::ApproveFinance, SimAbility::ApprovePaymentCorrection,
                SimAbility::ApproveJournals, SimAbility::ViewLedger, SimAbility::ViewPayroll, SimAbility::ApprovePayroll, SimAbility::ViewClaims, SimAbility::ViewFinancialStatements, SimAbility::CloseBooks],
            // U-05A: Bagian SDM menyusun & mengoreksi, Pimpinan mengesahkan uraian jabatan, Pegawai mengajukan
            // cuti/lembur, Kepala Unit menyusun jadwal dan memutuskan cuti/lembur (keputusan user 28 Des 2026).
            // Pengembangan (rancangan 19): Bagian SDM menyusun, Pimpinan menetapkan; Kepala Unit mewawancarai
            // pelamar dan membimbing orientasi unit (tanpa peran baru).
            self::HrOfficer => [SimAbility::ViewHr, SimAbility::ViewHrPlanning, SimAbility::ManageEmployees, SimAbility::ManageJobDescriptions, SimAbility::ManageWorkload,
                SimAbility::ViewSchedule, SimAbility::ManageSchedule, SimAbility::ViewAttendance, SimAbility::ManageAttendance, SimAbility::ViewHrDashboard,
                SimAbility::ManageRecruitment, SimAbility::ManageOrientation, SimAbility::ManageTraining, SimAbility::ManageCredentials,
                SimAbility::FinalizePerformance, SimAbility::ManageEmploymentChanges],
            self::UnitHead => [SimAbility::ViewHr, SimAbility::ViewHrPlanning, SimAbility::ViewSchedule, SimAbility::ManageSchedule, SimAbility::ViewAttendance, SimAbility::ApproveLeave, SimAbility::ViewHrDashboard,
                SimAbility::InterviewApplicants, SimAbility::ManageOrientation, SimAbility::RecommendCredentials, SimAbility::AssessPerformance,
                SimAbility::ConfirmHandover,
                // U-04: Kepala Unit = penanggung jawab unit, mengisi pengukuran indikator unitnya (keputusan user 30 Des 2026).
                SimAbility::ViewQuality, SimAbility::RecordQualityMeasurements, SimAbility::ViewQualityDashboard,
                // … melihat register insiden, menyusun register risiko, dan mencatat bukti tindak lanjut di unitnya.
                SimAbility::ViewIncidentRegister, SimAbility::ManageRisks, SimAbility::RecordActionEvidence],
            self::Employee => [SimAbility::ViewSchedule, SimAbility::ViewAttendance, SimAbility::RequestLeave, SimAbility::RespondPerformance, SimAbility::SubmitResignation],
            // U-06: Petugas Puskesmas mendaftarkan & melayani kunjungan (halaman U-01) dan mendata sasaran;
            // PJ Program menyusun program & indikator; Pengelola Data merawat profil wilayah, register sasaran,
            // dan membuka menu U-03; Kepala Puskesmas melihat semuanya (rancangan 14).
            self::PuskesmasOfficer => [SimAbility::RegisterPatient, SimAbility::RegisterVisit, SimAbility::ServeVisit, SimAbility::ViewPuskesmas, SimAbility::RegisterTargets, SimAbility::RecordProgramActivities],
            self::ProgramPic => [SimAbility::ViewPuskesmas, SimAbility::ViewReports, SimAbility::ManagePrograms, SimAbility::RecordProgramActivities, SimAbility::ManageActivityPlans, SimAbility::ManageProgramEvaluations],
            self::DataManager => [SimAbility::ViewPuskesmas, SimAbility::ManagePuskesmasProfile, SimAbility::RegisterTargets, SimAbility::ViewReports, SimAbility::ManageReports, SimAbility::ViewSourceData],
            self::PuskesmasHead => [SimAbility::ViewPuskesmas, SimAbility::ViewReports, SimAbility::ApproveActivityPlans],

            // U-04 (rancangan 21): Pelapor melaporkan & melihat register; Tim Mutu menelaah insiden, menyusun
            // risiko & FMEA, membuat dan memverifikasi tindak lanjut; Auditor menyusun audit dan memverifikasi
            // tindak lanjut temuannya sendiri.
            self::IncidentReporter => [SimAbility::ReportIncidents, SimAbility::ViewIncidentRegister],
            self::QualityTeam => [SimAbility::ViewQuality, SimAbility::ManageQualityIndicators, SimAbility::RecordQualityMeasurements, SimAbility::ViewQualityDashboard,
                SimAbility::ReportIncidents, SimAbility::ViewIncidentRegister, SimAbility::ViewIncidentDetails, SimAbility::ReviewIncidents,
                SimAbility::ManageRisks, SimAbility::ManageFmea, SimAbility::ManageQualityActions, SimAbility::RecordActionEvidence, SimAbility::VerifyQualityActions],
            self::Auditor => [SimAbility::ViewQuality, SimAbility::ViewQualityDashboard, SimAbility::ViewIncidentRegister, SimAbility::ManageAudits],
        };
    }

    public function can(SimAbility $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }

    /**
     * Apakah peran ini boleh melihat isi klinis RME (uji penerimaan U-02).
     */
    public function canViewClinicalContent(): bool
    {
        return $this->can(SimAbility::ViewClinicalContent);
    }
}

<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Peran yang DIPERANKAN mahasiswa di dalam simulasi (AGENT.md §4.2).
 * Berbeda dengan peran aplikasi (AppRole). Peran Tahap 2 (SDM, logistik, Puskesmas)
 * ditambahkan saat modulnya dibangun.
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
            self::MedicalRecords, self::Coder, self::CareProvider => 'U-02',
            self::DataOperator, self::Analyst, self::Executive => 'U-03',
        };
    }

    /**
     * Daftar tindakan yang boleh dilakukan peran ini (AGENT.md §4.2, docs/erd/05).
     *
     * @return list<SimAbility>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::FrontDesk => [SimAbility::RegisterPatient, SimAbility::RegisterVisit, SimAbility::ServeVisit],
            self::Admission => [SimAbility::RegisterPatient, SimAbility::RegisterVisit, SimAbility::ManageAdmission],
            self::Ancillary => [SimAbility::ProcessAncillary],
            self::Cashier => [SimAbility::ManageBilling, SimAbility::RecordPayment],
            self::FinanceOfficer => [SimAbility::ManageTariffs],
            self::MedicalRecords => [SimAbility::ViewClinicalContent, SimAbility::VerifyRecord, SimAbility::AddAddendum, SimAbility::ManageRecordFiles, SimAbility::ApproveRelease],
            self::Coder => [SimAbility::ViewClinicalContent, SimAbility::CodeRecord],
            self::CareProvider => [SimAbility::ServeVisit, SimAbility::OrderAncillary, SimAbility::ViewClinicalContent, SimAbility::EditRecordDraft, SimAbility::AddAddendum],
            // Pemisahan tugas impor U-03: operator memasukkan & mengoreksi, analis memverifikasi.
            self::DataOperator => [SimAbility::ViewReports, SimAbility::ManageReports, SimAbility::ViewSourceData, SimAbility::ImportData, SimAbility::ExchangeData],
            self::Analyst => [SimAbility::ViewReports, SimAbility::ManageReports, SimAbility::ViewSourceData, SimAbility::VerifyImport],
            self::Executive => [SimAbility::ViewReports, SimAbility::ApprovePaymentCorrection],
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

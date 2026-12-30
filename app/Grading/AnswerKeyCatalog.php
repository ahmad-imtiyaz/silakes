<?php

namespace App\Grading;

use App\Enums\SimAbility;
use App\Enums\SimRole;

/**
 * Daftar pemeriksaan kunci jawaban: kode tetap → unit rinci + tindakan pelakunya (rancangan 17 bagian A).
 *
 * Peran pelaku tidak ditulis ulang di sini, melainkan diturunkan dari izin peran simulasi
 * (`SimRole::abilities()`), sehingga peta peran tetap satu sumber. Kode boleh berakhiran
 * `:keterangan` (mis. `u02.code:SIM-000001`); yang dicari di daftar adalah bagian sebelum titik dua.
 */
final class AnswerKeyCatalog
{
    /** @var array<string, array{0: string, 1: list<SimAbility>}> kode dasar => [unit rinci, tindakan pelaku] */
    private const CHECKS = [
        // U-01
        'u01.existing_patient' => ['U-01', [SimAbility::RegisterVisit]],
        'trap.duplicate_patient' => ['U-01', [SimAbility::RegisterPatient]],
        'trap.inactive_jkn' => ['U-01', [SimAbility::RegisterVisit]],
        'u01.new_patients' => ['U-01', [SimAbility::RegisterPatient]],
        'u01.bed_occupancy' => ['U-01', [SimAbility::ManageAdmission]],
        // U-02
        'u02.incomplete_record' => ['U-02', [SimAbility::VerifyRecord]],
        'u02.addendum' => ['U-02', [SimAbility::AddAddendum]],
        'u02.code' => ['U-02', [SimAbility::CodeRecord]],
        // U-03 (impor berkas latihan: operator mengimpor & mengoreksi, analis memfinalkan)
        'u03.import' => ['U-03', [SimAbility::ImportData]],
        'u03.import_check' => ['U-03', [SimAbility::ImportData]],
        'u03.import_fix' => ['U-03', [SimAbility::ImportData]],
        'u03.import_final' => ['U-03', [SimAbility::VerifyImport]],
        'u03.import_report' => ['U-03', [SimAbility::ManageReports]],
        // U-05A
        'u05a.workload' => ['U-05A', [SimAbility::ManageWorkload]],
        'u05a.job_description' => ['U-05A', [SimAbility::ManageJobDescriptions, SimAbility::ApproveJobDescriptions]],
        'u05a.leave_case' => ['U-05A', [SimAbility::RequestLeave, SimAbility::ApproveLeave, SimAbility::ManageSchedule]],
        'u05a.vacancy' => ['U-05A', [SimAbility::ManageSchedule]],
        'trap.expired_license' => ['U-05A', [SimAbility::ManageEmployees]],
        'trap.leave_conflict' => ['U-05A', [SimAbility::ManageSchedule]],
        'u05a.attendance' => ['U-05A', [SimAbility::ManageAttendance]],
        'u05a.overtime_recap' => ['U-05A', [SimAbility::ManageAttendance]],
        'u05a.recruitment' => ['U-05A', [SimAbility::ManageRecruitment, SimAbility::InterviewApplicants, SimAbility::ApproveHrDecisions]],
        'trap.ineligible_applicant' => ['U-05A', [SimAbility::ManageRecruitment]],
        'u05a.orientation' => ['U-05A', [SimAbility::ManageOrientation]],
        'u05a.training' => ['U-05A', [SimAbility::ManageTraining]],
        'u05a.credential' => ['U-05A', [SimAbility::ManageCredentials, SimAbility::RecommendCredentials]],
        'u05a.recredential' => ['U-05A', [SimAbility::ManageCredentials, SimAbility::RecommendCredentials]],
        'u05a.performance' => ['U-05A', [SimAbility::AssessPerformance, SimAbility::RespondPerformance, SimAbility::FinalizePerformance]],
        'u05a.transfer' => ['U-05A', [SimAbility::ManageEmploymentChanges]],
        'u05a.ending' => ['U-05A', [SimAbility::SubmitResignation, SimAbility::ManageEmploymentChanges, SimAbility::ConfirmHandover]],
        // U-05B
        'u05b.history_bill' => ['U-05B', [SimAbility::ManageBilling]],
        'trap.invoice_price_mismatch' => ['U-05B', [SimAbility::ManageSupplierInvoices]],
        'u05b.supplier_invoice_paid' => ['U-05B', [SimAbility::ManageSupplierInvoices]],
        'u05b.cost_sheet' => ['U-05B', [SimAbility::ManageCostSheets]],
        'trap.duplicate_payment' => ['U-05B', [SimAbility::RecordPayment, SimAbility::ManageReconciliation]],
        'trap.claim_record_not_final' => ['U-05B', [SimAbility::ManageClaims]],
        'trap.claim_inactive_member' => ['U-05B', [SimAbility::ManageClaims, SimAbility::ApprovePaymentCorrection]],
        'u05b.journal_sources' => ['U-05B', [SimAbility::ManageJournals]],
        'u05b.general_journal' => ['U-05B', [SimAbility::ManageJournals, SimAbility::ApproveJournals]],
        'u05b.payroll' => ['U-05B', [SimAbility::ManagePayroll, SimAbility::ApprovePayroll]],
        'u05b.claim_jkn' => ['U-05B', [SimAbility::ManageClaims]],
        'u05b.claim_insurance' => ['U-05B', [SimAbility::ManageClaims]],
        'u05b.financial_statements' => ['U-05B', [SimAbility::ManageJournals, SimAbility::CloseBooks]],
        // U-04 (Langkah 27, rancangan 21)
        'u04.incident_report' => ['U-04', [SimAbility::ReportIncidents, SimAbility::ReviewIncidents]],
        'u04.rca' => ['U-04', [SimAbility::ReviewIncidents]],
        'u04.fmea' => ['U-04', [SimAbility::ManageFmea]],
        'u04.fmea_actions' => ['U-04', [SimAbility::ManageFmea, SimAbility::ManageQualityActions]],
        'u04.measurement_validation' => ['U-04', [SimAbility::RecordQualityMeasurements, SimAbility::ManageQualityIndicators]],
        'trap.upper_bound_target' => ['U-04', [SimAbility::ManageQualityIndicators, SimAbility::ManageQualityActions]],
        'trap.zero_denominator' => ['U-04', [SimAbility::RecordQualityMeasurements, SimAbility::ManageQualityIndicators]],
        'u04.overdue_action' => ['U-04', [SimAbility::RecordActionEvidence, SimAbility::ManageAudits]],
        // U-05C
        'u05c.receipt' => ['U-05C', [SimAbility::ManagePharmacyStock, SimAbility::ManageGeneralStock]],
        'u05c.transfer' => ['U-05C', [SimAbility::RequestStock, SimAbility::ManagePharmacyStock, SimAbility::ManageGeneralStock]],
        'u05c.balances' => ['U-05C', [SimAbility::RequestStock, SimAbility::ManagePharmacyStock, SimAbility::ManageGeneralStock]],
        'trap.expired_batch' => ['U-05C', [SimAbility::ManagePharmacyStock, SimAbility::ManageGeneralStock]],
        'trap.recalled_batch' => ['U-05C', [SimAbility::ManagePharmacyStock, SimAbility::ManageGeneralStock]],
        'u05c.below_minimum' => ['U-05C', [SimAbility::ManageProcurement]],
        // U-05C pengembangan (Tahap 3, rancangan 18)
        'u05c.reorder_plan' => ['U-05C', [SimAbility::ManageProcurement, SimAbility::ApproveLogistics]],
        'u05c.supplier_evaluation' => ['U-05C', [SimAbility::ManageSupplierEvaluations, SimAbility::ApproveLogistics]],
        'trap.temperature_excursion' => ['U-05C', [SimAbility::MonitorTemperature, SimAbility::ApproveLogistics]],
        'u05c.asset_receipt' => ['U-05C', [SimAbility::ManageGeneralStock, SimAbility::ManageAssets]],
        'trap.damaged_asset' => ['U-05C', [SimAbility::ManageAssets, SimAbility::ApproveLogistics]],
        'u05c.depreciation_posted' => ['U-05C', [SimAbility::PostDepreciation]],
        // U-06
        'u06.report' => ['U-06', [SimAbility::ManageReports]],
        'u06.evaluation' => ['U-06', [SimAbility::ManageProgramEvaluations]],
        'trap.duplicate_target' => ['U-06', [SimAbility::RegisterTargets]],
        'trap.double_visit' => ['U-06', [SimAbility::RecordProgramActivities, SimAbility::ManageReports]],
        'u06.traced_activity' => ['U-06', [SimAbility::RecordProgramActivities]],
    ];

    public static function base(string $key): string
    {
        return explode(':', $key, 2)[0];
    }

    public static function known(string $key): bool
    {
        return isset(self::CHECKS[self::base($key)]);
    }

    /** Unit rinci pemeriksaan (U-01 … U-06, U-05A/B/C); null bila kodenya tidak dikenal. */
    public static function unit(string $key): ?string
    {
        return self::CHECKS[self::base($key)][0] ?? null;
    }

    /** Unit utama untuk dicocokkan dengan unit skenario: U-05A/B/C → U-05. */
    public static function mainUnit(string $unit): string
    {
        return preg_match('/^U-05[A-C]$/', $unit) === 1 ? 'U-05' : $unit;
    }

    /**
     * Peran simulasi yang mengerjakan pemeriksaan ini: semua peran yang punya salah satu tindakan pelakunya.
     * Kosong bila kodenya tidak dikenal (pemeriksaan itu disaring menurut unit saja).
     *
     * @return list<SimRole>
     */
    public static function roles(string $key): array
    {
        $abilities = self::CHECKS[self::base($key)][1] ?? [];

        return array_values(array_filter(
            SimRole::cases(),
            fn (SimRole $role) => array_intersect(array_map(fn (SimAbility $a) => $a->value, $abilities), array_map(fn (SimAbility $a) => $a->value, $role->abilities())) !== [],
        ));
    }

    /** @return list<string> semua kode dasar, untuk test */
    public static function keys(): array
    {
        return array_keys(self::CHECKS);
    }
}

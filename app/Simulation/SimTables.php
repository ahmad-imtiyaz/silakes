<?php

namespace App\Simulation;

/**
 * Daftar tabel data simulasi milik workspace, urut dari induk ke turunan
 * (urutan yang sama dengan migrasi). Dipakai untuk arsip dan reset.
 *
 * Tabel baru berawalan sim_ WAJIB ditambahkan di sini (dijaga oleh test).
 */
final class SimTables
{
    /**
     * Tabel sim_* yang BUKAN data simulasi milik workspace.
     */
    public const EXCLUDED = ['sim_workspaces', 'sim_workspace_members', 'sim_role_assignments', 'sim_workspace_archives', 'sim_datasets'];

    /**
     * @return list<string>
     */
    public static function inDependencyOrder(): array
    {
        return [
            // Data induk (disalin dari paket data)
            'sim_facilities',
            'sim_service_units',
            'sim_wards',
            'sim_beds',
            'sim_payers',
            // U-05B akun & pusat biaya (Tahap 2): dirujuk jenis layanan, barang, lokasi stok, dan pegawai.
            'sim_accounts',
            'sim_cost_centers',
            'sim_employees',
            'sim_service_types',
            'sim_tariffs',
            'sim_doctor_schedules',
            // U-01 Pelayanan
            'sim_patients',
            'sim_visits',
            'sim_queue_tickets',
            'sim_visit_transfers',
            'sim_referrals',
            'sim_ancillary_orders',
            'sim_visit_services',
            'sim_admissions',
            'sim_bed_occupancies',
            // U-02 Rekam Medis
            'sim_record_files',
            'sim_record_loans',
            'sim_medical_records',
            'sim_record_addenda',
            'sim_record_codes',
            'sim_completeness_checks',
            'sim_record_access_logs',
            'sim_record_attachments',
            'sim_release_requests',
            // U-05B Tagihan & U-03 Laporan
            'sim_bills',
            'sim_bill_items',
            'sim_payments',
            'sim_reports',
            // U-03 Impor & validasi (Tahap 2)
            'sim_imports',
            'sim_import_rows',
            // U-03 Demo pertukaran data (Tahap 2)
            'sim_exchange_logs',
            // U-05C Logistik (Tahap 2)
            'sim_suppliers',
            'sim_stock_locations',
            'sim_items',
            'sim_demand_proposals',
            'sim_procurement_plans',
            'sim_procurement_plan_lines',
            'sim_purchase_orders',
            'sim_purchase_order_lines',
            'sim_goods_receipts',
            'sim_goods_receipt_lines',
            'sim_stock_batches',
            'sim_stock_transfers',
            'sim_stock_transfer_lines',
            'sim_stock_usages',
            'sim_stock_movements',
            'sim_stock_opnames',
            'sim_stock_opname_lines',
            'sim_stock_holds',
            // U-05C pengembangan (Tahap 3)
            'sim_supplier_evaluations',
            'sim_assets',
            'sim_asset_movements',
            'sim_asset_disposals',
            'sim_depreciation_runs',
            'sim_asset_depreciations',
            'sim_temperature_points',
            'sim_temperature_readings',
            'sim_temperature_excursions',
            // U-05B Keuangan lanjutan (Tahap 2)
            'sim_budgets',
            'sim_budget_lines',
            'sim_supplier_invoices',
            'sim_supplier_invoice_lines',
            'sim_supplier_payments',
            'sim_bill_adjustments',
            'sim_cost_sheets',
            'sim_cost_sheet_lines',
            'sim_reconciliations',
            // U-05B pengembangan (Tahap 3): jurnal berpasangan & buku besar.
            'sim_journal_mappings',
            'sim_journals',
            'sim_journal_lines',
            'sim_accounting_periods',
            // U-05A SDM (Tahap 2)
            'sim_employee_documents',
            'sim_job_descriptions',
            'sim_workload_analyses',
            'sim_workload_activities',
            'sim_shift_types',
            'sim_shift_requirements',
            'sim_leave_requests',
            // U-05A pengembangan (Tahap 3): mutasi & akhir masa kerja dirujuk penugasan yang dilepas.
            'sim_employee_transfers',
            'sim_employment_endings',
            'sim_shifts',
            'sim_employee_attendances',
            'sim_overtime_recaps',
            'sim_overtime_requests',
            // U-05A pengembangan (Tahap 3)
            'sim_staff_requests',
            'sim_applicants',
            'sim_orientations',
            'sim_orientation_items',
            'sim_trainings',
            'sim_training_participants',
            'sim_credentials',
            'sim_credential_privileges',
            'sim_performance_reviews',
            'sim_performance_goals',
            // U-05B pengembangan (Tahap 3): penggajian & klaim penjamin.
            'sim_payrolls',
            'sim_payroll_lines',
            'sim_claim_tariffs',
            'sim_claims',
            'sim_claim_items',
            // U-06 Puskesmas (Tahap 2)
            'sim_regions',
            'sim_network_units',
            'sim_target_estimates',
            'sim_program_targets',
            'sim_programs',
            'sim_program_indicators',
            'sim_activity_plans',
            'sim_activity_plan_lines',
            'sim_program_activities',
            'sim_activity_participants',
            'sim_program_evaluations',
            'sim_program_evaluation_lines',
            'sim_follow_up_actions',
            // U-04 Mutu & Keselamatan Pasien (Langkah 27)
            'sim_quality_units',
            'sim_quality_indicators',
            'sim_quality_imports',
            'sim_quality_measurements',
            'sim_quality_trend_notes',
            'sim_incidents',
            'sim_rca_sheets',
            'sim_audits',
            'sim_audit_criteria',
            'sim_audit_samples',
            'sim_audit_results',
            'sim_audit_findings',
            'sim_risks',
            'sim_fmea_sheets',
            'sim_fmea_modes',
            'sim_quality_actions',
            'sim_quality_action_events',
            // Penomoran
            'sim_number_sequences',
        ];
    }
}

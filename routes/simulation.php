<?php

use App\Http\Controllers\SimExchangeController;
use App\Http\Controllers\SimFinanceController;
use App\Http\Controllers\SimFinanceReportController;
use App\Http\Controllers\SimHrController;
use App\Http\Controllers\SimHrDevelopmentController;
use App\Http\Controllers\SimHrLifecycleController;
use App\Http\Controllers\SimImportController;
use App\Http\Controllers\SimLedgerController;
use App\Http\Controllers\SimLogisticsController;
use App\Http\Controllers\SimPayrollController;
use App\Http\Controllers\SimPrintController;
use App\Http\Controllers\SimPuskesmasController;
use App\Http\Controllers\SimReportController;
use App\Http\Controllers\SimRoleController;
use App\Livewire\Simulation\Access\AccessMatrix;
use App\Livewire\Simulation\Billing\BillIndex;
use App\Livewire\Simulation\Billing\BillShow;
use App\Livewire\Simulation\Billing\CashSummary;
use App\Livewire\Simulation\Exchange\ExchangeIndex;
use App\Livewire\Simulation\Exchange\ExchangeShow;
use App\Livewire\Simulation\Finance\BudgetIndex;
use App\Livewire\Simulation\Finance\BudgetShow;
use App\Livewire\Simulation\Finance\CostSheetIndex;
use App\Livewire\Simulation\Finance\CostSheetShow;
use App\Livewire\Simulation\Finance\FinanceSetupIndex;
use App\Livewire\Simulation\Finance\GeneralJournalForm;
use App\Livewire\Simulation\Finance\JournalIndex;
use App\Livewire\Simulation\Finance\JournalShow;
use App\Livewire\Simulation\Finance\LedgerIndex;
use App\Livewire\Simulation\Finance\PayrollIndex;
use App\Livewire\Simulation\Finance\PayrollShow;
use App\Livewire\Simulation\Finance\ReconciliationIndex;
use App\Livewire\Simulation\Finance\SupplierInvoiceIndex;
use App\Livewire\Simulation\Finance\SupplierInvoiceShow;
use App\Livewire\Simulation\Home;
use App\Livewire\Simulation\Hr\AttendanceIndex;
use App\Livewire\Simulation\Hr\CredentialIndex;
use App\Livewire\Simulation\Hr\CredentialShow;
use App\Livewire\Simulation\Hr\DocumentIndex;
use App\Livewire\Simulation\Hr\EmployeeIndex;
use App\Livewire\Simulation\Hr\EmployeeShow;
use App\Livewire\Simulation\Hr\EmployeeTransferShow;
use App\Livewire\Simulation\Hr\EmploymentChangeIndex;
use App\Livewire\Simulation\Hr\EmploymentEndingShow;
use App\Livewire\Simulation\Hr\HrDashboardIndex;
use App\Livewire\Simulation\Hr\JobDescriptionIndex;
use App\Livewire\Simulation\Hr\JobDescriptionShow;
use App\Livewire\Simulation\Hr\OrientationIndex;
use App\Livewire\Simulation\Hr\OrientationShow;
use App\Livewire\Simulation\Hr\PerformanceIndex;
use App\Livewire\Simulation\Hr\PerformanceShow;
use App\Livewire\Simulation\Hr\RecruitmentIndex;
use App\Livewire\Simulation\Hr\ScheduleIndex;
use App\Livewire\Simulation\Hr\StaffRequestShow;
use App\Livewire\Simulation\Hr\TrainingIndex;
use App\Livewire\Simulation\Hr\TrainingShow;
use App\Livewire\Simulation\Hr\WorkloadIndex;
use App\Livewire\Simulation\Hr\WorkloadShow;
use App\Livewire\Simulation\Imports\DataDictionary;
use App\Livewire\Simulation\Imports\ImportIndex;
use App\Livewire\Simulation\Imports\ImportShow;
use App\Livewire\Simulation\Logistics\AssetIndex;
use App\Livewire\Simulation\Logistics\AssetShow;
use App\Livewire\Simulation\Logistics\DistributionIndex;
use App\Livewire\Simulation\Logistics\HoldIndex;
use App\Livewire\Simulation\Logistics\InventoryDashboard;
use App\Livewire\Simulation\Logistics\ItemIndex;
use App\Livewire\Simulation\Logistics\OpnameIndex;
use App\Livewire\Simulation\Logistics\OpnameShow;
use App\Livewire\Simulation\Logistics\ProcurementIndex;
use App\Livewire\Simulation\Logistics\ProcurementPlanShow;
use App\Livewire\Simulation\Logistics\ReceiptIndex;
use App\Livewire\Simulation\Logistics\ReceiveOrder;
use App\Livewire\Simulation\Logistics\ScanIndex;
use App\Livewire\Simulation\Logistics\StockCard;
use App\Livewire\Simulation\Logistics\StockIndex;
use App\Livewire\Simulation\Logistics\SupplierEvaluationIndex;
use App\Livewire\Simulation\Logistics\SupplierEvaluationShow;
use App\Livewire\Simulation\Logistics\TemperatureExcursionShow;
use App\Livewire\Simulation\Logistics\TemperatureIndex;
use App\Livewire\Simulation\Logistics\TransferShow;
use App\Livewire\Simulation\MasterData\MasterDataIndex;
use App\Livewire\Simulation\Puskesmas\ActivityIndex;
use App\Livewire\Simulation\Puskesmas\ActivityShow;
use App\Livewire\Simulation\Puskesmas\EvaluationIndex;
use App\Livewire\Simulation\Puskesmas\EvaluationShow;
use App\Livewire\Simulation\Puskesmas\PlanIndex;
use App\Livewire\Simulation\Puskesmas\PlanShow;
use App\Livewire\Simulation\Puskesmas\ProfileIndex;
use App\Livewire\Simulation\Puskesmas\ProgramIndex;
use App\Livewire\Simulation\Puskesmas\ProgramShow;
use App\Livewire\Simulation\Puskesmas\ReportIndex as PuskesmasReportIndex;
use App\Livewire\Simulation\Puskesmas\ReportShow as PuskesmasReportShow;
use App\Livewire\Simulation\Puskesmas\ServiceRegister;
use App\Livewire\Simulation\Records\CaseIndex;
use App\Livewire\Simulation\Records\PatientIndex;
use App\Livewire\Simulation\Records\Privacy;
use App\Livewire\Simulation\Records\RecordShow;
use App\Livewire\Simulation\Records\Worklist;
use App\Livewire\Simulation\Reports\Dashboard;
use App\Livewire\Simulation\Reports\Recap;
use App\Livewire\Simulation\Reports\ReportIndex;
use App\Livewire\Simulation\Reports\ReportShow;
use App\Livewire\Simulation\Reports\SourceData;
use App\Livewire\Simulation\Service\Ancillary;
use App\Livewire\Simulation\Service\Inpatient;
use App\Livewire\Simulation\Service\Queue;
use App\Livewire\Simulation\Service\Registration;
use App\Livewire\Simulation\Service\VisitShow;
use App\Simulation\Finance\FinanceReports;
use App\Simulation\Ledger\LedgerReports;
use Illuminate\Support\Facades\Route;

/*
 * Ruang simulasi (AGENT.md §6). Hak akses diperiksa di setiap halaman lewat
 * InteractsWithSimulation (Policy workspace + peran simulasi aktif).
 */
Route::prefix('simulasi/ws/{workspace}')->name('sim.')->group(function () {
    Route::livewire('/', Home::class)->name('home');
    Route::post('peran', SimRoleController::class)->name('role.switch');

    // U-01 Pelayanan
    Route::get('pelayanan/kartu-pasien/{patient}', [SimPrintController::class, 'patientCard'])->whereNumber('patient')->name('print.patient-card');
    Route::get('pelayanan/tiket-antrean/{ticket}', [SimPrintController::class, 'queueTicket'])->whereNumber('ticket')->name('print.queue-ticket');
    Route::livewire('pelayanan/pendaftaran', Registration::class)->name('registration');
    Route::livewire('pelayanan/antrean', Queue::class)->name('queue');
    Route::livewire('pelayanan/kunjungan/{visit}', VisitShow::class)->name('visit')->whereNumber('visit');
    Route::livewire('pelayanan/penunjang', Ancillary::class)->name('ancillary');
    Route::livewire('pelayanan/rawat-inap', Inpatient::class)->name('inpatient');

    // U-02 Rekam Medis
    Route::livewire('rekam-medis/indeks', PatientIndex::class)->name('records.index');
    Route::livewire('rekam-medis/indeks-kasus', CaseIndex::class)->name('records.cases');
    Route::livewire('rekam-medis/rme', Worklist::class)->name('records');
    Route::livewire('rekam-medis/rme/{visit}', RecordShow::class)->name('records.show')->whereNumber('visit');
    Route::livewire('rekam-medis/kerahasiaan', Privacy::class)->name('records.privacy');
    Route::get('rekam-medis/lampiran/{attachment}', [SimPrintController::class, 'recordAttachment'])->whereNumber('attachment')->name('records.attachment');

    // Data induk bersama (fasilitas, unit, bangsal, pegawai, penjamin, tarif, kode)
    Route::livewire('data-induk', MasterDataIndex::class)->name('master');
    Route::livewire('hak-akses', AccessMatrix::class)->name('access');

    // U-05A SDM (Tahap 2, docs/erd/13-u05a-sdm.md)
    Route::livewire('sdm/pegawai', EmployeeIndex::class)->name('hr.employees');
    Route::get('sdm/pegawai/cetak', [SimHrController::class, 'employees'])->name('hr.employees.print');
    Route::livewire('sdm/pegawai/{employee}', EmployeeShow::class)->name('hr.employee')->whereNumber('employee');
    Route::livewire('sdm/jabatan', JobDescriptionIndex::class)->name('hr.jobs');
    Route::livewire('sdm/jabatan/baru', JobDescriptionShow::class)->name('hr.job.create');
    Route::livewire('sdm/jabatan/{job}', JobDescriptionShow::class)->name('hr.job')->whereNumber('job');
    Route::get('sdm/jabatan/{job}/cetak', [SimHrController::class, 'job'])->name('hr.job.print')->whereNumber('job');
    Route::livewire('sdm/beban-kerja', WorkloadIndex::class)->name('hr.workloads');
    Route::livewire('sdm/beban-kerja/baru', WorkloadShow::class)->name('hr.workload.create');
    Route::livewire('sdm/beban-kerja/{analysis}', WorkloadShow::class)->name('hr.workload')->whereNumber('analysis');
    Route::get('sdm/beban-kerja/{analysis}/cetak', [SimHrController::class, 'workload'])->name('hr.workload.print')->whereNumber('analysis');
    Route::livewire('sdm/dokumen', DocumentIndex::class)->name('hr.documents');
    Route::get('sdm/dokumen/cetak', [SimHrController::class, 'documents'])->name('hr.documents.print');
    Route::livewire('sdm/jadwal', ScheduleIndex::class)->name('hr.schedule');
    Route::get('sdm/jadwal/cetak', [SimHrController::class, 'schedule'])->name('hr.schedule.print');
    Route::livewire('sdm/kehadiran', AttendanceIndex::class)->name('hr.attendance');
    Route::get('sdm/kehadiran/cetak', [SimHrController::class, 'attendance'])->name('hr.attendance.print');
    Route::get('sdm/kehadiran/ekspor/{format}', [SimHrController::class, 'attendanceExport'])->name('hr.attendance.export')->whereIn('format', ['xlsx', 'csv']);
    Route::get('sdm/kehadiran/rekap-lembur/{recap}/cetak', [SimHrController::class, 'overtimeRecap'])->name('hr.overtime-recap.print')->whereNumber('recap');
    Route::livewire('sdm/dasbor', HrDashboardIndex::class)->name('hr.dashboard');
    Route::get('sdm/dasbor/cetak', [SimHrController::class, 'report'])->name('hr.dashboard.print');
    Route::get('sdm/dasbor/ekspor/{format}', [SimHrController::class, 'reportExport'])->name('hr.dashboard.export')->whereIn('format', ['xlsx', 'csv']);

    // U-05A pengembangan (Tahap 3, docs/erd/19-u05a-pengembangan.md)
    Route::livewire('sdm/rekrutmen', RecruitmentIndex::class)->name('hr.recruitment');
    Route::livewire('sdm/rekrutmen/baru', StaffRequestShow::class)->name('hr.staff-request.create');
    Route::livewire('sdm/rekrutmen/{staffRequest}', StaffRequestShow::class)->name('hr.staff-request')->whereNumber('staffRequest');
    Route::get('sdm/rekrutmen/{staffRequest}/cetak', [SimHrDevelopmentController::class, 'staffRequest'])->name('hr.staff-request.print')->whereNumber('staffRequest');
    Route::get('sdm/rekrutmen/{staffRequest}/hasil/cetak', [SimHrDevelopmentController::class, 'selectionResult'])->name('hr.selection.print')->whereNumber('staffRequest');
    Route::livewire('sdm/orientasi', OrientationIndex::class)->name('hr.orientations');
    Route::livewire('sdm/orientasi/{orientation}', OrientationShow::class)->name('hr.orientation')->whereNumber('orientation');
    Route::get('sdm/orientasi/{orientation}/cetak', [SimHrDevelopmentController::class, 'orientation'])->name('hr.orientation.print')->whereNumber('orientation');
    Route::livewire('sdm/pelatihan', TrainingIndex::class)->name('hr.trainings');
    Route::get('sdm/pelatihan/cetak', [SimHrDevelopmentController::class, 'trainingNeeds'])->name('hr.training-needs.print');
    Route::livewire('sdm/pelatihan/baru', TrainingShow::class)->name('hr.training.create');
    Route::livewire('sdm/pelatihan/{training}', TrainingShow::class)->name('hr.training')->whereNumber('training');
    Route::get('sdm/pelatihan/{training}/cetak', [SimHrDevelopmentController::class, 'training'])->name('hr.training.print')->whereNumber('training');
    Route::get('sdm/pelatihan/{training}/sertifikat', [SimHrDevelopmentController::class, 'certificates'])->name('hr.training.certificates')->whereNumber('training');
    Route::livewire('sdm/kredensial', CredentialIndex::class)->name('hr.credentials');
    Route::livewire('sdm/kredensial/{credential}', CredentialShow::class)->name('hr.credential')->whereNumber('credential');
    Route::get('sdm/kredensial/{credential}/spk', [SimHrLifecycleController::class, 'spk'])->name('hr.credential.print')->whereNumber('credential');
    Route::livewire('sdm/kinerja', PerformanceIndex::class)->name('hr.performances');
    Route::livewire('sdm/kinerja/baru', PerformanceShow::class)->name('hr.performance.create');
    Route::livewire('sdm/kinerja/{review}', PerformanceShow::class)->name('hr.performance')->whereNumber('review');
    Route::get('sdm/kinerja/{review}/cetak', [SimHrLifecycleController::class, 'performance'])->name('hr.performance.print')->whereNumber('review');
    Route::livewire('sdm/mutasi', EmploymentChangeIndex::class)->name('hr.changes');
    Route::livewire('sdm/mutasi/{transfer}', EmployeeTransferShow::class)->name('hr.transfer')->whereNumber('transfer');
    Route::get('sdm/mutasi/{transfer}/cetak', [SimHrLifecycleController::class, 'transfer'])->name('hr.transfer.print')->whereNumber('transfer');
    Route::livewire('sdm/akhir-kerja/{ending}', EmploymentEndingShow::class)->name('hr.ending')->whereNumber('ending');
    Route::get('sdm/akhir-kerja/{ending}/cetak', [SimHrLifecycleController::class, 'ending'])->name('hr.ending.print')->whereNumber('ending');
    Route::get('sdm/akhir-kerja/{ending}/surat-keterangan', [SimHrLifecycleController::class, 'workCertificate'])->name('hr.ending.certificate')->whereNumber('ending');

    // U-06 Puskesmas (Tahap 2, docs/erd/14-u06-puskesmas.md); hanya di ruang Puskesmas
    Route::livewire('puskesmas/profil', ProfileIndex::class)->name('puskesmas.profile');
    Route::get('puskesmas/profil/cetak', [SimPuskesmasController::class, 'profile'])->name('puskesmas.profile.print');
    Route::livewire('puskesmas/pelayanan', ServiceRegister::class)->name('puskesmas.services');
    Route::get('puskesmas/pelayanan/cetak', [SimPuskesmasController::class, 'services'])->name('puskesmas.services.print');
    Route::livewire('puskesmas/program', ProgramIndex::class)->name('puskesmas.programs');
    Route::livewire('puskesmas/program/{program}', ProgramShow::class)->name('puskesmas.program')->whereNumber('program');
    Route::get('puskesmas/program/{program}/cetak', [SimPuskesmasController::class, 'program'])->name('puskesmas.program.print')->whereNumber('program');
    Route::livewire('puskesmas/perencanaan', PlanIndex::class)->name('puskesmas.plans');
    Route::get('puskesmas/perencanaan/kalender/cetak', [SimPuskesmasController::class, 'calendar'])->name('puskesmas.calendar.print');
    Route::livewire('puskesmas/perencanaan/{plan}', PlanShow::class)->name('puskesmas.plan')->whereNumber('plan');
    Route::get('puskesmas/perencanaan/{plan}/cetak', [SimPuskesmasController::class, 'plan'])->name('puskesmas.plan.print')->whereNumber('plan');
    Route::livewire('puskesmas/kegiatan', ActivityIndex::class)->name('puskesmas.activities');
    Route::get('puskesmas/kegiatan/cetak', [SimPuskesmasController::class, 'activities'])->name('puskesmas.activities.print');
    Route::livewire('puskesmas/kegiatan/{activity}', ActivityShow::class)->name('puskesmas.activity')->whereNumber('activity');
    Route::get('puskesmas/sasaran/cetak', [SimPuskesmasController::class, 'targets'])->name('puskesmas.targets.print');
    Route::livewire('puskesmas/laporan', PuskesmasReportIndex::class)->name('puskesmas.reports');
    Route::get('puskesmas/laporan/profil-ringkas/cetak', [SimPuskesmasController::class, 'summary'])->name('puskesmas.summary.print');
    Route::get('puskesmas/laporan/profil-ringkas/ekspor/{format}', [SimPuskesmasController::class, 'summaryExport'])->name('puskesmas.summary.export')->whereIn('format', ['xlsx', 'csv']);
    Route::livewire('puskesmas/laporan/{report}', PuskesmasReportShow::class)->name('puskesmas.report')->whereNumber('report');
    Route::get('puskesmas/laporan/{report}/cetak', [SimPuskesmasController::class, 'report'])->name('puskesmas.report.print')->whereNumber('report');
    Route::get('puskesmas/laporan/{report}/ekspor/{format}', [SimPuskesmasController::class, 'reportExport'])->name('puskesmas.report.export')->whereNumber('report')->whereIn('format', ['xlsx', 'csv']);
    Route::livewire('puskesmas/evaluasi', EvaluationIndex::class)->name('puskesmas.evaluations');
    Route::livewire('puskesmas/evaluasi/{evaluation}', EvaluationShow::class)->name('puskesmas.evaluation')->whereNumber('evaluation');
    Route::get('puskesmas/evaluasi/{evaluation}/cetak', [SimPuskesmasController::class, 'evaluation'])->name('puskesmas.evaluation.print')->whereNumber('evaluation');
    Route::get('puskesmas/evaluasi/{evaluation}/ekspor/{format}', [SimPuskesmasController::class, 'evaluationExport'])->name('puskesmas.evaluation.export')->whereNumber('evaluation')->whereIn('format', ['xlsx', 'csv']);

    // U-05B Tagihan & Kasir
    Route::livewire('keuangan/tagihan', BillIndex::class)->name('billing');
    Route::livewire('keuangan/tagihan/{bill}', BillShow::class)->name('billing.show')->whereNumber('bill');
    Route::livewire('keuangan/rekap-kas', CashSummary::class)->name('billing.cash');
    Route::get('keuangan/kuitansi/{payment}', [SimPrintController::class, 'receipt'])->name('billing.receipt')->whereNumber('payment');
    Route::get('keuangan/rekap-kas/cetak', [SimPrintController::class, 'cashSummary'])->name('billing.cash.print');

    // U-05B Keuangan lanjutan (Tahap 2, docs/erd/12-u05b-keuangan-lanjutan.md)
    Route::livewire('keuangan/akun', FinanceSetupIndex::class)->name('finance.setup');
    Route::livewire('keuangan/anggaran', BudgetIndex::class)->name('finance.budgets');
    Route::get('keuangan/anggaran/ringkasan/cetak', [SimFinanceController::class, 'budgets'])->name('finance.budgets.print');
    Route::livewire('keuangan/anggaran/baru', BudgetShow::class)->name('finance.budget.create');
    Route::livewire('keuangan/anggaran/{budget}', BudgetShow::class)->name('finance.budget')->whereNumber('budget');
    Route::get('keuangan/anggaran/{budget}/cetak', [SimFinanceController::class, 'budget'])->name('finance.budget.print')->whereNumber('budget');
    Route::livewire('keuangan/belanja', SupplierInvoiceIndex::class)->name('finance.invoices');
    Route::get('keuangan/belanja/cetak', [SimFinanceController::class, 'invoices'])->name('finance.invoices.print');
    Route::livewire('keuangan/belanja/{invoice}', SupplierInvoiceShow::class)->name('finance.invoice')->whereNumber('invoice');
    Route::get('keuangan/belanja/bkk/{payment}/cetak', [SimFinanceController::class, 'payment'])->name('finance.payment.print')->whereNumber('payment');
    Route::livewire('keuangan/biaya', CostSheetIndex::class)->name('finance.costs');
    Route::livewire('keuangan/biaya/baru', CostSheetShow::class)->name('finance.cost.create');
    Route::livewire('keuangan/biaya/{sheet}', CostSheetShow::class)->name('finance.cost')->whereNumber('sheet');
    Route::get('keuangan/biaya/{sheet}/cetak', [SimFinanceReportController::class, 'costSheet'])->name('finance.cost.print')->whereNumber('sheet');
    Route::livewire('keuangan/rekonsiliasi', ReconciliationIndex::class)->name('finance.reconciliation');
    Route::get('keuangan/rekonsiliasi/berita/{reconciliation}/cetak', [SimFinanceReportController::class, 'reconciliation'])->name('finance.reconciliation.print')->whereNumber('reconciliation');
    Route::get('keuangan/laporan/{report}/cetak', [SimFinanceReportController::class, 'report'])->name('finance.reports.print')->whereIn('report', array_keys(FinanceReports::REPORTS));
    Route::get('keuangan/laporan/{report}/ekspor/{format}', [SimFinanceReportController::class, 'export'])->name('finance.reports.export')->whereIn('report', array_keys(FinanceReports::REPORTS))->whereIn('format', ['xlsx', 'csv']);
    Route::get('keuangan/tagihan/piutang/cetak', [SimFinanceReportController::class, 'receivables'])->name('billing.receivables.print');

    // U-05B pengembangan (Tahap 3, docs/erd/20-u05b-pengembangan.md): jurnal & buku besar
    Route::livewire('keuangan/jurnal', JournalIndex::class)->name('finance.journals');
    Route::livewire('keuangan/jurnal/umum/baru', GeneralJournalForm::class)->name('finance.journal.create');
    Route::livewire('keuangan/jurnal/{journal}', JournalShow::class)->name('finance.journal')->whereNumber('journal');
    Route::livewire('keuangan/jurnal/{journal}/ubah', GeneralJournalForm::class)->name('finance.journal.edit')->whereNumber('journal');
    Route::get('keuangan/jurnal/{journal}/cetak', [SimLedgerController::class, 'journal'])->name('finance.journal.print')->whereNumber('journal');
    Route::livewire('keuangan/buku-besar', LedgerIndex::class)->name('finance.ledger');
    Route::get('keuangan/buku-besar/{report}/cetak', [SimLedgerController::class, 'report'])->name('finance.ledger.print')->whereIn('report', array_keys(LedgerReports::REPORTS));
    Route::get('keuangan/buku-besar/{report}/ekspor/{format}', [SimLedgerController::class, 'export'])->name('finance.ledger.export')->whereIn('report', array_keys(LedgerReports::REPORTS))->whereIn('format', ['xlsx', 'csv']);
    Route::livewire('keuangan/penggajian', PayrollIndex::class)->name('finance.payrolls');
    Route::livewire('keuangan/penggajian/{payroll}', PayrollShow::class)->name('finance.payroll')->whereNumber('payroll');
    Route::get('keuangan/penggajian/{payroll}/cetak', [SimPayrollController::class, 'payroll'])->name('finance.payroll.print')->whereNumber('payroll');
    Route::get('keuangan/penggajian/{payroll}/ekspor/{format}', [SimPayrollController::class, 'export'])->name('finance.payroll.export')->whereNumber('payroll')->whereIn('format', ['xlsx', 'csv']);
    Route::get('keuangan/penggajian/{payroll}/slip', [SimPayrollController::class, 'slips'])->name('finance.payroll.slips')->whereNumber('payroll');
    Route::get('keuangan/penggajian/{payroll}/bkk/{kind}', [SimPayrollController::class, 'voucher'])->name('finance.payroll.voucher')->whereNumber('payroll')->whereIn('kind', ['gaji', 'setoran']);

    // U-05C Logistik (Tahap 2, docs/erd/11-u05c-logistik.md)
    Route::livewire('logistik/barang', ItemIndex::class)->name('logistics.items');
    Route::livewire('logistik/stok', StockIndex::class)->name('logistics.stock');
    Route::livewire('logistik/stok/{item}', StockCard::class)->name('logistics.card')->whereNumber('item');
    Route::get('logistik/stok/{item}/cetak', [SimLogisticsController::class, 'card'])->name('logistics.card.print')->whereNumber('item');
    Route::livewire('logistik/penerimaan', ReceiptIndex::class)->name('logistics.receipts');
    Route::livewire('logistik/penerimaan/pesanan/{order}', ReceiveOrder::class)->name('logistics.receive')->whereNumber('order');
    Route::get('logistik/penerimaan/{receipt}/cetak', [SimLogisticsController::class, 'receipt'])->name('logistics.receipt.print')->whereNumber('receipt');
    Route::livewire('logistik/distribusi', DistributionIndex::class)->name('logistics.distribution');
    Route::livewire('logistik/distribusi/{transfer}', TransferShow::class)->name('logistics.transfer')->whereNumber('transfer');
    Route::get('logistik/distribusi/{transfer}/cetak', [SimLogisticsController::class, 'transfer'])->name('logistics.transfer.print')->whereNumber('transfer');
    Route::livewire('logistik/pengadaan', ProcurementIndex::class)->name('logistics.procurement');
    Route::livewire('logistik/pengadaan/rencana/{plan}', ProcurementPlanShow::class)->name('logistics.plan')->whereNumber('plan');
    Route::get('logistik/pengadaan/rencana/{plan}/cetak', [SimLogisticsController::class, 'plan'])->name('logistics.plan.print')->whereNumber('plan');
    Route::get('logistik/pengadaan/pesanan/{order}/cetak', [SimLogisticsController::class, 'order'])->name('logistics.order.print')->whereNumber('order');
    Route::livewire('logistik/opname', OpnameIndex::class)->name('logistics.opnames');
    Route::livewire('logistik/opname/{opname}', OpnameShow::class)->name('logistics.opname')->whereNumber('opname');
    Route::get('logistik/opname/{opname}/cetak', [SimLogisticsController::class, 'opname'])->name('logistics.opname.print')->whereNumber('opname');
    Route::livewire('logistik/retur', HoldIndex::class)->name('logistics.holds');
    Route::get('logistik/retur/cetak', [SimLogisticsController::class, 'holds'])->name('logistics.holds.print');
    Route::get('logistik/retur/{hold}/cetak', [SimLogisticsController::class, 'hold'])->name('logistics.hold.print')->whereNumber('hold');
    Route::livewire('logistik/dasbor', InventoryDashboard::class)->name('logistics.dashboard');
    // U-05C pengembangan (Tahap 3, docs/erd/18-u05c-pengembangan.md)
    Route::livewire('logistik/pindai', ScanIndex::class)->name('logistics.scan');
    Route::get('logistik/label/barang', [SimLogisticsController::class, 'itemLabels'])->name('logistics.labels.items');
    Route::get('logistik/label/bets', [SimLogisticsController::class, 'batchLabels'])->name('logistics.labels.batches');
    Route::livewire('logistik/evaluasi-pemasok', SupplierEvaluationIndex::class)->name('logistics.evaluations');
    Route::livewire('logistik/evaluasi-pemasok/{evaluation}', SupplierEvaluationShow::class)->name('logistics.evaluation')->whereNumber('evaluation');
    Route::get('logistik/evaluasi-pemasok/{evaluation}/cetak', [SimLogisticsController::class, 'supplierEvaluation'])->name('logistics.evaluation.print')->whereNumber('evaluation');
    Route::livewire('logistik/suhu', TemperatureIndex::class)->name('logistics.temperature');
    Route::get('logistik/suhu/{point}/kartu/cetak', [SimLogisticsController::class, 'temperatureCard'])->name('logistics.temperature.card')->whereNumber('point');
    Route::livewire('logistik/suhu/penyimpangan/{excursion}', TemperatureExcursionShow::class)->name('logistics.excursion')->whereNumber('excursion');
    Route::get('logistik/suhu/penyimpangan/{excursion}/cetak', [SimLogisticsController::class, 'excursion'])->name('logistics.excursion.print')->whereNumber('excursion');
    Route::livewire('logistik/aset', AssetIndex::class)->name('logistics.assets');
    Route::get('logistik/aset/label', [SimLogisticsController::class, 'assetLabels'])->name('logistics.labels.assets');
    Route::get('logistik/aset/mutasi/{movement}/cetak', [SimLogisticsController::class, 'assetMovement'])->name('logistics.asset.movement.print')->whereNumber('movement');
    Route::get('logistik/aset/penghapusan/{disposal}/cetak', [SimLogisticsController::class, 'assetDisposal'])->name('logistics.asset.disposal.print')->whereNumber('disposal');
    Route::get('logistik/aset/penyusutan/cetak', [SimLogisticsController::class, 'depreciation'])->name('logistics.depreciation.print');
    Route::get('logistik/aset/penyusutan/ekspor/{format}', [SimLogisticsController::class, 'depreciationExport'])->name('logistics.depreciation.export')->whereIn('format', ['xlsx', 'csv']);
    Route::livewire('logistik/aset/{asset}', AssetShow::class)->name('logistics.asset')->whereNumber('asset');
    Route::get('logistik/dasbor/laporan/cetak', [SimLogisticsController::class, 'monthly'])->name('logistics.monthly.print');
    Route::get('logistik/dasbor/laporan/ekspor/{format}', [SimLogisticsController::class, 'monthlyExport'])->name('logistics.monthly.export')->whereIn('format', ['xlsx', 'csv']);

    // U-03 Sistem Informasi: dasbor, rekap, laporan, data sumber
    Route::livewire('sim-data/dasbor', Dashboard::class)->name('reports.dashboard');
    Route::livewire('sim-data/rekap', Recap::class)->name('reports.recap');
    Route::get('sim-data/rekap/ekspor/{format}', [SimReportController::class, 'recapExport'])->name('reports.recap.export')->whereIn('format', ['xlsx', 'csv']);
    Route::get('sim-data/rekap/cetak', [SimReportController::class, 'recapPrint'])->name('reports.recap.print');
    Route::livewire('sim-data/laporan', ReportIndex::class)->name('reports.index');
    Route::livewire('sim-data/laporan/{report}', ReportShow::class)->name('reports.show')->whereNumber('report');
    Route::get('sim-data/laporan/{report}/ekspor/{format}', [SimReportController::class, 'reportExport'])->name('reports.export')->whereNumber('report')->whereIn('format', ['xlsx', 'csv']);
    Route::get('sim-data/laporan/{report}/cetak', [SimReportController::class, 'reportPrint'])->name('reports.print')->whereNumber('report');
    Route::livewire('sim-data/sumber', SourceData::class)->name('reports.source');
    Route::get('sim-data/sumber/ekspor/{format}', [SimReportController::class, 'sourceExport'])->name('reports.source.export')->whereIn('format', ['xlsx', 'csv']);
    // U-03 impor, kamus data, validasi & koreksi (Tahap 2, docs/erd/09-u03-impor-validasi.md)
    Route::livewire('sim-data/impor', ImportIndex::class)->name('imports.index');
    Route::livewire('sim-data/impor/{import}', ImportShow::class)->name('imports.show')->whereNumber('import');
    Route::get('sim-data/impor/{import}/daftar-kesalahan', [SimImportController::class, 'errors'])->name('imports.errors')->whereNumber('import');
    Route::livewire('sim-data/kamus', DataDictionary::class)->name('imports.dictionary');
    Route::get('sim-data/kamus/templat/{format}', [SimImportController::class, 'template'])->name('imports.template')->whereIn('format', ['xlsx', 'csv']);
    Route::get('sim-data/kamus/latihan/{slug}/{format}', [SimImportController::class, 'practice'])->name('imports.practice')->whereIn('slug', ['dasar', 'lengkap'])->whereIn('format', ['xlsx', 'csv']);
    // U-03 demo pertukaran data, respons tiruan (Tahap 2, docs/erd/10-u03-pertukaran-data.md)
    Route::livewire('sim-data/pertukaran', ExchangeIndex::class)->name('exchange.index');
    Route::livewire('sim-data/pertukaran/{visit}', ExchangeShow::class)->name('exchange.show')->whereNumber('visit');
    Route::get('sim-data/pertukaran/{visit}/cetak', [SimExchangeController::class, 'print'])->name('exchange.print')->whereNumber('visit');
    Route::get('sim-data/pertukaran/log/ekspor/{format}', [SimExchangeController::class, 'export'])->name('exchange.export')->whereIn('format', ['xlsx', 'csv']);
});

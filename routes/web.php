<?php

use App\Http\Controllers\Admin\UserImportTemplateController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ClassGradeController;
use App\Http\Controllers\GalleryFileController;
use App\Http\Controllers\GradeRecapController;
use App\Http\Controllers\InventoryDocumentController;
use App\Http\Controllers\InventoryLabelController;
use App\Http\Controllers\LabPhotoController;
use App\Http\Controllers\LabPrintController;
use App\Http\Controllers\LabQualityFileController;
use App\Http\Controllers\LabQualityPrintController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ScenarioAttachmentController;
use App\Http\Controllers\SemesterReportController;
use App\Http\Controllers\SessionMonitorController;
use App\Http\Controllers\SiteImageController;
use App\Livewire\Academic\AcademicData;
use App\Livewire\Admin\Appearance;
use App\Livewire\Admin\Backups\BackupIndex;
use App\Livewire\Admin\Backups\BackupShow;
use App\Livewire\Admin\Classes\ClassOverview;
use App\Livewire\Admin\GalleryManager;
use App\Livewire\Admin\Home as AdminHome;
use App\Livewire\Admin\SemesterReportPage;
use App\Livewire\Admin\Users\UserImport;
use App\Livewire\Admin\Users\UserIndex;
use App\Livewire\Lab\ActivityReportPage;
use App\Livewire\Lab\ChecklistIndex;
use App\Livewire\Lab\DamageIndex;
use App\Livewire\Lab\Home as LabHome;
use App\Livewire\Lab\InventoryIndex;
use App\Livewire\Lab\InventoryShow;
use App\Livewire\Lab\ItemCard;
use App\Livewire\Lab\LoanIndex;
use App\Livewire\Lab\LoanRequestPage;
use App\Livewire\Lab\LogbookIndex;
use App\Livewire\Lab\MaintenanceIndex;
use App\Livewire\Lab\Quality\ActionIndex as LabQualityActionIndex;
use App\Livewire\Lab\Quality\DocumentIndex as LabQualityDocumentIndex;
use App\Livewire\Lab\Quality\IndicatorIndex as LabQualityIndicatorIndex;
use App\Livewire\Lab\ReportDamagePage;
use App\Livewire\Lab\RoomSchedule;
use App\Livewire\Lecturer\Classes\ClassIndex;
use App\Livewire\Lecturer\Classes\ClassShow;
use App\Livewire\Lecturer\Grading\GradeRecapPage;
use App\Livewire\Lecturer\Grading\GradingIndex;
use App\Livewire\Lecturer\Grading\GradingShow;
use App\Livewire\Lecturer\Home as LecturerHome;
use App\Livewire\Lecturer\MonitorIndex;
use App\Livewire\Lecturer\Rubrics\RubricEditor;
use App\Livewire\Lecturer\Rubrics\RubricIndex;
use App\Livewire\Lecturer\Scenarios\ScenarioIndex;
use App\Livewire\Lecturer\Scenarios\ScenarioShow;
use App\Livewire\Lecturer\Scenarios\ScenarioWizard;
use App\Livewire\Lecturer\SessionIndex;
use App\Livewire\Lecturer\SessionMonitorPage;
use App\Livewire\Lecturer\SessionShow;
use App\Livewire\Public\Gallery as PublicGallery;
use App\Livewire\Public\Home as PublicHome;
use App\Livewire\Public\Rules;
use App\Livewire\Public\Schedule as PublicSchedule;
use App\Livewire\Public\UnitIndex;
use App\Livewire\Public\UnitShow;
use App\Livewire\Student\Grades as StudentGrades;
use App\Livewire\Student\Home as StudentHome;
use App\Livewire\Student\PracticumIndex;
use App\Livewire\Student\PracticumShow;
use Illuminate\Support\Facades\Route;

// Halaman publik (AGENT.md §6): bisa dibuka tanpa masuk akun.
Route::livewire('/', PublicHome::class)->name('home');
Route::livewire('unit', UnitIndex::class)->name('public.units');
Route::livewire('unit/{code}', UnitShow::class)->where('code', 'u-0[1-6]|U-0[1-6]')->name('public.unit');
Route::livewire('jadwal', PublicSchedule::class)->name('public.schedule');
Route::livewire('tata-tertib', Rules::class)->name('public.rules');
Route::livewire('galeri', PublicGallery::class)->name('public.gallery');
Route::get('galeri/berkas/{file}', GalleryFileController::class)->where('file', '[A-Za-z0-9\-]+\.(jpg|mp4)')->name('gallery.file');
Route::get('gambar/{file}', SiteImageController::class)->where('file', '[A-Za-z0-9\-]+\.(jpg|png)')->name('site-image');

$academicTabs = array_keys(AcademicData::TABS);

Route::middleware('auth')->group(function () use ($academicTabs) {
    Route::get('dashboard', [RoleController::class, 'home'])->name('dashboard');
    Route::get('lampiran-skenario/{attachment}', ScenarioAttachmentController::class)->name('scenarios.attachment');
    Route::post('peran/{role}', [RoleController::class, 'switch'])->name('role.switch');
    Route::livewire('alat/{code}', ItemCard::class)->name('items.show');
    Route::livewire('lapor-kerusakan', ReportDamagePage::class)->name('damage.report');
    Route::get('dokumen-alat/{document}', InventoryDocumentController::class)->whereNumber('document')->name('inventory.documents.show');
    // Berkas mutu lab (disk privat; izin diperiksa di controller).
    Route::get('mutu-lab/dokumen/{document}', [LabQualityFileController::class, 'document'])->whereNumber('document')->name('lab-quality.document');
    Route::get('mutu-lab/revisi/{revision}', [LabQualityFileController::class, 'revision'])->whereNumber('revision')->name('lab-quality.revision');
    Route::get('mutu-lab/bukti-audit/{item}', [LabQualityFileController::class, 'auditItem'])->whereNumber('item')->name('lab-quality.audit-file');
    Route::get('mutu-lab/bukti-rtl/{plan}', [LabQualityFileController::class, 'action'])->whereNumber('plan')->name('lab-quality.action-file');
    Route::get('foto-lab/{path}', LabPhotoController::class)->where('path', '[A-Za-z0-9/_\-]+\.jpg')->name('lab-photo');

    Route::middleware('app.role:mahasiswa')->prefix('mahasiswa')->name('student.')->group(function () {
        Route::livewire('/', StudentHome::class)->name('home');
        Route::livewire('praktikum', PracticumIndex::class)->name('practicum.index');
        Route::livewire('praktikum/{session}', PracticumShow::class)->name('practicum.show');
        Route::livewire('nilai', StudentGrades::class)->name('grades');
        Route::livewire('pinjam', LoanRequestPage::class)->name('loans');
    });

    Route::middleware('app.role:dosen')->prefix('dosen')->name('lecturer.')->group(function () use ($academicTabs) {
        Route::livewire('/', LecturerHome::class)->name('home');
        Route::livewire('kelas', ClassIndex::class)->name('classes.index');
        Route::livewire('kelas/{practicumClass}', ClassShow::class)->whereNumber('practicumClass')->name('classes.show');
        Route::get('kelas/{practicumClass}/nilai/ekspor/{format}', [ClassGradeController::class, 'export'])->whereNumber('practicumClass')->whereIn('format', ['xlsx', 'csv'])->name('classes.grades.export');
        Route::get('kelas/{practicumClass}/nilai/cetak', [ClassGradeController::class, 'print'])->whereNumber('practicumClass')->name('classes.grades.print');
        Route::livewire('sesi', SessionIndex::class)->name('sessions.index');
        Route::livewire('sesi/{session}', SessionShow::class)->name('sessions.show');
        Route::livewire('pantau', MonitorIndex::class)->name('monitor.index');
        Route::livewire('sesi/{session}/pantau', SessionMonitorPage::class)->name('monitor.show');
        Route::get('sesi/{session}/pantau/cetak', [SessionMonitorController::class, 'print'])->name('monitor.print');
        Route::livewire('skenario', ScenarioIndex::class)->name('scenarios.index');
        Route::livewire('skenario/buat', ScenarioWizard::class)->name('scenarios.create');
        Route::livewire('skenario/{scenario}', ScenarioShow::class)->whereNumber('scenario')->name('scenarios.show');
        Route::livewire('skenario/{scenario}/ubah', ScenarioWizard::class)->whereNumber('scenario')->name('scenarios.edit');
        Route::livewire('rubrik', RubricIndex::class)->name('rubrics.index');
        Route::livewire('rubrik/buat', RubricEditor::class)->name('rubrics.create');
        Route::livewire('rubrik/{rubric}/ubah', RubricEditor::class)->whereNumber('rubric')->name('rubrics.edit');
        Route::livewire('penilaian', GradingIndex::class)->name('grading.index');
        Route::livewire('penilaian/{submission}', GradingShow::class)->whereNumber('submission')->name('grading.show');
        Route::livewire('penilaian/rekap/{session}', GradeRecapPage::class)->name('grading.recap');
        Route::get('penilaian/rekap/{session}/ekspor/{format}', [GradeRecapController::class, 'export'])->whereIn('format', ['xlsx', 'csv'])->name('grading.export');
        Route::get('penilaian/rekap/{session}/cetak', [GradeRecapController::class, 'print'])->name('grading.print');
        Route::livewire('data-induk/{tab?}', AcademicData::class)->whereIn('tab', $academicTabs)->name('academic');
        Route::livewire('booking', RoomSchedule::class)->name('bookings');
        Route::livewire('pinjam', LoanRequestPage::class)->name('loans');
        Route::livewire('logbook', LogbookIndex::class)->name('logbook');
        Route::get('logbook/cetak', [LabPrintController::class, 'logbook'])->name('logbook.print');
    });

    Route::middleware('app.role:laboran')->prefix('lab')->name('lab.')->group(function () use ($academicTabs) {
        Route::livewire('/', LabHome::class)->name('home');
        Route::livewire('jadwal', RoomSchedule::class)->name('schedule');
        Route::livewire('inventaris', InventoryIndex::class)->name('inventory.index');
        Route::get('inventaris/label', InventoryLabelController::class)->name('inventory.labels');
        Route::livewire('inventaris/{item}', InventoryShow::class)->whereNumber('item')->name('inventory.show');
        Route::livewire('kerusakan', DamageIndex::class)->name('damage');
        Route::livewire('pemeliharaan', MaintenanceIndex::class)->name('maintenance');
        Route::livewire('peminjaman', LoanIndex::class)->name('loans');
        Route::livewire('checklist', ChecklistIndex::class)->name('checklist');
        Route::livewire('logbook', LogbookIndex::class)->name('logbook');
        Route::get('logbook/cetak', [LabPrintController::class, 'logbook'])->name('logbook.print');
        Route::livewire('laporan', ActivityReportPage::class)->name('report');
        Route::get('laporan/cetak', [LabPrintController::class, 'report'])->name('report.print');
        Route::livewire('rtl', LabQualityActionIndex::class)->name('actions');
        Route::livewire('dokumen', LabQualityDocumentIndex::class)->name('documents');
        Route::livewire('data-induk/{tab?}', AcademicData::class)->whereIn('tab', $academicTabs)->name('academic');
    });

    Route::middleware('app.role:kepala_lab')->prefix('admin')->name('admin.')->group(function () use ($academicTabs) {
        Route::livewire('/', AdminHome::class)->name('home');
        Route::livewire('kelas', ClassOverview::class)->name('classes.index');
        Route::livewire('jadwal', RoomSchedule::class)->name('schedule');
        Route::livewire('inventaris', InventoryIndex::class)->name('inventory.index');
        Route::get('inventaris/label', InventoryLabelController::class)->name('inventory.labels');
        Route::livewire('inventaris/{item}', InventoryShow::class)->whereNumber('item')->name('inventory.show');
        Route::livewire('kerusakan', DamageIndex::class)->name('damage');
        Route::livewire('pemeliharaan', MaintenanceIndex::class)->name('maintenance');
        Route::livewire('peminjaman', LoanIndex::class)->name('loans');
        Route::livewire('checklist', ChecklistIndex::class)->name('checklist');
        Route::livewire('logbook', LogbookIndex::class)->name('logbook');
        Route::get('logbook/cetak', [LabPrintController::class, 'logbook'])->name('logbook.print');
        Route::livewire('laporan', ActivityReportPage::class)->name('report');
        Route::get('laporan/cetak', [LabPrintController::class, 'report'])->name('report.print');
        Route::livewire('laporan/semester', SemesterReportPage::class)->name('report.semester');
        Route::get('laporan/semester/cetak', [SemesterReportController::class, 'print'])->name('report.semester.print');
        Route::get('laporan/semester/ekspor', [SemesterReportController::class, 'export'])->name('report.semester.export');
        // Mutu lab (Langkah 28, docs/erd/22-mutu-lab.md).
        Route::livewire('mutu', LabQualityIndicatorIndex::class)->name('quality.indicators');
        Route::get('mutu/cetak', [LabQualityPrintController::class, 'indicators'])->name('quality.indicators.print');
        Route::livewire('mutu/dokumen', LabQualityDocumentIndex::class)->name('quality.documents');
        Route::get('mutu/dokumen/cetak', [LabQualityPrintController::class, 'documents'])->name('quality.documents.print');
        Route::livewire('mutu/rtl', LabQualityActionIndex::class)->name('quality.actions');
        Route::get('mutu/rtl/cetak', [LabQualityPrintController::class, 'actions'])->name('quality.actions.print');
        Route::livewire('kelas/{practicumClass}', ClassShow::class)->whereNumber('practicumClass')->name('classes.show');
        Route::get('kelas/{practicumClass}/nilai/ekspor/{format}', [ClassGradeController::class, 'export'])->whereNumber('practicumClass')->whereIn('format', ['xlsx', 'csv'])->name('classes.grades.export');
        Route::get('kelas/{practicumClass}/nilai/cetak', [ClassGradeController::class, 'print'])->whereNumber('practicumClass')->name('classes.grades.print');
        Route::livewire('pengguna', UserIndex::class)->name('users.index');
        Route::livewire('pengguna/impor', UserImport::class)->name('users.import');
        Route::get('pengguna/template-impor', UserImportTemplateController::class)->name('users.template');
        Route::livewire('data-induk/{tab?}', AcademicData::class)->whereIn('tab', $academicTabs)->name('academic');
        Route::livewire('tampilan', Appearance::class)->name('appearance');
        Route::livewire('galeri', GalleryManager::class)->name('gallery');
        Route::livewire('cadangan', BackupIndex::class)->name('backups.index');
        Route::livewire('cadangan/{backup}', BackupShow::class)->whereNumber('backup')->name('backups.show');
        Route::get('cadangan/{backup}/unduh', [BackupController::class, 'download'])->whereNumber('backup')->name('backups.download');
        Route::get('cadangan/uji/{restoreTest}/cetak', [BackupController::class, 'printTest'])->whereNumber('restoreTest')->name('backups.test-print');
    });

    require __DIR__.'/simulation.php';
});

require __DIR__.'/settings.php';

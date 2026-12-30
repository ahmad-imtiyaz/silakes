<?php

namespace Database\Seeders;

use App\Actions\Lab\Quality\FinalizeLabAudit;
use App\Actions\Lab\Quality\RecordLabActionEvidence;
use App\Actions\Lab\Quality\RecordLabAuditItem;
use App\Actions\Lab\Quality\SaveControlledDocument;
use App\Actions\Lab\Quality\SaveLabActionPlan;
use App\Actions\Lab\Quality\SaveLabAudit;
use App\Actions\Lab\Quality\SaveLabSurvey;
use App\Actions\Lab\Quality\SetLabSurveyStatus;
use App\Actions\Lab\Quality\VerifyLabActionPlan;
use App\Models\AcademicTerm;
use App\Models\ControlledDocument;
use App\Models\LabActionPlan;
use App\Models\LabAudit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Contoh mutu lab untuk demo (meniru deck hal. 15): 6 dari 8 dokumen wajib berlaku, satu audit kelayakan final
 * semester aktif (E1 "Pedoman dan SOP tersedia" Belum → RTL tanpa PIC; F1 "APAR dan P3K" Belum → RTL selesai),
 * dan satu survei mahasiswa yang sedang dibuka. Dijalankan dari DemoReadySeeder, hanya bila audit belum ada.
 */
class LabQualityDemoSeeder extends Seeder
{
    public function run(): void
    {
        $head = User::query()->where('email', 'kepala.lab@silakes.test')->first();
        $laboran = User::query()->where('email', 'laboran@silakes.test')->first();
        $term = AcademicTerm::query()->active()->first();
        if ($head === null || $laboran === null || $term === null || LabAudit::query()->exists()) {
            return;
        }

        $effective = min(today(), $term->starts_on)->toDateString(); // berlaku sejak awal semester, tidak di masa depan
        foreach (ControlledDocument::query()->where('is_required', true)->whereNull('file_path')->orderBy('code')->take(6)->get() as $doc) {
            $path = tempnam(sys_get_temp_dir(), 'dok');
            file_put_contents($path, DemoReadySeeder::samplePdf());
            try {
                app(SaveControlledDocument::class)->handle($doc, [
                    'code' => $doc->code, 'title' => $doc->title, 'type' => $doc->type->value, 'is_required' => true,
                    'owner_id' => $head->id, 'effective_on' => $effective, 'change_note' => 'Terbitan awal (contoh fiktif)',
                ], new UploadedFile($path, strtolower($doc->code).'.pdf', 'application/pdf', null, true), $head);
            } finally {
                @unlink($path);
            }
        }

        $audit = app(SaveLabAudit::class)->handle(null, [
            'academic_term_id' => $term->id, 'audited_on' => min(today(), $term->ends_on)->toDateString(),
            'auditor_name' => 'Tim Penjaminan Mutu Prodi (contoh)', 'scope' => 'Laboratorium Administrasi Kesehatan, seluruh unit praktik',
        ], $head);
        $findings = [
            'E1' => ['Pedoman ada, tetapi SOP peminjaman belum disahkan', 'Peminjaman alat tidak seragam antarpetugas', 'Sahkan SOP peminjaman dan sosialisasikan ke laboran'],
            'F1' => ['APAR di ruang praktik kedaluwarsa', 'APAR tidak berfungsi saat keadaan darurat', 'Isi ulang APAR dan pasang kartu pemeriksaan'],
        ];
        foreach ($audit->items()->get() as $item) {
            $finding = $findings[$item->aspect.$item->position] ?? null;
            app(RecordLabAuditItem::class)->handle($item, $finding !== null
                ? ['status' => 'nonconforming', 'evidence' => $finding[0], 'risk' => $finding[1], 'recommendation' => $finding[2]]
                : ['status' => 'conforming', 'evidence' => 'Bukti diperiksa dan tersedia'], null, $head);
        }
        app(FinalizeLabAudit::class)->handle($audit->refresh(), 'Laboratorium layak digunakan dengan dua temuan yang perlu ditindaklanjuti.', $head);

        $apar = LabActionPlan::query()->where('source_label', 'like', '%F1 APAR%')->first();
        if ($apar !== null) {
            app(SaveLabActionPlan::class)->handle($apar, ['finding' => $apar->finding, 'risk' => $apar->risk, 'corrective_action' => $apar->corrective_action,
                'pic_id' => $laboran->id, 'due_on' => today()->addDays(14)->toDateString()], $head);
            app(RecordLabActionEvidence::class)->handle($apar->refresh(), 'APAR diisi ulang, kartu pemeriksaan dipasang (contoh fiktif).', null, $laboran);
            app(VerifyLabActionPlan::class)->handle($apar->refresh(), true, null, $head);
        }

        $survey = app(SaveLabSurvey::class)->handle(null, [
            'title' => 'Survei kepuasan layanan lab '.$term->name, 'academic_term_id' => $term->id, 'audience' => 'students',
            'questions' => SaveLabSurvey::defaultQuestionText(),
        ], $head);
        app(SetLabSurveyStatus::class)->open($survey, $head);
    }
}

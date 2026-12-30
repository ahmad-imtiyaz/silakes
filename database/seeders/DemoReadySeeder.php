<?php

namespace Database\Seeders;

use App\Actions\Lab\AddInventoryDocument;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Practicum\SyncMemberSimRoles;
use App\Enums\InventoryDocumentType;
use App\Enums\SessionStatus;
use App\Enums\SimRole;
use App\Models\InventoryItem;
use App\Models\PracticumSession;
use App\Models\SimWorkspace;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Menyiapkan data demo agar langsung bisa diperiksa dosen sesuai Modul Cara Pakai (Lampiran B):
 * sesi ADK-202 dan ADK-204 dibuka, peran contoh mahasiswa diatur, dan satu contoh dokumen pengadaan.
 * Sesi ADK-203 sengaja tetap Direncanakan untuk latihan menyiapkan sesi.
 *
 * Dijalankan oleh `php artisan silakes:install` sesudah DemoSeeder. Aman dijalankan ulang.
 */
class DemoReadySeeder extends Seeder
{
    /**
     * Sesi demo yang dibuka (kode mata kuliah) beserta peran contoh mahasiswa, sesuai modul.
     *
     * @var list<array{course: string, nim: string, roles: list<SimRole>}>
     */
    public const ROLES = [
        ['course' => 'ADK-202', 'nim' => '9926010003', 'roles' => [SimRole::FrontDesk, SimRole::Admission, SimRole::Ancillary, SimRole::CareProvider]],
        ['course' => 'ADK-204', 'nim' => '9926010021', 'roles' => [SimRole::DataOperator, SimRole::Analyst, SimRole::Executive]],
        // Tahap 2 (Modul Cara Pakai Tahap 2, Lampiran B): satu mahasiswa memegang semua peran modulnya.
        ['course' => 'ADK-208', 'nim' => '9926010001', 'roles' => [SimRole::PharmacyWarehouse, SimRole::GeneralWarehouse, SimRole::RequestingUnit, SimRole::Procurement, SimRole::Approver]],
        ['course' => 'ADK-207', 'nim' => '9926010001', 'roles' => [SimRole::PharmacyWarehouse, SimRole::GeneralWarehouse, SimRole::FinanceOfficer, SimRole::Procurement, SimRole::Approver, SimRole::Cashier]],
        ['course' => 'ADK-206', 'nim' => '9926010001', 'roles' => [SimRole::HrOfficer, SimRole::UnitHead, SimRole::Employee, SimRole::Executive]],
        ['course' => 'ADK-209', 'nim' => '9926010022', 'roles' => [SimRole::PuskesmasOfficer, SimRole::ProgramPic, SimRole::DataManager, SimRole::PuskesmasHead]],
        ['course' => 'ADK-205', 'nim' => '9926010023', 'roles' => [SimRole::QualityTeam, SimRole::Auditor, SimRole::IncidentReporter, SimRole::UnitHead]],
    ];

    public const DOCUMENT_ITEM = 'U03-001';

    public const DOCUMENT_TITLE = 'BAST pengadaan komputer 2026 (contoh fiktif)';

    public function run(PrepareSession $prepare, StartSession $start, SyncMemberSimRoles $syncRoles, AddInventoryDocument $addDocument): void
    {
        foreach (self::ROLES as $demo) {
            $session = PracticumSession::query()
                ->whereHas('practicumClass.course', fn ($query) => $query->where('code', $demo['course']))
                ->with('practicumClass.lecturer')
                ->orderBy('id')
                ->first();

            if ($session === null) {
                $this->command?->warn("Sesi demo {$demo['course']} tidak ditemukan; jalankan DemoSeeder dulu.");

                continue;
            }

            $lecturer = $session->practicumClass->lecturer;

            if ($session->status === SessionStatus::Planned) {
                $prepare->handle($session, $lecturer);
                $session->refresh();
            }

            if ($session->status === SessionStatus::Ready) {
                $start->handle($session, $lecturer);
            }

            $this->assignRoles($session, $demo['nim'], $demo['roles'], $lecturer, $syncRoles);
        }

        $this->sampleDocument($addDocument);
        $this->call(LabQualityDemoSeeder::class);
    }

    /**
     * @param  list<SimRole>  $roles
     */
    private function assignRoles(PracticumSession $session, string $nim, array $roles, User $lecturer, SyncMemberSimRoles $syncRoles): void
    {
        $student = User::query()->where('nim', $nim)->first();
        $workspace = $student === null ? null : $session->workspaces()
            ->whereHas('memberUsers', fn ($query) => $query->whereKey($student->id))
            ->first();

        if ($student === null || ! $workspace instanceof SimWorkspace) {
            return;
        }

        $current = $workspace->roleAssignments()->where('user_id', $student->id)->get()
            ->map(fn ($assignment) => $assignment->sim_role->value)->sort()->values()->all();
        $wanted = collect($roles)->map(fn (SimRole $role) => $role->value)->sort()->values()->all();

        if ($current !== $wanted) {
            $syncRoles->handle($workspace, $student, $roles, $lecturer);
        }
    }

    private function sampleDocument(AddInventoryDocument $addDocument): void
    {
        $item = InventoryItem::query()->where('code', self::DOCUMENT_ITEM)->first();
        $laboran = User::query()->where('email', 'laboran@silakes.test')->first();

        if ($item === null || $laboran === null || $item->documents()->exists()) {
            return;
        }

        $path = tempnam(sys_get_temp_dir(), 'bast');
        file_put_contents($path, self::samplePdf());

        try {
            $addDocument->handle(
                $item,
                ['type' => InventoryDocumentType::Receipt->value, 'title' => self::DOCUMENT_TITLE],
                new UploadedFile($path, 'bast-contoh.pdf', 'application/pdf', null, true),
                $laboran,
            );
        } finally {
            @unlink($path);
        }
    }

    /**
     * PDF satu halaman berisi keterangan contoh fiktif (dibuat tanpa pustaka tambahan).
     */
    public static function samplePdf(): string
    {
        $lines = [
            'CONTOH DOKUMEN FIKTIF - DATA SIMULASI',
            'Berita acara serah terima (BAST) pengadaan komputer 2026',
            'Dokumen ini hanya contoh untuk latihan SILAKES, bukan dokumen resmi.',
        ];
        $text = 'BT /F1 14 Tf 60 780 Td 18 TL';
        foreach ($lines as $line) {
            $text .= ' ('.addcslashes($line, '()\\').") '";
        }
        $text .= ' ET';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($text)." >>\nstream\n{$text}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer'."\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}

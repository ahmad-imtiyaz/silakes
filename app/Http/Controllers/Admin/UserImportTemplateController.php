<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Users\ImportUsers;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Template Excel impor pengguna. Lembar pertama hanya berisi judul kolom (diisi Kepala Lab);
 * lembar "Petunjuk" berisi penjelasan dan contoh, dan tidak ikut dibaca saat impor.
 */
class UserImportTemplateController
{
    public function __invoke(): BinaryFileResponse
    {
        Gate::authorize('create', User::class);

        $base = (string) tempnam(sys_get_temp_dir(), 'tpl');
        @unlink($base);
        $path = $base.'.xlsx';
        $bold = (new Style)->withFontBold(true);

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Pengguna');
        $writer->addRow(Row::fromValuesWithStyle(ImportUsers::COLUMNS, $bold));

        $writer->addNewSheetAndMakeItCurrent()->setName('Petunjuk');
        $writer->addRows(array_map(fn (array $values) => Row::fromValues($values), [
            ['PETUNJUK IMPOR PENGGUNA SILAKES'],
            [''],
            ['Kolom', 'Wajib?', 'Keterangan'],
            ['nama', 'Wajib', 'Nama lengkap pengguna'],
            ['email', 'Wajib', 'Email aktif, tidak boleh sama dengan akun lain'],
            ['nim', 'Wajib untuk mahasiswa', 'Dipakai mahasiswa untuk login. Format sel sebagai Teks agar angka 0 di depan tidak hilang'],
            ['nidn', 'Opsional', 'Untuk dosen; dosen juga bisa login memakai NIDN'],
            ['peran', 'Wajib', 'Mahasiswa, Dosen, Laboran, atau Kepala Lab. Lebih dari satu peran dipisah koma, mis. "Dosen, Kepala Lab"'],
            [''],
            ['Contoh baris (jangan disalin ke lembar Pengguna):'],
            ['nama', 'email', 'nim', 'nidn', 'peran'],
            ['Nama Mahasiswa Contoh', 'mahasiswa.contoh@example.com', '2601000001', '', 'Mahasiswa'],
            ['Nama Dosen Contoh', 'dosen.contoh@example.com', '', '0600000001', 'Dosen'],
            [''],
            ['Isi data di lembar "Pengguna" mulai baris 2. Maksimal '.ImportUsers::MAX_ROWS.' baris per impor.'],
            ['Kata sandi sementara dibuat otomatis dan bisa diunduh setelah impor selesai.'],
        ]));
        $writer->close();

        return response()->download($path, 'template-impor-pengguna.xlsx')->deleteFileAfterSend();
    }
}

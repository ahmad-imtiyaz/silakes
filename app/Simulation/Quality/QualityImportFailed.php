<?php

namespace App\Simulation\Quality;

use App\Exceptions\BusinessRuleException;

/**
 * Impor master indikator ditolak seluruhnya (semua-atau-tidak) karena ada baris yang salah.
 * Daftar kesalahan per baris (nomor baris = baris di berkas) ditampilkan ke pengguna.
 */
class QualityImportFailed extends BusinessRuleException
{
    /**
     * @param  list<array{row: int, column: ?string, message: string}>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Impor dibatalkan: '.count($errors).' kesalahan di berkas. Perbaiki baris yang ditandai, lalu unggah lagi. Tidak ada data yang diubah.');
    }
}

<?php

namespace App\Exceptions;

use App\Models\Simulation\SimPatient;
use Illuminate\Support\Collection;

/**
 * Ada calon pasien yang sama. Petugas diminta memakai pasien lama (No. RM lama).
 */
class DuplicatePatientException extends BusinessRuleException
{
    /**
     * @param  Collection<int, SimPatient>  $candidates
     */
    public function __construct(public readonly Collection $candidates, public readonly bool $blocking)
    {
        $list = $candidates->map(fn (SimPatient $p) => "{$p->name} ({$p->rm_number})")->implode(', ');

        parent::__construct($blocking
            ? "NIK ini sudah terdaftar atas pasien {$list}. Gunakan data pasien lama; jangan membuat No. RM baru."
            : "Ditemukan calon pasien yang sama: {$list}. Periksa dulu; bila memang orang berbeda, konfirmasi untuk tetap mendaftarkan.");
    }
}

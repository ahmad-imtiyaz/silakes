<?php

namespace App\Simulation;

/**
 * Kode layanan yang dicatat otomatis oleh sistem (kesepakatan isi paket data).
 * Bila paket data tidak memiliki kode ini, pencatatan otomatisnya dilewati.
 */
final class ServiceCodes
{
    /** Biaya pendaftaran, dicatat saat kunjungan didaftarkan. */
    public const REGISTRATION = 'REG';

    /** Biaya administrasi rawat inap, dicatat saat admisi. */
    public const INPATIENT_ADMINISTRATION = 'ADM-RI';

    /** Biaya kamar per hari (tarif per kelas), dihitung saat pasien pulang. */
    public const ROOM = 'KMR';
}

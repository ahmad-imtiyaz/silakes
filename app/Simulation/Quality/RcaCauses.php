<?php

namespace App\Simulation\Quality;

/**
 * Kategori faktor penyebab di lembar RCA (faktor kontributor pola pedoman IKP, disederhanakan untuk latihan).
 */
final class RcaCauses
{
    public const CATEGORIES = [
        'patient' => 'Faktor pasien',
        'staff' => 'Faktor petugas',
        'task' => 'Tugas & prosedur',
        'team' => 'Tim & komunikasi',
        'environment' => 'Lingkungan kerja',
        'organization' => 'Organisasi & manajemen',
        'equipment' => 'Peralatan & sistem',
    ];

    public static function label(?string $key): string
    {
        return self::CATEGORIES[$key] ?? '–';
    }
}

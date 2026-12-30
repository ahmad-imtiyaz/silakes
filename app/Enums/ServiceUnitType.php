<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Jenis unit layanan di fasilitas simulasi.
 */
enum ServiceUnitType: string
{
    use HasOptions;

    case OutpatientClinic = 'outpatient_clinic';
    case Emergency = 'emergency';
    case Laboratory = 'laboratory';
    case Radiology = 'radiology';
    case Pharmacy = 'pharmacy';
    case MedicalRecords = 'medical_records';
    case Cashier = 'cashier';
    case Admission = 'admission';
    case OperatingRoom = 'operating_room';

    public function label(): string
    {
        return match ($this) {
            self::OutpatientClinic => 'Poliklinik',
            self::Emergency => 'IGD',
            self::Laboratory => 'Laboratorium',
            self::Radiology => 'Radiologi',
            self::Pharmacy => 'Farmasi',
            self::MedicalRecords => 'Rekam Medis',
            self::Cashier => 'Kasir',
            self::Admission => 'Admisi',
            self::OperatingRoom => 'Kamar Operasi',
        };
    }
}

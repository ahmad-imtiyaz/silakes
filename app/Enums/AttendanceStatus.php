<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Hasil pencocokan kehadiran dengan jadwal (dihitung, tidak disimpan). "Presensi tidak lengkap" =
 * ada jam masuk tetapi tidak ada jam pulang setelah shift selesai (bahan koreksi Bagian SDM).
 */
enum AttendanceStatus: string
{
    use HasOptions;

    case OnTime = 'on_time';
    case Late = 'late';
    case EarlyLeave = 'early_leave';
    case Incomplete = 'incomplete';
    case Absent = 'absent';
    case OnLeave = 'on_leave';
    case Upcoming = 'upcoming';
    case Ongoing = 'ongoing';
    case Unscheduled = 'unscheduled';

    public function label(): string
    {
        return match ($this) {
            self::OnTime => 'Hadir tepat waktu',
            self::Late => 'Terlambat',
            self::EarlyLeave => 'Pulang cepat',
            self::Incomplete => 'Presensi tidak lengkap',
            self::Absent => 'Tidak hadir',
            self::OnLeave => 'Cuti',
            self::Upcoming => 'Belum berlangsung',
            self::Ongoing => 'Sedang berlangsung',
            self::Unscheduled => 'Hadir di luar jadwal',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::OnTime => 'success',
            self::Late, self::EarlyLeave, self::Incomplete => 'warning',
            self::Absent => 'danger',
            self::OnLeave, self::Unscheduled => 'info',
            self::Upcoming, self::Ongoing => 'gray',
        };
    }

    /** Pegawai datang (ada jam masuk) pada penugasan ini. */
    public function isPresent(): bool
    {
        return in_array($this, [self::OnTime, self::Late, self::EarlyLeave, self::Incomplete], true);
    }
}

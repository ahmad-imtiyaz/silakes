<?php

namespace App\Simulation\Hr;

use App\Enums\EmployeeDocumentType;
use App\Enums\OrientationStatus;
use App\Models\Simulation\SimCredential;
use App\Models\Simulation\SimEmployee;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Kredensial tenaga kesehatan (rancangan 19 D): SPK yang berlaku pada suatu tanggal, keadaan SPK untuk
 * pengingat rekredensial, dan pemeriksaan otomatis saat berkas diajukan:
 * - KR-1 Dokumen: semua dokumen wajib profesi (ijazah, STR, SIP; kontrak bila bukan pegawai tetap) ada,
 *   terverifikasi, dan berlaku hari itu;
 * - KR-2 Orientasi: tidak ada program orientasi yang masih berjalan.
 *
 * Relasi `credentials`, `documents`, dan `orientations` pegawai dipakai bila sudah dimuat.
 */
class Credentials
{
    public function __construct(private EmployeeDocuments $documents) {}

    /** SPK yang berlaku pada tanggal itu (SPK pengganti didahulukan). */
    public function validSpk(SimEmployee $employee, CarbonInterface $date): ?SimCredential
    {
        return $employee->credentials
            ->filter(fn (SimCredential $credential) => $credential->isValidOn($date))
            ->sortByDesc(fn (SimCredential $credential) => $credential->valid_from->timestamp)
            ->first();
    }

    /** SPK terbaru (menurut tanggal mulai berlaku), berlaku atau tidak. */
    public function latestSpk(SimEmployee $employee): ?SimCredential
    {
        return $employee->credentials
            ->filter(fn (SimCredential $credential) => $credential->hasSpk())
            ->sortByDesc(fn (SimCredential $credential) => [$credential->valid_from->timestamp, $credential->id])
            ->first();
    }

    /** Keadaan SPK hari ini: berlaku, segera berakhir (≤ batas pengingat), berakhir, atau belum dikredensial. */
    public function state(SimEmployee $employee, int $reminderDays, ?CarbonInterface $today = null): SpkState
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        $current = $this->validSpk($employee, $today);

        if ($current === null) {
            return $this->latestSpk($employee) === null ? SpkState::None : SpkState::Expired;
        }

        return $current->effectiveUntil()->lte($today->addDays($reminderDays)) ? SpkState::Expiring : SpkState::Valid;
    }

    /**
     * Pemeriksaan KR-1 dan KR-2 pada tanggal itu.
     *
     * @return list<array{code: string, label: string, passed: bool, detail: string}>
     */
    public function checks(SimEmployee $employee, HrSettings $settings, CarbonInterface $today): array
    {
        $required = $settings->requiredDocuments($employee->profession, $employee->employment_type);
        $missing = array_values(array_filter($required, fn (EmployeeDocumentType $type) => ! $this->documents->hasValid($employee, $type, $today)));
        $labels = fn (array $types) => implode(', ', array_map(fn (EmployeeDocumentType $type) => $type->label(), $types));

        $orientation = $employee->orientations->firstWhere('status', OrientationStatus::InProgress);

        return [
            [
                'code' => 'KR-1',
                'label' => 'Dokumen wajib terverifikasi dan berlaku',
                'passed' => $missing === [],
                'detail' => $missing === []
                    ? 'Semua dokumen wajib ('.$labels($required).') terverifikasi dan berlaku.'
                    : 'Belum ada, belum diverifikasi, atau tidak berlaku: '.$labels($missing).'.',
            ],
            [
                'code' => 'KR-2',
                'label' => 'Orientasi pegawai baru selesai',
                'passed' => $orientation === null,
                'detail' => $orientation === null
                    ? 'Tidak ada program orientasi yang masih berjalan.'
                    : "Orientasi {$orientation->orientation_number} masih berjalan.",
            ],
        ];
    }

    /**
     * Pemeriksaan yang gagal, sebagai kalimat untuk pesan penolakan.
     *
     * @param  list<array{code: string, label: string, passed: bool, detail: string}>  $checks
     * @return list<string>
     */
    public static function failures(array $checks): array
    {
        return array_values(array_map(fn (array $check) => "{$check['code']} {$check['detail']}", array_filter($checks, fn (array $check) => ! $check['passed'])));
    }
}

<?php

namespace App\Simulation;

use App\Models\Simulation\SimEmployee;
use App\Models\SimWorkspace;
use Illuminate\Database\Eloquent\Builder;

/**
 * Petugas pemeriksa yang boleh dipilih saat mendaftarkan kunjungan. Di rumah sakit hanya dokter
 * (profesi berawalan "Dokter"); paket data boleh menambah profesi lain lewat `examiner_professions`,
 * mis. Puskesmas: bidan dan perawat (dokumen Bu Arum U-06 menyebut "petugas", Poli KIA dilayani bidan).
 */
final class Examiners
{
    /**
     * Profesi tambahan selain dokter dari paket data ruang simulasi.
     *
     * @return list<string>
     */
    public static function extraProfessions(SimWorkspace $workspace): array
    {
        $professions = [];
        foreach ((array) ($workspace->datasetPayload()['examiner_professions'] ?? []) as $profession) {
            $profession = trim((string) $profession);
            if ($profession !== '') {
                $professions[] = $profession;
            }
        }

        return $professions;
    }

    /** Apakah ruang ini memakai petugas pemeriksa selain dokter (label "Petugas pemeriksa", bukan "Dokter"). */
    public static function includesNonDoctors(SimWorkspace $workspace): bool
    {
        return self::extraProfessions($workspace) !== [];
    }

    public static function allows(SimWorkspace $workspace, SimEmployee $employee): bool
    {
        return $employee->isDoctor() || in_array($employee->profession, self::extraProfessions($workspace), true);
    }

    /**
     * Batasi query pegawai ke petugas pemeriksa.
     *
     * @param  Builder<SimEmployee>  $query
     * @return Builder<SimEmployee>
     */
    public static function constrain(Builder $query, SimWorkspace $workspace): Builder
    {
        $extra = self::extraProfessions($workspace);

        return $query->where(fn (Builder $q) => $q->where('profession', 'like', 'Dokter%')
            ->when($extra !== [], fn (Builder $q) => $q->orWhereIn('profession', $extra)));
    }
}

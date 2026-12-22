<?php

namespace App\Actions\Simulation\Registration;

use App\Models\Simulation\SimPatient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Mencari calon pasien yang sama sebelum membuat pasien baru (U-01, cek duplikasi):
 * NIK sama, atau tanggal lahir sama dengan nama yang sama/mirip.
 */
class FindDuplicatePatients
{
    /**
     * @return Collection<int, SimPatient>
     */
    public function handle(string $name, string $birthDate, ?string $nik = null, ?int $exceptId = null): Collection
    {
        $normalized = $this->normalize($name);
        $firstName = Str::before($normalized, ' ');

        return SimPatient::query()
            ->when($exceptId, fn (Builder $q) => $q->whereKeyNot($exceptId))
            ->where(function (Builder $q) use ($nik, $birthDate) {
                $q->whereDate('birth_date', $birthDate);
                if (filled($nik)) {
                    $q->orWhere('nik', $nik);
                }
            })
            ->orderBy('rm_number')
            ->get()
            ->filter(function (SimPatient $patient) use ($nik, $normalized, $firstName) {
                if (filled($nik) && $patient->nik === $nik) {
                    return true;
                }

                $other = $this->normalize($patient->name);

                return $other === $normalized
                    || ($firstName !== '' && Str::before($other, ' ') === $firstName)
                    || similar_text($other, $normalized) / max(strlen($other), strlen($normalized), 1) >= 0.8;
            })
            ->values();
    }

    private function normalize(string $name): string
    {
        return Str::of($name)->lower()->replaceMatches('/[^a-z\s]/', '')->squish()->toString();
    }
}

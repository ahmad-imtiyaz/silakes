<?php

namespace App\Simulation\Hr;

use App\Enums\JobDescriptionStatus;
use App\Models\Simulation\SimJobDescription;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Versi uraian jabatan per jabatan (nama jabatan + unit). Di antara versi yang disetujui, yang berlaku
 * adalah versi dengan tanggal berlaku terbaru yang sudah tiba; versi bertanggal di masa depan "akan
 * berlaku", sisanya "digantikan versi baru" (dokumen Bu Arum: "Simpan tanggal berlaku serta persetujuan").
 */
class JobDescriptionVersions
{
    /** Kunci satu jabatan: nama jabatan (tanpa beda huruf besar/kecil) + unit. */
    public static function key(string $position, ?int $unitId): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $position) ?? $position)).'|'.($unitId ?? 0);
    }

    /**
     * Keadaan versi yang disetujui (id => keadaan). Versi yang belum disetujui tidak dimuat.
     *
     * @param  Collection<int, SimJobDescription>  $descriptions
     * @return array<int, JobDescriptionState>
     */
    public function states(Collection $descriptions, ?CarbonInterface $today = null): array
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        $states = [];

        $approved = $descriptions->where('status', JobDescriptionStatus::Approved)
            ->groupBy(fn (SimJobDescription $description) => self::key($description->position, $description->sim_service_unit_id));

        foreach ($approved as $versions) {
            $current = $versions->filter(fn (SimJobDescription $description) => $description->effective_from->lte($today))
                ->sortByDesc(fn (SimJobDescription $description) => [$description->effective_from->timestamp, $description->version])
                ->first();

            foreach ($versions as $description) {
                $states[$description->id] = match (true) {
                    $description->effective_from->gt($today) => JobDescriptionState::Upcoming,
                    $current?->id === $description->id => JobDescriptionState::Current,
                    default => JobDescriptionState::Superseded,
                };
            }
        }

        return $states;
    }

    /**
     * Semua versi satu jabatan, versi terbaru dulu.
     *
     * @return Collection<int, SimJobDescription>
     */
    public function versionsOf(string $position, ?int $unitId): Collection
    {
        $key = self::key($position, $unitId);

        return SimJobDescription::query()
            ->when($unitId, fn ($q) => $q->where('sim_service_unit_id', $unitId), fn ($q) => $q->whereNull('sim_service_unit_id'))
            ->orderByDesc('version')
            ->get()
            ->filter(fn (SimJobDescription $description) => self::key($description->position, $description->sim_service_unit_id) === $key)
            ->values();
    }
}

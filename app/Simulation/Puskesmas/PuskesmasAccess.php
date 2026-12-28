<?php

namespace App\Simulation\Puskesmas;

use App\Enums\SimAbility;
use App\Models\Simulation\SimFacility;
use App\Simulation\SimGate;

/**
 * Siapa yang boleh membuka halaman Puskesmas U-06 (rancangan 14, *Peran dan hak akses*). Halaman hanya ada
 * di ruang simulasi Puskesmas; keempat peran U-06 melihat semua menu, dosen pengampu membaca semuanya.
 * Pendaftaran & Pelayanan Dasar juga terbuka untuk peran pendaftaran/pelayanan U-01.
 */
final class PuskesmasAccess
{
    public static function facility(): ?SimFacility
    {
        return SimFacility::query()->orderBy('id')->first();
    }

    /** Hentikan dengan 404 di ruang rumah sakit, 403 bila peran tidak berhak. */
    public static function ensure(bool $services = false): SimFacility
    {
        $facility = self::facility();
        abort_unless($facility?->isPuskesmas() ?? false, 404, 'Menu Puskesmas hanya tersedia di ruang simulasi Puskesmas.');
        abort_unless($services ? self::canOpenServices() : self::canOpen(), 403, 'Halaman ini untuk peran Puskesmas (U-06).');

        return $facility;
    }

    public static function canOpen(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewPuskesmas);
    }

    public static function canOpenServices(): bool
    {
        $gate = app(SimGate::class);

        return $gate->canView(SimAbility::ViewPuskesmas) || $gate->canView(SimAbility::RegisterVisit) || $gate->canView(SimAbility::ServeVisit);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}

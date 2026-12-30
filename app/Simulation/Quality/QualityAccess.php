<?php

namespace App\Simulation\Quality;

use App\Enums\SimAbility;
use App\Models\Simulation\SimFacility;
use App\Simulation\SimGate;

/**
 * Siapa yang boleh membuka halaman Mutu U-04 (rancangan 21, *Peran dan hak akses*). Menu hanya ada di ruang
 * simulasi rumah sakit (master indikator Bu Arum khusus RS); dosen pengampu membaca semuanya.
 */
final class QualityAccess
{
    /** Hentikan dengan 404 di ruang Puskesmas, 403 bila peran tidak berhak. */
    public static function ensure(bool $dashboard = false): SimFacility
    {
        $facility = SimFacility::query()->orderBy('id')->first();
        abort_if($facility === null || $facility->isPuskesmas(), 404, 'Menu Mutu hanya tersedia di ruang simulasi rumah sakit.');
        abort_unless($dashboard ? self::canOpenDashboard() : self::canOpen(), 403, 'Halaman ini untuk Tim Mutu, Kepala Unit, Auditor, dan Pimpinan (U-04).');

        return $facility;
    }

    /** Seperti ensure(), untuk halaman yang dibuka oleh salah satu izin tertentu (mis. Insiden). */
    public static function ensureAny(SimAbility ...$abilities): SimFacility
    {
        $facility = SimFacility::query()->orderBy('id')->first();
        abort_if($facility === null || $facility->isPuskesmas(), 404, 'Menu Mutu hanya tersedia di ruang simulasi rumah sakit.');
        abort_unless(self::canViewAny(...$abilities), 403, 'Peran Anda tidak membuka halaman ini (U-04).');

        return $facility;
    }

    public static function canViewAny(SimAbility ...$abilities): bool
    {
        $gate = app(SimGate::class);

        return collect($abilities)->contains(fn (SimAbility $ability) => $gate->canView($ability));
    }

    public static function canOpen(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewQuality);
    }

    public static function canOpenDashboard(): bool
    {
        return app(SimGate::class)->canView(SimAbility::ViewQualityDashboard);
    }

    public static function allows(SimAbility $ability): bool
    {
        return app(SimGate::class)->allows($ability);
    }
}

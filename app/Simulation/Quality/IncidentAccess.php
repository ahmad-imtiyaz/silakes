<?php

namespace App\Simulation\Quality;

use App\Enums\SimAbility;
use App\Models\Simulation\SimIncident;
use App\Simulation\SimContext;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Akses detail laporan insiden (rancangan 21 tafsiran 6): kronologi, kode kasus, No. RM, dan RCA hanya
 * untuk pelapor laporan itu, Tim Mutu, Pimpinan, dan dosen. Setiap pembukaan detail dicatat jejak,
 * seperti log akses RME.
 */
final class IncidentAccess
{
    public static function canViewDetail(SimIncident $incident): bool
    {
        $sim = app(SimContext::class);

        if ($sim->gate->allows(SimAbility::ViewIncidentDetails)) {
            return true;
        }

        return $incident->reporter_id !== null
            && $incident->reporter_id === auth()->id()
            && $sim->gate->canView(SimAbility::ReportIncidents);
    }

    /**
     * @throws AuthorizationException
     */
    public static function open(SimIncident $incident): void
    {
        $sim = app(SimContext::class);
        $sim->assertInWorkspace($incident);

        if (! self::canViewDetail($incident)) {
            throw new AuthorizationException('Detail laporan insiden hanya untuk pelapornya, Tim Mutu, Pimpinan, dan dosen.');
        }

        $sim->activity->log('incident_detail_viewed', "Membuka detail laporan insiden {$incident->incident_number}", $incident);
    }
}

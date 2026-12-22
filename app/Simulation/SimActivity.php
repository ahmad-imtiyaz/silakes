<?php

namespace App\Simulation;

use App\Models\SimWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Jejak aktivitas simulasi (log "sim"): siapa, sebagai peran apa, kapan, melakukan apa, dan alasannya.
 */
class SimActivity
{
    public function __construct(private CurrentWorkspace $current) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(
        string $event,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?string $reason = null,
        ?SimWorkspace $workspace = null,
        ?User $causer = null,
    ): void {
        $logger = activity('sim')
            ->event($event)
            ->causedBy($causer ?? auth()->user())
            ->withProperties([
                ...$properties,
                'sim_workspace_id' => ($workspace ?? $this->current->get())?->id,
                'sim_role' => $this->current->role()?->value,
                'reason' => $reason,
            ]);

        if ($subject !== null) {
            $logger->performedOn($subject);
        }

        $logger->log($description);
    }
}

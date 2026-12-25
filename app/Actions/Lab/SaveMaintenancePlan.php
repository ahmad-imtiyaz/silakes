<?php

namespace App\Actions\Lab;

use App\Enums\MaintenanceFrequency;
use App\Models\MaintenancePlan;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah rencana pemeliharaan berkala (Panduan Bab 7.2).
 */
class SaveMaintenancePlan
{
    /**
     * @param  array<string, mixed>  $input  title, description?, itemId?, frequency, nextDueOn, picId?, isActive?
     */
    public function handle(array $input, ?MaintenancePlan $plan, User $by): MaintenancePlan
    {
        Gate::forUser($by)->authorize('manage', MaintenancePlan::class);

        /** @var array{title: string, description?: string|null, itemId?: int|string|null, frequency: string, nextDueOn: string, picId?: int|string|null, isActive?: bool} $data */
        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'itemId' => ['nullable', 'integer', Rule::exists('inventory_items', 'id')->whereNull('deleted_at')],
            'frequency' => ['required', Rule::enum(MaintenanceFrequency::class)],
            'nextDueOn' => ['required', 'date_format:Y-m-d'],
            'picId' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'isActive' => ['boolean'],
        ], [], [
            'title' => 'nama kegiatan',
            'itemId' => 'alat',
            'frequency' => 'frekuensi',
            'nextDueOn' => 'jadwal berikutnya',
            'picId' => 'penanggung jawab',
        ])->validate();

        $attributes = [
            'title' => trim($data['title']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'inventory_item_id' => filled($data['itemId'] ?? null) ? (int) $data['itemId'] : null,
            'frequency' => $data['frequency'],
            'next_due_on' => $data['nextDueOn'],
            'pic_id' => filled($data['picId'] ?? null) ? (int) $data['picId'] : null,
            'is_active' => (bool) ($data['isActive'] ?? true),
        ];

        if ($plan === null) {
            $plan = MaintenancePlan::query()->create($attributes);
            activity('app')->event('maintenance_plan_created')->causedBy($by)->performedOn($plan)->log("Rencana pemeliharaan ditambahkan: {$plan->title}");

            return $plan;
        }

        $plan->update($attributes);
        activity('app')->event('maintenance_plan_updated')->causedBy($by)->performedOn($plan)->log("Rencana pemeliharaan diubah: {$plan->title}");

        return $plan;
    }

    public function delete(MaintenancePlan $plan, User $by): void
    {
        Gate::forUser($by)->authorize('manage', MaintenancePlan::class);

        activity('app')->event('maintenance_plan_deleted')->causedBy($by)->performedOn($plan)->log("Rencana pemeliharaan dihapus: {$plan->title}");
        $plan->delete();
    }
}

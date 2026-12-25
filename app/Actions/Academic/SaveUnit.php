<?php

namespace App\Actions\Academic;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Mengubah keterangan unit praktik. Kodenya (U-01 s.d. U-06) tetap karena mengikuti Panduan Bab 2.3
 * dan dipakai modul simulasi.
 */
class SaveUnit
{
    /**
     * @param  array<string, mixed>  $input  name, focus, description, color
     */
    public function handle(Unit $unit, array $input, User $by): Unit
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        /** @var array{name: string, focus?: string|null, description?: string|null, color: string} $data */
        $data = Validator::make(array_map(fn ($value) => is_string($value) ? trim($value) : $value, $input), [
            'name' => ['required', 'string', 'max:120'],
            'focus' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['required', Rule::in(array_keys(Unit::PALETTE))],
        ], [], ['name' => 'nama unit', 'focus' => 'fokus', 'description' => 'keterangan', 'color' => 'warna'])->validate();

        $unit->update($data);

        activity('app')->event('unit_updated')->causedBy($by)->performedOn($unit)->log("Unit {$unit->code} diubah");

        return $unit;
    }
}

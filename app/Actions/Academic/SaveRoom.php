<?php

namespace App\Actions\Academic;

use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;

/**
 * Menambah atau mengubah ruang lab. Kapasitas tidak boleh melebihi luas ÷ 2,5 m² per mahasiswa
 * (Panduan Bab 3.2: ruang praktik ±50 m² untuk 20 mahasiswa).
 */
class SaveRoom
{
    public const AREA_PER_PERSON = 2.5;

    /**
     * @param  array<string, mixed>  $input  name, zone, capacity, area, notes
     */
    public function handle(array $input, ?Room $room, User $by): Room
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        $input = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $input);
        $input['area'] = ($input['area'] ?? '') === '' ? null : str_replace(',', '.', (string) $input['area']);

        /** @var array{name: string, zone?: string|null, capacity: int|string, area?: string|null, notes?: string|null} $data */
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:100', Rule::unique('rooms', 'name')->whereNull('deleted_at')->ignore($room?->id)],
            'zone' => ['nullable', 'string', 'max:200'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'area' => ['nullable', 'numeric', 'min:1', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.unique' => 'Nama ruang ini sudah ada.',
        ], ['name' => 'nama ruang', 'zone' => 'zona', 'capacity' => 'kapasitas', 'area' => 'luas', 'notes' => 'catatan'])
            ->after(function (ValidatorInstance $validator) use ($input) {
                if (! is_numeric($input['area'] ?? null) || ! is_numeric($input['capacity'] ?? null)) {
                    return;
                }

                $max = self::maxCapacity((float) $input['area']);
                if ((int) $input['capacity'] > $max) {
                    $validator->errors()->add('capacity', "Ruang {$this->area((float) $input['area'])} m² muat paling banyak {$max} mahasiswa (±2,5 m² per orang, Panduan Bab 3.2).");
                }
            })->validate();

        $attributes = [
            'name' => $data['name'],
            'zone' => ($data['zone'] ?? null) ?: null,
            'capacity' => (int) $data['capacity'],
            'area_m2' => $data['area'] ?? null,
            'notes' => ($data['notes'] ?? null) ?: null,
        ];

        $created = $room === null;
        $room = $created ? Room::query()->create($attributes) : tap($room)->update($attributes);

        activity('app')->event($created ? 'room_created' : 'room_updated')->causedBy($by)->performedOn($room)
            ->log(($created ? 'Ruang ditambahkan: ' : 'Ruang diubah: ').$room->name);

        return $room;
    }

    /**
     * Kapasitas maksimal menurut luas ruang.
     */
    public static function maxCapacity(float $area): int
    {
        return (int) floor(round($area / self::AREA_PER_PERSON, 6));
    }

    private function area(float $area): string
    {
        return rtrim(rtrim(number_format($area, 2, ',', '.'), '0'), ',');
    }
}

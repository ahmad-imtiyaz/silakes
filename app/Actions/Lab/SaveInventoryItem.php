<?php

namespace App\Actions\Lab;

use App\Enums\AppRole;
use App\Enums\ItemCondition;
use App\Models\InventoryItem;
use App\Models\Unit;
use App\Models\User;
use App\Support\InventoryCode;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah data alat (Panduan Bab 7.1 & Lampiran 2): nama, spesifikasi, merek, jumlah,
 * kondisi, lokasi, unit, kode, penanggung jawab, tanggal perolehan, sumber dana.
 * Perubahan kondisi dicatat di jejak aktivitas.
 */
class SaveInventoryItem
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(array $input, ?InventoryItem $item, User $by): InventoryItem
    {
        Gate::forUser($by)->authorize('manage', InventoryItem::class);

        $input['code'] = Str::upper(trim((string) ($input['code'] ?? '')));

        /** @var array{name: string, specification?: string|null, brand?: string|null, unitId?: int|string|null, roomId?: int|string|null, quantity: int|string, condition: string, isLoanable?: bool, picId?: int|string|null, acquiredOn?: string|null, fundingSource?: string|null, code?: string|null} $data */
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:150'],
            'specification' => ['nullable', 'string', 'max:1000'],
            'brand' => ['nullable', 'string', 'max:100'],
            'unitId' => ['nullable', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            'roomId' => ['nullable', 'integer', Rule::exists('rooms', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'condition' => ['required', Rule::enum(ItemCondition::class)],
            'isLoanable' => ['boolean'],
            'picId' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'acquiredOn' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'fundingSource' => ['nullable', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9\-]*$/', Rule::unique('inventory_items', 'code')->ignore($item?->id)],
        ], [
            'code.regex' => 'Kode hanya boleh huruf besar, angka, dan tanda hubung (mis. U03-011).',
            'code.unique' => 'Kode ini sudah dipakai alat lain (termasuk alat yang sudah dihapus).',
            'acquiredOn.before_or_equal' => 'Tanggal perolehan tidak boleh di masa depan.',
        ], [
            'name' => 'nama alat',
            'specification' => 'spesifikasi',
            'quantity' => 'jumlah',
            'condition' => 'kondisi',
            'picId' => 'penanggung jawab',
            'acquiredOn' => 'tanggal perolehan',
            'fundingSource' => 'sumber dana',
            'code' => 'kode',
        ])->after(function ($validator) use ($input) {
            $picId = $input['picId'] ?? null;
            if (filled($picId) && ! User::query()->whereKey((int) $picId)->whereHas('roles', fn ($q) => $q->whereIn('name', [AppRole::Laboran->value, AppRole::KepalaLab->value, AppRole::Dosen->value]))->exists()) {
                $validator->errors()->add('picId', 'Penanggung jawab harus laboran, Kepala Lab, atau dosen.');
            }
        })->validate();

        $unit = filled($data['unitId'] ?? null) ? Unit::query()->find((int) $data['unitId']) : null;
        $code = filled($data['code'] ?? null) ? (string) $data['code'] : ($item->code ?? InventoryCode::next($unit));

        $attributes = [
            'code' => $code,
            'name' => trim($data['name']),
            'specification' => $this->clean($data['specification'] ?? null),
            'brand' => $this->clean($data['brand'] ?? null),
            'unit_id' => $unit?->id,
            'room_id' => filled($data['roomId'] ?? null) ? (int) $data['roomId'] : null,
            'quantity' => (int) $data['quantity'],
            'condition' => $data['condition'],
            'is_loanable' => (bool) ($data['isLoanable'] ?? true),
            'pic_id' => filled($data['picId'] ?? null) ? (int) $data['picId'] : null,
            'acquired_on' => $this->clean($data['acquiredOn'] ?? null),
            'funding_source' => $this->clean($data['fundingSource'] ?? null),
        ];

        if ($item === null) {
            $item = InventoryItem::query()->create([...$attributes, 'qr_label' => $code]);
            activity('app')->event('inventory_created')->causedBy($by)->performedOn($item)->log("Alat ditambahkan: {$item->code} {$item->name}");

            return $item;
        }

        $before = $item->condition;
        $item->fill($attributes);
        $changed = array_keys($item->getDirty());
        $item->qr_label = $item->code;
        $item->save();

        if ($changed !== []) {
            activity('app')->event('inventory_updated')->causedBy($by)->performedOn($item)
                ->withProperties(['changed' => $changed, 'condition_before' => $before->value, 'condition_after' => $item->condition->value])
                ->log($before !== $item->condition
                    ? "Kondisi alat {$item->code} diubah: {$before->label()} → {$item->condition->label()}"
                    : "Data alat diubah: {$item->code} {$item->name}");
        }

        return $item;
    }

    private function clean(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}

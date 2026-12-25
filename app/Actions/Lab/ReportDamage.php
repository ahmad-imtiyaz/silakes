<?php

namespace App\Actions\Lab;

use App\Enums\DamageSeverity;
use App\Enums\DamageStatus;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use App\Models\User;
use App\Support\LabPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Melaporkan kerusakan alat (boleh semua peran). Foto opsional, dikompres otomatis.
 * Laporan masuk ke daftar laboran dengan status "Dilaporkan".
 */
class ReportDamage
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(InventoryItem $item, array $input, ?UploadedFile $photo, User $by): DamageReport
    {
        Gate::forUser($by)->authorize('create', DamageReport::class);

        /** @var array{severity: string, quantity: int|string, description: string} $data */
        $data = Validator::make([...$input, 'photo' => $photo], [
            'severity' => ['required', Rule::enum(DamageSeverity::class)],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.max(1, $item->quantity)],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'photo' => ['nullable', ...LabPhoto::RULES],
        ], [
            'quantity.max' => 'Jumlah yang rusak tidak boleh lebih dari jumlah alat (:max).',
            'description.min' => 'Jelaskan kerusakannya minimal 10 huruf, mis. "Layar komputer nomor 3 tidak menyala".',
        ], [
            'severity' => 'tingkat kerusakan',
            'quantity' => 'jumlah yang rusak',
            'description' => 'keterangan',
            'photo' => 'foto',
        ])->validate();

        $report = DamageReport::query()->create([
            'inventory_item_id' => $item->id,
            'reporter_id' => $by->id,
            'quantity' => (int) $data['quantity'],
            'severity' => $data['severity'],
            'description' => trim($data['description']),
            'photo_path' => $photo !== null ? LabPhoto::store($photo, 'kerusakan') : null,
            'status' => DamageStatus::Reported,
        ]);

        activity('app')->event('damage_reported')->causedBy($by)->performedOn($item)
            ->withProperties(['damage_report_id' => $report->id, 'severity' => $report->severity->value, 'quantity' => $report->quantity])
            ->log("Kerusakan dilaporkan: {$item->code} {$item->name} ({$report->severity->shortLabel()}, {$report->quantity} unit)");

        return $report;
    }
}

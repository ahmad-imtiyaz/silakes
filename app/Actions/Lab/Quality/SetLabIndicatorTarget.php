<?php

namespace App\Actions\Lab\Quality;

use App\Models\LabIndicator;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Mengubah target indikator mutu lab (Panduan: target internal yang diusulkan untuk ditetapkan universitas).
 */
class SetLabIndicatorTarget
{
    public function handle(LabIndicator $indicator, mixed $target, ?string $text, User $by): LabIndicator
    {
        Gate::forUser($by)->authorize('manage-lab-quality');

        $max = $indicator->isCount() ? 12 : 100;
        $data = Validator::make(['target' => $target, 'text' => $text], [
            'target' => ['required', 'numeric', 'min:0', 'max:'.$max],
            'text' => ['nullable', 'string', 'max:150'],
        ], [], ['target' => 'target', 'text' => 'keterangan target'])->validate();

        $before = (float) $indicator->target_value;
        $indicator->update([
            'target_value' => round((float) $data['target'], 2),
            'target_text' => filled($data['text'] ?? null) ? trim((string) $data['text']) : $indicator->target_text,
        ]);
        activity('app')->event('lab_indicator_target_changed')->causedBy($by)->performedOn($indicator)
            ->withProperties(['before' => $before, 'after' => (float) $indicator->target_value])
            ->log("Target {$indicator->code} diubah: {$before} → ".(float) $indicator->target_value);

        return $indicator;
    }
}

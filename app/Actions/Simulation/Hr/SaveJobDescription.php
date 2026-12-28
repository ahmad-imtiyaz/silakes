<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\JobDescriptionStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\Hr\JobDescriptionVersions;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM menyusun uraian jabatan (dokumen Bu Arum U-05A: "Catat tujuan jabatan, tugas, tanggung
 * jawab, hasil kerja, kompetensi dan kualifikasi. Simpan tanggal berlaku serta persetujuan").
 * Satu jabatan (nama + unit) hanya punya satu versi yang sedang disusun; versi yang sudah disetujui
 * tidak diubah, perubahan dibuat lewat versi baru dengan tanggal berlaku yang lebih baru.
 */
class SaveJobDescription
{
    public function __construct(private SimContext $sim, private JobDescriptionVersions $versions) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?SimJobDescription $description = null): SimJobDescription
    {
        $this->sim->authorize(SimAbility::ManageJobDescriptions);
        if ($description !== null) {
            $this->sim->assertInWorkspace($description);
        }

        $attributes = $this->attributes($data);

        return DB::transaction(function () use ($description, $attributes): SimJobDescription {
            $others = $this->versions->versionsOf($attributes['position'], $attributes['sim_service_unit_id'])
                ->when($description, fn ($versions) => $versions->where('id', '!=', $description?->id));

            $open = $others->first(fn (SimJobDescription $other) => $other->status !== JobDescriptionStatus::Approved);
            if ($open !== null) {
                throw new BusinessRuleException("Uraian jabatan {$attributes['position']} masih punya versi yang belum disetujui ({$open->job_number}). Lanjutkan versi itu.");
            }

            $latest = $others->where('status', JobDescriptionStatus::Approved)->sortByDesc(fn (SimJobDescription $other) => $other->effective_from->timestamp)->first();
            if ($latest !== null && ! $attributes['effective_from']->isAfter($latest->effective_from)) {
                throw new BusinessRuleException("Tanggal berlaku versi baru harus setelah tanggal berlaku versi sebelumnya ({$latest->effective_from->translatedFormat('d M Y')}, {$latest->job_number}).");
            }

            $attributes['effective_from'] = $attributes['effective_from']->toDateString();

            if ($description === null) {
                $description = SimJobDescription::query()->create($attributes + [
                    'job_number' => $this->sim->numbers->hrNumber($this->sim->workspace(), 'UJ'),
                    'version' => (int) $others->max('version') + 1,
                    'status' => JobDescriptionStatus::Draft,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ]);

                $this->sim->activity->log('job_description_created', "Menyusun uraian jabatan {$description->job_number} {$description->position} (versi {$description->version})", $description);

                return $description;
            }

            $description = SimJobDescription::query()->lockForUpdate()->findOrFail($description->id);
            if (! $description->status->isEditable()) {
                throw new BusinessRuleException("Uraian jabatan {$description->job_number} berstatus {$description->status->label()} dan tidak bisa diubah.");
            }

            $description->update($attributes + ['status' => JobDescriptionStatus::Draft]);
            $this->sim->activity->log('job_description_updated', "Mengubah uraian jabatan {$description->job_number} {$description->position}", $description);

            return $description;
        });
    }

    /**
     * Versi baru dari uraian jabatan yang sudah disetujui: isi disalin, tanggal berlaku paling cepat
     * hari ini dan setelah versi sebelumnya.
     */
    public function revise(SimJobDescription $approved): SimJobDescription
    {
        $this->sim->authorize(SimAbility::ManageJobDescriptions);
        $this->sim->assertInWorkspace($approved);

        if ($approved->status !== JobDescriptionStatus::Approved) {
            throw new BusinessRuleException('Versi baru dibuat dari uraian jabatan yang sudah disetujui.');
        }

        $effective = CarbonImmutable::now()->startOfDay()->max($approved->effective_from->copy()->addDay());

        return $this->handle([
            'position' => $approved->position,
            'sim_service_unit_id' => $approved->sim_service_unit_id,
            'purpose' => $approved->purpose,
            ...collect(SimJobDescription::SECTIONS)->keys()->mapWithKeys(fn (string $key) => [$key => $approved->{$key}])->all(),
            'effective_from' => $effective->toDateString(),
        ]);
    }

    public function delete(SimJobDescription $description): void
    {
        $this->sim->authorize(SimAbility::ManageJobDescriptions);
        $this->sim->assertInWorkspace($description);

        DB::transaction(function () use ($description): void {
            $description = SimJobDescription::query()->lockForUpdate()->findOrFail($description->id);

            if (! $description->status->isEditable()) {
                throw new BusinessRuleException("Uraian jabatan {$description->job_number} berstatus {$description->status->label()} dan tidak bisa dihapus.");
            }

            $this->sim->activity->log('job_description_deleted', "Menghapus draf uraian jabatan {$description->job_number} {$description->position}", $description);
            $description->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $position = HrRules::text(preg_replace('/\s+/', ' ', (string) ($data['position'] ?? '')), 150) ?? throw new BusinessRuleException('Tulis nama jabatan.');
        $unitId = (int) ($data['sim_service_unit_id'] ?? 0);

        if ($unitId > 0 && ! SimServiceUnit::query()->whereKey($unitId)->exists()) {
            throw new BusinessRuleException('Unit jabatan tidak ditemukan.');
        }

        $attributes = [
            'position' => $position,
            'sim_service_unit_id' => $unitId > 0 ? $unitId : null,
            'purpose' => HrRules::text($data['purpose'] ?? null, 2000) ?? throw new BusinessRuleException('Tulis tujuan jabatan.'),
        ];

        foreach (SimJobDescription::SECTIONS as $key => $label) {
            $attributes[$key] = HrRules::items($data[$key] ?? null, mb_strtolower($label));
        }

        $attributes['effective_from'] = HrRules::date($data['effective_from'] ?? null, 'tanggal berlaku');

        return $attributes;
    }
}

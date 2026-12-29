<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\TrainingKind;
use App\Enums\TrainingNeedSource;
use App\Enums\TrainingResult;
use App\Enums\TrainingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimTraining;
use App\Simulation\Hr\TrainingNeed;
use App\Simulation\Hr\TrainingNeeds;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM menyusun kegiatan pelatihan (PLT-) sebagai draf (rancangan 19 C, tafsiran bawaan 2): judul,
 * jenis, penyelenggara fiktif, tanggal, jam pelajaran (JPL), sertifikat yang dihasilkan (boleh kosong), biaya
 * (keterangan), dan peserta. Asal kebutuhan peserta dicocokkan otomatis dengan daftar kebutuhan pelatihan;
 * peserta di luar daftar wajib beralasan.
 */
class SaveTraining
{
    /** Kegiatan yang sudah berlangsung boleh dicatat sampai sekian hari ke belakang. */
    public const MAX_DAYS_BACK = 60;

    public const MAX_DURATION_DAYS = 30;

    public const MAX_PARTICIPANTS = 40;

    public function __construct(private SimContext $sim, private TrainingNeeds $needs) {}

    /**
     * @param  array<string, mixed>  $data  title, kind, organizer, starts_on, ends_on, hours, certificate_name,
     *                                      certificate_valid_years, cost, notes, participants (list of {employee, note})
     */
    public function handle(array $data, ?SimTraining $training = null): SimTraining
    {
        $this->sim->authorize(SimAbility::ManageTraining);
        if ($training !== null) {
            $this->sim->assertInWorkspace($training);
        }

        $title = HrRules::text($data['title'] ?? null, 255) ?? throw new BusinessRuleException('Tulis judul pelatihan.');
        $kind = TrainingKind::tryFrom((string) ($data['kind'] ?? '')) ?? throw new BusinessRuleException('Pilih jenis pelatihan (internal atau eksternal).');
        $organizer = HrRules::text($data['organizer'] ?? null, 150) ?? throw new BusinessRuleException('Tulis penyelenggara pelatihan.');
        $start = HrRules::date($data['starts_on'] ?? null, 'tanggal mulai pelatihan');
        $end = HrRules::date($data['ends_on'] ?? null, 'tanggal selesai pelatihan');
        $today = CarbonImmutable::today();

        if ($end->lt($start)) {
            throw new BusinessRuleException('Tanggal selesai pelatihan tidak boleh sebelum tanggal mulai.');
        }

        if ($start->diffInDays($end) + 1 > self::MAX_DURATION_DAYS) {
            throw new BusinessRuleException('Satu kegiatan pelatihan paling lama '.self::MAX_DURATION_DAYS.' hari.');
        }

        if ($start->lt($today->subDays(self::MAX_DAYS_BACK)) || $start->gt($today->addYear())) {
            throw new BusinessRuleException('Tanggal mulai pelatihan paling cepat '.self::MAX_DAYS_BACK.' hari lalu dan paling lambat setahun ke depan.');
        }

        $hours = HrRules::number($data['hours'] ?? null, 'Jam pelajaran (JPL)', 0.5, 200);
        if (fmod($hours * 2, 1.0) !== 0.0) {
            throw new BusinessRuleException('Jam pelajaran dibulatkan ke 0,5 jam.');
        }

        $certificate = HrRules::text($data['certificate_name'] ?? null, 150);
        $years = $certificate === null ? null : HrRules::wholeNumber($data['certificate_valid_years'] ?? null, 'Masa berlaku sertifikat (tahun)', 1, 10);
        $cost = HrRules::isBlank($data['cost'] ?? null) ? null : HrRules::number($data['cost'], 'Biaya pelatihan', 0, 1_000_000_000);
        $participants = $this->participants((array) ($data['participants'] ?? []), $title, $certificate);

        $attributes = [
            'title' => $title,
            'kind' => $kind,
            'organizer' => $organizer,
            'starts_on' => $start->toDateString(),
            'ends_on' => $end->toDateString(),
            'hours' => $hours,
            'certificate_name' => $certificate,
            'certificate_valid_years' => $years,
            'cost' => $cost,
            'notes' => HrRules::text($data['notes'] ?? null),
        ];

        return DB::transaction(function () use ($training, $attributes, $participants): SimTraining {
            if ($training === null) {
                $training = SimTraining::query()->create([
                    ...$attributes,
                    'training_number' => $this->sim->numbers->hrNumber($this->sim->workspace(), 'PLT'),
                    'status' => TrainingStatus::Draft,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ]);
                $event = 'training_created';
                $verb = 'Menyusun';
            } else {
                $training = SimTraining::query()->lockForUpdate()->findOrFail($training->id);

                if (! $training->isDraft()) {
                    throw new BusinessRuleException("Pelatihan {$training->training_number} sudah {$training->status->label()}; tidak bisa diubah.");
                }

                $training->update($attributes);
                $training->participants()->delete();
                $event = 'training_updated';
                $verb = 'Mengubah draf';
            }

            foreach ($participants as $row) {
                $training->participants()->create([...$row, 'result' => TrainingResult::Pending]);
            }

            $this->sim->activity->log($event, "{$verb} pelatihan {$training->training_number} {$training->title} (".count($participants).' peserta, '.angka($training->hours, 1).' JPL)',
                $training, ['participants' => count($participants)]);

            return $training;
        });
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return list<array{sim_employee_id: int, need_source: TrainingNeedSource, note: ?string}>
     */
    private function participants(array $rows, string $title, ?string $certificate): array
    {
        $needs = $this->needs->all($this->sim->workspace());
        $result = [];

        foreach ($rows as $row) {
            $id = (int) (is_array($row) ? ($row['employee'] ?? 0) : $row);
            if ($id === 0) {
                continue;
            }

            if (isset($result[$id])) {
                throw new BusinessRuleException('Seorang pegawai hanya bisa dicatat sekali sebagai peserta.');
            }

            $employee = SimEmployee::query()->find($id) ?? throw new BusinessRuleException('Peserta pelatihan tidak ditemukan.');
            if (! $employee->is_active) {
                throw new BusinessRuleException("{$employee->name} berstatus tidak aktif.");
            }

            $need = $needs->first(fn (TrainingNeed $n) => $n->employee->id === $employee->id && $n->matches($title, $certificate));
            $note = HrRules::text(is_array($row) ? ($row['note'] ?? null) : null);

            if ($need === null && ($note === null || mb_strlen($note) < 5)) {
                throw new BusinessRuleException("{$employee->name} tidak ada di daftar kebutuhan pelatihan untuk kegiatan ini. Tulis alasan ia ikut (minimal 5 karakter).");
            }

            $result[$id] = ['sim_employee_id' => $id, 'need_source' => $need?->source ?? TrainingNeedSource::Other, 'note' => $note];
        }

        if ($result === []) {
            throw new BusinessRuleException('Pilih paling sedikit satu peserta pelatihan.');
        }

        if (count($result) > self::MAX_PARTICIPANTS) {
            throw new BusinessRuleException('Satu kegiatan pelatihan paling banyak '.self::MAX_PARTICIPANTS.' peserta.');
        }

        return array_values($result);
    }
}

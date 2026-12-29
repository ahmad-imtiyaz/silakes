<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\DecideTraining;
use App\Actions\Simulation\Hr\RecordTrainingResults;
use App\Actions\Simulation\Hr\SaveTraining;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Enums\TrainingKind;
use App\Enums\TrainingResult;
use App\Enums\TrainingStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimTraining;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\TrainingNeed;
use App\Simulation\Hr\TrainingNeeds;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Satu kegiatan pelatihan (PLT-): formulir draf dengan peserta (dari daftar kebutuhan atau pegawai lain
 * beralasan), ajukan → Pimpinan menyetujui/menolak, catat hasil per peserta setelah pelatihan selesai
 * (lulus → jam pelatihan + sertifikat terverifikasi di register dokumen), atau batalkan. Rancangan 19 C.
 */
class TrainingShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public ?int $trainingId = null;

    public string $title = '';

    public string $kind = 'internal';

    public string $organizer = '';

    public string $startsOn = '';

    public string $endsOn = '';

    public string $hours = '';

    public string $certificateName = '';

    public string $certificateYears = '';

    public string $cost = '';

    public string $notes = '';

    /** @var list<array{employee: string, note: string}> */
    public array $participants = [];

    public string $newParticipant = '';

    /** @var array<int|string, array{result: string, note: string}> */
    public array $results = [];

    public string $decisionNote = '';

    /** Kompetensi asal (tombol "Susun pelatihan dari kebutuhan"). */
    #[Url(as: 'kompetensi')]
    public string $fromTopic = '';

    public function mount(SimWorkspace $workspace, ?int $training = null): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenDevelopment(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        if ($training !== null) {
            $this->trainingId = SimTraining::query()->findOrFail($training)->id;
            $this->fillFromTraining();

            return;
        }

        abort_unless(HrAccess::allows(SimAbility::ManageTraining), 403, 'Kegiatan pelatihan disusun oleh Bagian SDM.');
        $this->startsOn = now()->toDateString();
        $this->endsOn = now()->toDateString();
        $this->organizer = 'Diklat RSU Sehat Bersama (fiktif)';

        $topic = trim($this->fromTopic);
        if ($topic !== '') {
            $this->title = "Pelatihan {$topic} (simulasi)";
            $this->certificateName = "Sertifikat {$topic}";
            $this->participants = app(TrainingNeeds::class)->all($workspace)
                ->filter(fn (TrainingNeed $need) => $need->plannedTraining === null && mb_strtolower($need->topic) === mb_strtolower($topic))
                ->unique(fn (TrainingNeed $need) => $need->employee->id)
                ->map(fn (TrainingNeed $need) => ['employee' => (string) $need->employee->id, 'note' => ''])
                ->values()->all();
        }
    }

    private function fillFromTraining(): void
    {
        $training = $this->training();
        $this->title = $training->title;
        $this->kind = $training->kind->value;
        $this->organizer = $training->organizer;
        $this->startsOn = $training->starts_on->toDateString();
        $this->endsOn = $training->ends_on->toDateString();
        $this->hours = (string) (float) $training->hours;
        $this->certificateName = (string) $training->certificate_name;
        $this->certificateYears = (string) ($training->certificate_valid_years ?? '');
        $this->cost = $training->cost !== null ? (string) (float) $training->cost : '';
        $this->notes = (string) $training->notes;
        $this->participants = $training->participants->map(fn ($p) => ['employee' => (string) $p->sim_employee_id, 'note' => (string) $p->note])->values()->all();
        $this->results = $training->participants->mapWithKeys(fn ($p) => [$p->id => [
            'result' => $p->result === TrainingResult::Pending ? '' : $p->result->value,
            'note' => (string) $p->result_note,
        ]])->all();
    }

    public function addParticipant(): void
    {
        if (! ctype_digit($this->newParticipant)) {
            return;
        }

        if (! collect($this->participants)->contains('employee', $this->newParticipant)) {
            $this->participants[] = ['employee' => $this->newParticipant, 'note' => ''];
        }

        $this->newParticipant = '';
    }

    public function removeParticipant(int $index): void
    {
        unset($this->participants[$index]);
        $this->participants = array_values($this->participants);
    }

    /** Tambahkan semua pegawai di daftar kebutuhan yang cocok dengan judul/nama sertifikat kegiatan ini. */
    public function addMatchingNeeds(TrainingNeeds $needs): void
    {
        $chosen = collect($this->participants)->pluck('employee')->all();
        $added = 0;

        foreach ($needs->all($this->workspace) as $need) {
            $id = (string) $need->employee->id;
            if (! in_array($id, $chosen, true) && $need->matches($this->title, $this->certificateName)
                && ($need->plannedTraining === null || $need->plannedTraining->id === $this->trainingId)) {
                $this->participants[] = ['employee' => $id, 'note' => ''];
                $chosen[] = $id;
                $added++;
            }
        }

        Flux::toast($added > 0 ? "{$added} pegawai dari daftar kebutuhan ditambahkan." : 'Tidak ada pegawai lain di daftar kebutuhan yang cocok dengan judul atau nama sertifikat kegiatan ini.', variant: $added > 0 ? 'success' : 'warning');
    }

    public function save(SaveTraining $save): void
    {
        $training = $this->persist($save);

        if ($training instanceof SimTraining) {
            Flux::toast("Pelatihan {$training->training_number} disimpan sebagai draf.", variant: 'success');

            if ($this->trainingId === null) {
                $this->redirectRoute('sim.hr.training', [$this->workspace, $training->id], navigate: true);
            }
        }
    }

    public function submit(SaveTraining $save, DecideTraining $decide): void
    {
        $training = $this->persist($save);

        if (! $training instanceof SimTraining) {
            return;
        }

        if ($this->attempt(fn () => $decide->submit($training)) instanceof SimTraining) {
            Flux::toast("Pelatihan {$training->training_number} diajukan ke Pimpinan.", variant: 'success');
        }

        if ($this->trainingId === null) {
            $this->redirectRoute('sim.hr.training', [$this->workspace, $training->id], navigate: true);
        }
    }

    private function persist(SaveTraining $save): ?SimTraining
    {
        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'kind' => ['required', 'string'],
            'organizer' => ['required', 'string', 'max:150'],
            'startsOn' => ['required', 'date_format:Y-m-d'],
            'endsOn' => ['required', 'date_format:Y-m-d'],
            'hours' => ['required', 'numeric', 'min:0.5', 'max:200'],
            'certificateName' => ['nullable', 'string', 'max:150'],
            'certificateYears' => [$this->certificateName !== '' ? 'required' : 'nullable', 'nullable', 'integer', 'min:1', 'max:10'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'participants.*.note' => ['nullable', 'string', 'max:500'],
        ], [], [
            'title' => 'judul pelatihan', 'kind' => 'jenis', 'organizer' => 'penyelenggara', 'startsOn' => 'tanggal mulai', 'endsOn' => 'tanggal selesai',
            'hours' => 'jam pelajaran', 'certificateName' => 'nama sertifikat', 'certificateYears' => 'masa berlaku sertifikat', 'cost' => 'biaya', 'notes' => 'catatan',
            'participants.*.note' => 'alasan peserta',
        ]);

        return $this->attempt(fn () => $save->handle([
            'title' => $this->title,
            'kind' => $this->kind,
            'organizer' => $this->organizer,
            'starts_on' => $this->startsOn,
            'ends_on' => $this->endsOn,
            'hours' => $this->hours,
            'certificate_name' => $this->certificateName,
            'certificate_valid_years' => $this->certificateYears,
            'cost' => $this->cost,
            'notes' => $this->notes,
            'participants' => $this->participants,
        ], $this->trainingId !== null ? $this->training() : null));
    }

    public function openDecision(string $modal): void
    {
        if (! in_array($modal, ['approve-training', 'reject-training', 'cancel-training'], true)) {
            return;
        }

        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal($modal)->show();
    }

    public function approve(DecideTraining $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $decide->approve($this->training(), $this->decisionNote)) instanceof SimTraining) {
            Flux::modal('approve-training')->close();
            Flux::toast('Pelatihan disetujui. Catat hasil per peserta setelah pelatihan selesai.', variant: 'success');
        }
    }

    public function reject(DecideTraining $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->training(), $this->decisionNote)) instanceof SimTraining) {
            Flux::modal('reject-training')->close();
            Flux::toast('Pelatihan ditolak.', variant: 'success');
        }
    }

    public function cancel(DecideTraining $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan pembatalan']);

        if ($this->attempt(fn () => $decide->cancel($this->training(), $this->decisionNote)) instanceof SimTraining) {
            Flux::modal('cancel-training')->close();
            Flux::toast('Pelatihan dibatalkan.', variant: 'success');
        }
    }

    public function saveResults(RecordTrainingResults $record): void
    {
        $this->validate([
            'results.*.result' => ['required', 'in:passed,failed,absent'],
            'results.*.note' => ['nullable', 'string', 'max:500'],
        ], [], ['results.*.result' => 'hasil peserta', 'results.*.note' => 'catatan hasil']);

        $training = $this->attempt(fn () => $record->handle($this->training(), $this->results));
        if ($training instanceof SimTraining) {
            $passed = $training->participants()->where('result', TrainingResult::Passed->value)->count();
            Flux::toast("Hasil pelatihan dicatat: {$passed} peserta lulus".($training->producesCertificate() ? ' dan sertifikatnya tercatat di register dokumen.' : '.'), variant: 'success');
            $this->fillFromTraining();
        }
    }

    private function training(): SimTraining
    {
        return SimTraining::query()
            ->with(['participants.employee.serviceUnit', 'participants.certificate', 'preparer:id,name', 'decider:id,name', 'completer:id,name'])
            ->findOrFail($this->trainingId);
    }

    public function render(TrainingNeeds $needs): View
    {
        $training = $this->trainingId !== null ? $this->training() : null;
        $status = $training?->status;
        $canManage = HrAccess::allows(SimAbility::ManageTraining);
        $canEdit = $canManage && ($training === null || $training->isDraft());
        $allNeeds = $needs->all($this->workspace);

        $chosenIds = collect($this->participants)->pluck('employee')->filter(fn ($id) => ctype_digit((string) $id))->map(fn ($id) => (int) $id);
        $employees = SimEmployee::query()->with('serviceUnit')->where('is_active', true)->orderBy('employee_number')->get();
        $matchFor = fn (int $employeeId): ?TrainingNeed => $allNeeds->first(fn (TrainingNeed $need) => $need->employee->id === $employeeId && $need->matches($this->title, $this->certificateName));

        return $this->simView('livewire.simulation.hr.training-show', $training ? 'Pelatihan '.$training->training_number : 'Susun pelatihan', [
            'training' => $training,
            'canEdit' => $canEdit,
            'canCancel' => $canManage && in_array($status, [TrainingStatus::Draft, TrainingStatus::Submitted, TrainingStatus::Approved], true),
            'canDecide' => HrAccess::allows(SimAbility::ApproveHrDecisions) && $status === TrainingStatus::Submitted,
            'canRecord' => $canManage && $status === TrainingStatus::Approved && ! $training->ends_on->isFuture(),
            'kinds' => TrainingKind::cases(),
            'resultOptions' => [TrainingResult::Passed, TrainingResult::Failed, TrainingResult::Absent],
            'employees' => $employees->keyBy('id'),
            'addable' => $employees->reject(fn (SimEmployee $employee) => $chosenIds->contains($employee->id)),
            'matches' => $chosenIds->mapWithKeys(fn (int $id) => [$id => $matchFor($id)])->all(),
            'matchingNeeds' => $allNeeds->filter(fn (TrainingNeed $need) => $need->matches($this->title, $this->certificateName))->count(),
            'preparerRole' => $training !== null ? SimRole::tryFrom((string) $training->preparer_sim_role)?->label() : null,
            'nextStep' => match ($status) {
                null => 'Isi judul, jenis, penyelenggara fiktif, tanggal, jam pelajaran, dan sertifikat yang dihasilkan (bila ada). Peserta dari daftar kebutuhan cocok otomatis; peserta lain wajib beralasan.',
                TrainingStatus::Draft => 'Draf. Periksa peserta dan sertifikat, lalu ajukan ke Pimpinan.',
                TrainingStatus::Submitted => 'Menunggu persetujuan Pimpinan.',
                TrainingStatus::Approved => $training->ends_on->isFuture()
                    ? 'Disetujui. Hasil per peserta dicatat setelah pelatihan selesai ('.$training->ends_on->translatedFormat('d M Y').').'
                    : 'Disetujui dan pelatihan sudah selesai. Bagian SDM mencatat hasil setiap peserta: lulus, tidak lulus, atau tidak hadir.',
                TrainingStatus::Rejected => 'Ditolak Pimpinan.',
                TrainingStatus::Cancelled => 'Dibatalkan Bagian SDM.',
                TrainingStatus::Completed => $training->is_history
                    ? 'Riwayat pelatihan dari paket data (sudah selesai sebelum sesi praktik).'
                    : 'Selesai. Peserta lulus mendapat jam pelatihan'.($training->producesCertificate() ? ' dan sertifikat terverifikasi di register dokumen.' : '.'),
            },
        ]);
    }
}

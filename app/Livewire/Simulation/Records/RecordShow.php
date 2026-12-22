<?php

namespace App\Livewire\Simulation\Records;

use App\Actions\Simulation\MedicalRecords\AccessClinicalContent;
use App\Actions\Simulation\MedicalRecords\AddRecordAddendum;
use App\Actions\Simulation\MedicalRecords\AssignRecordCode;
use App\Actions\Simulation\MedicalRecords\AttachRecordFile;
use App\Actions\Simulation\MedicalRecords\CheckRecordCompleteness;
use App\Actions\Simulation\MedicalRecords\FinalizeMedicalRecord;
use App\Actions\Simulation\MedicalRecords\RemoveRecordAttachment;
use App\Actions\Simulation\MedicalRecords\RemoveRecordCode;
use App\Actions\Simulation\MedicalRecords\SaveRecordDraft;
use App\Actions\Simulation\MedicalRecords\SetPrimaryDiagnosis;
use App\Actions\Simulation\MedicalRecords\VerifyMedicalRecord;
use App\Actions\Simulation\MedicalRecords\VerifyRecordCode;
use App\Enums\MedicalRecordStatus;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimAncillaryOrder;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordAccessLog;
use App\Models\Simulation\SimRecordAttachment;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\MedicalRecordForm;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * RME satu kunjungan: formulir latihan, kode, cek kelengkapan, verifikasi, finalisasi, adendum.
 * Membuka halaman ini berarti membuka isi klinis, jadi selalu dicatat di log akses
 * (percobaan yang ditolak juga).
 *
 * @property-read SimVisit $visit
 * @property-read SimMedicalRecord|null $record
 * @property-read Collection<int, ReferenceCode> $referenceCodes
 * @property-read Collection<int, SimRecordAccessLog> $accessLogs
 * @property-read string|null $caseNote
 * @property-read Collection<int, SimAncillaryOrder> $ancillaryOrders
 */
class RecordShow extends Component
{
    use InteractsWithSimulation;
    use WithFileUploads;

    #[Locked]
    public int $visitId;

    /** Hasil cek hak akses isi klinis saat halaman dibuka (sudah dicatat di log akses). */
    #[Locked]
    public bool $clinicalAllowed = false;

    /** @var array<string, string|bool> */
    public array $form = [];

    /** @var array<string, bool> */
    public array $marks = [];

    public string $checkNotes = '';

    public string $codeId = '';

    public string $addendumReason = '';

    public string $attachmentTitle = '';

    /** @var TemporaryUploadedFile|null */
    public $attachmentFile = null;

    public function mount(SimWorkspace $workspace, int $visit, AccessClinicalContent $access): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        $this->visitId = SimVisit::query()->findOrFail($visit)->id;

        $record = $this->record;
        $this->clinicalAllowed = $record !== null
            ? $access->attempt($record)
            : $this->allows(SimAbility::ViewClinicalContent);

        $this->fillForm();
    }

    #[Computed]
    public function visit(): SimVisit
    {
        return SimVisit::query()
            ->with(['patient.recordFile', 'serviceUnit', 'doctor', 'payer', 'admission'])
            ->findOrFail($this->visitId);
    }

    #[Computed]
    public function record(): ?SimMedicalRecord
    {
        return SimMedicalRecord::query()
            ->where('sim_visit_id', $this->visitId)
            ->with([
                'codes' => fn ($q) => $q->with('referenceCode')->orderByDesc('is_primary')->orderBy('kind')->orderBy('id'),
                'completenessChecks' => fn ($q) => $q->with('checker')->latest('id'),
                'addenda' => fn ($q) => $q->with('author')->orderByDesc('version_number'),
                'attachments' => fn ($q) => $q->with('uploader')->latest('id'),
                'verifier', 'finalizer',
            ])
            ->first();
    }

    /**
     * Daftar kode latihan. Disajikan apa adanya: aplikasi tidak menyarankan kode.
     *
     * @return Collection<int, ReferenceCode>
     */
    #[Computed]
    public function referenceCodes(): Collection
    {
        return ReferenceCode::query()->orderBy('system')->orderBy('code')->get();
    }

    /**
     * @return Collection<int, SimRecordAccessLog>
     */
    #[Computed]
    public function accessLogs(): Collection
    {
        if ($this->record === null) {
            return new Collection;
        }

        return SimRecordAccessLog::query()
            ->where('sim_medical_record_id', $this->record->id)
            ->with('user')
            ->latest('accessed_at')->latest('id')
            ->limit(8)
            ->get();
    }

    /**
     * Catatan kasus dari paket data dosen untuk pasien ini (teks latihan fiktif), bila ada.
     */
    #[Computed]
    public function caseNote(): ?string
    {
        $notes = $this->workspace->datasetPayload()['case_notes'] ?? null;
        $notes = is_array($notes) ? $notes : [];

        foreach ($notes as $note) {
            if (is_array($note) && ($note['rm_number'] ?? null) === $this->visit->patient->rm_number) {
                return is_string($note['complaint'] ?? null) ? $note['complaint'] : null;
            }
        }

        return null;
    }

    public function saveDraft(SaveRecordDraft $save): void
    {
        $this->validate($this->formRules(), attributes: $this->formAttributes());

        $result = $this->attempt(fn () => $save->handle($this->visit, $this->form), 'Draf RME disimpan.');

        if ($result !== null) {
            $this->clinicalAllowed = true;
        }

        $this->refreshRecord();
    }

    public function fillFromCase(): void
    {
        if ($this->caseNote === null) {
            return;
        }

        if (trim((string) ($this->form['complaint'] ?? '')) !== '') {
            Flux::toast('Anamnesis sudah terisi. Kosongkan dulu bila ingin memakai teks dari paket kasus.', variant: 'warning');

            return;
        }

        $this->form['complaint'] = $this->caseNote;
    }

    public function openCheck(): void
    {
        $this->marks = array_fill_keys(array_keys(MedicalRecordForm::checklist($this->visit)), false);
        $this->checkNotes = '';
        Flux::modal('check')->show();
    }

    public function submitCheck(CheckRecordCompleteness $check): void
    {
        $this->validate(['checkNotes' => ['nullable', 'string', 'max:1000']], attributes: ['checkNotes' => 'catatan']);

        $record = $this->record;
        $result = $record === null ? null : $this->attempt(fn () => $check->handle($record, $this->marks, $this->checkNotes));

        if ($result !== null) {
            Flux::modal('check')->close();
            $result->is_complete
                ? Flux::toast('RME lengkap. Sekarang bisa diverifikasi.', variant: 'success')
                : Flux::toast('RME dikembalikan ke Petugas Pelayanan beserta catatannya.', variant: 'warning');
        }

        $this->refreshRecord();
    }

    public function verifyRecord(VerifyMedicalRecord $verify): void
    {
        $record = $this->record;
        if ($record !== null) {
            $this->attempt(fn () => $verify->handle($record), 'RME diverifikasi. Lanjutkan pemeriksaan kode, lalu finalisasi.');
        }
        $this->refreshRecord();
    }

    public function finalizeRecord(FinalizeMedicalRecord $finalize): void
    {
        $record = $this->record;
        if ($record !== null) {
            $this->attempt(fn () => $finalize->handle($record), 'RME final. Koreksi selanjutnya hanya lewat adendum.');
        }
        $this->refreshRecord();
    }

    public function addCode(AssignRecordCode $assign): void
    {
        $this->validate(['codeId' => ['required', 'integer']], attributes: ['codeId' => 'kode']);

        $record = $this->record;
        if ($record !== null) {
            $result = $this->attempt(fn () => $assign->handle($record, ReferenceCode::query()->findOrFail($this->codeId)), 'Kode ditambahkan dan menunggu pemeriksaan Petugas Rekam Medis.');
            if ($result !== null) {
                $this->reset('codeId');
            }
        }
        $this->refreshRecord();
    }

    public function makePrimary(int $codeId, SetPrimaryDiagnosis $set): void
    {
        $this->attempt(fn () => $set->handle(SimRecordCode::query()->findOrFail($codeId)), 'Diagnosis utama diganti.');
        $this->refreshRecord();
    }

    /**
     * Hasil penunjang kunjungan ini (teks fiktif dari paket data), ditampilkan di RME.
     *
     * @return Collection<int, SimAncillaryOrder>
     */
    #[Computed]
    public function ancillaryOrders(): Collection
    {
        return SimAncillaryOrder::query()
            ->where('sim_visit_id', $this->visitId)
            ->with(['serviceType', 'serviceUnit'])
            ->orderBy('requested_at')
            ->get();
    }

    public function saveAttachment(AttachRecordFile $attach): void
    {
        $this->resetErrorBag();
        $this->validate(
            ['attachmentTitle' => AttachRecordFile::rules()['title'], 'attachmentFile' => AttachRecordFile::rules()['file']],
            collect(AttachRecordFile::messages())->mapWithKeys(fn (string $m, string $k) => [str_replace(['title.', 'file.'], ['attachmentTitle.', 'attachmentFile.'], $k) => $m])->all(),
        );

        if ($this->record === null || ! $this->attachmentFile instanceof TemporaryUploadedFile) {
            return;
        }

        $saved = $this->attempt(fn () => $attach->handle($this->record, $this->attachmentTitle, $this->attachmentFile), 'Lampiran ditambahkan.');

        if ($saved !== null) {
            $this->reset('attachmentTitle', 'attachmentFile');
            $this->refreshRecord();
        }
    }

    public function removeAttachment(int $attachmentId, RemoveRecordAttachment $remove): void
    {
        $this->attempt(fn () => $remove->handle(SimRecordAttachment::query()->findOrFail($attachmentId)), 'Lampiran dihapus.');
        $this->refreshRecord();
    }

    public function removeCode(int $codeId, RemoveRecordCode $remove): void
    {
        $this->attempt(fn () => $remove->handle(SimRecordCode::query()->findOrFail($codeId)), 'Kode dihapus.');
        $this->refreshRecord();
    }

    public function reviewCode(int $codeId, bool $approve, VerifyRecordCode $verify): void
    {
        $this->attempt(fn () => $verify->handle(SimRecordCode::query()->findOrFail($codeId), $approve), $approve ? 'Kode diterima.' : 'Kode ditolak. Petugas Pengodean perlu menggantinya.');
        $this->refreshRecord();
    }

    public function openAddendum(): void
    {
        $this->fillForm();
        $this->addendumReason = '';
        $this->resetValidation();
        Flux::modal('addendum')->show();
    }

    public function submitAddendum(AddRecordAddendum $add): void
    {
        $this->validate(
            [...$this->formRules(), 'addendumReason' => ['required', 'string', 'max:500']],
            attributes: [...$this->formAttributes(), 'addendumReason' => 'alasan koreksi'],
        );

        $record = $this->record;
        $result = $record === null ? null : $this->attempt(fn () => $add->handle($record, $this->form, $this->addendumReason), 'Adendum disimpan. Isi lama tetap tersimpan di riwayat versi.');

        if ($result !== null) {
            Flux::modal('addendum')->close();
            $this->reset('addendumReason');
        }

        $this->refreshRecord();
        $this->fillForm();
    }

    public function render(): View
    {
        $visit = $this->visit;
        $record = $this->record;
        $status = $record?->status;
        $isDraft = $record === null || $status === MedicalRecordStatus::Draft;
        $visitStarted = in_array($visit->status, [VisitStatus::InService, VisitStatus::Done], true);

        return $this->simView('livewire.simulation.records.record-show', 'RME '.$visit->visit_number, [
            'visit' => $visit,
            'record' => $record,
            'fields' => MedicalRecordForm::textFields($visit),
            'checklist' => MedicalRecordForm::checklist($visit),
            'latestCheck' => $record?->completenessChecks->first(),
            'can' => [
                'edit' => $isDraft && $visitStarted && $this->allows(SimAbility::EditRecordDraft),
                'check' => $status === MedicalRecordStatus::Draft && $this->allows(SimAbility::VerifyRecord),
                'finalize' => $status === MedicalRecordStatus::Verified && $this->allows(SimAbility::VerifyRecord),
                'code' => $record !== null && $status !== MedicalRecordStatus::Final && $this->allows(SimAbility::CodeRecord),
                'reviewCode' => $record !== null && $status !== MedicalRecordStatus::Final && $this->allows(SimAbility::VerifyRecord),
                'addendum' => $status === MedicalRecordStatus::Final && $this->allows(SimAbility::AddAddendum),
                'attach' => $record !== null && $status !== MedicalRecordStatus::Final && ($this->allows(SimAbility::EditRecordDraft) || $this->allows(SimAbility::VerifyRecord)),
            ],
        ]);
    }

    private function fillForm(): void
    {
        $saved = $this->record->form ?? [];
        $form = [];

        foreach (array_keys(MedicalRecordForm::textFields($this->visit)) as $key) {
            $form[$key] = (string) ($saved[$key] ?? '');
        }

        // RME baru: nama pengisi diisi awal dengan dokter kunjungan (boleh diganti).
        if ($this->record === null && $form['provider_name'] === '') {
            $form['provider_name'] = (string) $this->visit->doctor?->name;
        }

        $form['signed'] = (bool) ($saved['signed'] ?? false);
        $this->form = $form;
    }

    /**
     * @return array<string, list<string>>
     */
    private function formRules(): array
    {
        $rules = ['form.signed' => ['boolean']];

        foreach (array_keys(MedicalRecordForm::textFields($this->visit)) as $key) {
            $rules['form.'.$key] = ['nullable', 'string', 'max:2000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function formAttributes(): array
    {
        $attributes = [];

        foreach (MedicalRecordForm::textFields($this->visit) as $key => $label) {
            $attributes['form.'.$key] = mb_strtolower($label);
        }

        return $attributes;
    }

    private function refreshRecord(): void
    {
        unset($this->record, $this->accessLogs);
    }
}

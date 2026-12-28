<?php

namespace App\Livewire\Simulation\Hr\Concerns;

use App\Actions\Simulation\Hr\RecordEmployeeDocument;
use App\Actions\Simulation\Hr\VerifyEmployeeDocument;
use App\Enums\EmployeeDocumentType;
use App\Enums\SimAbility;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Simulation\Hr\HrAccess;
use Flux\Flux;
use Livewire\Attributes\Locked;

/**
 * Catat dokumen pegawai lalu verifikasi atau tolak (Bagian SDM). Dipakai di Dokumen & Kompetensi
 * dan detail pegawai. Partial: livewire.simulation.hr.partials.document-forms.
 */
trait ManagesEmployeeDocuments
{
    public string $docEmployee = '';

    public string $docType = '';

    public string $docName = '';

    public string $docNumber = '';

    public string $docIssuedOn = '';

    public string $docExpiresOn = '';

    public string $docNotes = '';

    #[Locked]
    public ?int $decideDocumentId = null;

    public string $decisionNote = '';

    public function openDocumentForm(?int $employee = null, ?string $type = null): void
    {
        if (! HrAccess::allows(SimAbility::ManageEmployees)) {
            return;
        }

        $this->resetValidation();
        $this->docEmployee = $employee !== null ? (string) $employee : '';
        $this->docType = EmployeeDocumentType::tryFrom((string) $type)->value ?? '';
        $this->docName = '';
        $this->docNumber = '';
        $this->docIssuedOn = now()->toDateString();
        $this->docExpiresOn = '';
        $this->docNotes = '';

        Flux::modal('document-form')->show();
    }

    /** Catat dokumen pengganti untuk dokumen yang kedaluwarsa/segera berakhir (jenis & nama sama). */
    public function openReplacementForm(int $document): void
    {
        $model = SimEmployeeDocument::query()->findOrFail($document);
        $this->openDocumentForm($model->sim_employee_id, $model->type->value);
        $this->docName = $model->name;
    }

    public function recordDocument(RecordEmployeeDocument $record): void
    {
        $this->validate([
            'docEmployee' => ['required', 'integer'],
            'docType' => ['required', 'string'],
            'docName' => ['nullable', 'string', 'max:255'],
            'docNumber' => ['required', 'string', 'max:100'],
            'docIssuedOn' => ['required', 'date_format:Y-m-d'],
            'docExpiresOn' => ['nullable', 'date_format:Y-m-d'],
            'docNotes' => ['nullable', 'string', 'max:500'],
        ], [], [
            'docEmployee' => 'pegawai', 'docType' => 'jenis dokumen', 'docName' => 'nama dokumen', 'docNumber' => 'nomor dokumen',
            'docIssuedOn' => 'tanggal terbit', 'docExpiresOn' => 'tanggal akhir', 'docNotes' => 'catatan',
        ]);

        $employee = SimEmployee::query()->findOrFail((int) $this->docEmployee);
        $document = $this->attempt(fn () => $record->handle($employee, [
            'type' => $this->docType,
            'name' => $this->docName,
            'number' => $this->docNumber,
            'issued_on' => $this->docIssuedOn,
            'expires_on' => $this->docExpiresOn,
            'notes' => $this->docNotes,
        ]));

        if ($document instanceof SimEmployeeDocument) {
            Flux::modal('document-form')->close();
            Flux::toast("{$document->name} {$document->number} dicatat dan menunggu verifikasi.", variant: 'success');
        }
    }

    public function openVerifyDocument(int $document): void
    {
        $this->openDecision($document, 'verify-document');
    }

    public function openRejectDocument(int $document): void
    {
        $this->openDecision($document, 'reject-document');
    }

    private function openDecision(int $document, string $modal): void
    {
        if (! HrAccess::allows(SimAbility::ManageEmployees)) {
            return;
        }

        $this->resetValidation();
        $this->decideDocumentId = SimEmployeeDocument::query()->findOrFail($document)->id;
        $this->decisionNote = '';
        Flux::modal($modal)->show();
    }

    public function verifyDocument(VerifyEmployeeDocument $verify): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        $document = $this->attempt(fn () => $verify->verify($this->decidingDocument() ?? throw new \LogicException('Dokumen tidak dipilih.'), $this->decisionNote));
        if ($document instanceof SimEmployeeDocument) {
            Flux::modal('verify-document')->close();
            Flux::toast("{$document->name} {$document->number} terverifikasi.", variant: 'success');
        }
    }

    public function rejectDocument(VerifyEmployeeDocument $verify): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        $document = $this->attempt(fn () => $verify->reject($this->decidingDocument() ?? throw new \LogicException('Dokumen tidak dipilih.'), $this->decisionNote));
        if ($document instanceof SimEmployeeDocument) {
            Flux::modal('reject-document')->close();
            Flux::toast("{$document->name} {$document->number} ditolak.", variant: 'success');
        }
    }

    protected function decidingDocument(): ?SimEmployeeDocument
    {
        return $this->decideDocumentId !== null ? SimEmployeeDocument::query()->with('employee')->find($this->decideDocumentId) : null;
    }

    /**
     * Pilihan untuk formulir dokumen (hanya dimuat bila peran boleh mengubah).
     *
     * @return array<string, mixed>
     */
    protected function documentFormOptions(): array
    {
        if (! HrAccess::allows(SimAbility::ManageEmployees)) {
            return ['canManageDocuments' => false];
        }

        return [
            'canManageDocuments' => true,
            'docEmployees' => SimEmployee::query()->orderBy('employee_number')->get(['id', 'employee_number', 'name', 'profession', 'is_active']),
            'docTypes' => EmployeeDocumentType::cases(),
            'decidingDocument' => $this->decidingDocument(),
        ];
    }
}

<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\DecideCredential;
use App\Actions\Simulation\Hr\RecommendCredential;
use App\Actions\Simulation\Hr\SubmitCredential;
use App\Enums\CredentialStatus;
use App\Enums\PrivilegeRecommendation;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimCredential;
use App\Models\SimWorkspace;
use App\Simulation\Hr\Credentials;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu berkas kredensial (KRD-) atau SPK (rancangan 19 D): pemeriksaan KR-1 dokumen dan KR-2 orientasi
 * (langsung selama draf, dibekukan saat diajukan), rincian kewenangan klinis (teks fiktif paket) dengan
 * rekomendasi Kepala Unit, lalu penetapan SPK oleh Pimpinan. Berkas bisa dikembalikan atau ditolak beralasan.
 */
class CredentialShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $credentialId;

    /** @var array<int|string, array{recommendation: string, note: string}> */
    public array $items = [];

    public string $recommendationNote = '';

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace, int $credential): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenLifecycle(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        $this->credentialId = SimCredential::query()->findOrFail($credential)->id;
        $this->fillItems();
    }

    private function credential(): SimCredential
    {
        return SimCredential::query()->with([
            'employee.serviceUnit', 'employee.documents', 'employee.orientations', 'employee.credentials',
            'privileges', 'preparer:id,name', 'recommender:id,name', 'decider:id,name',
        ])->findOrFail($this->credentialId);
    }

    private function fillItems(): void
    {
        $this->items = $this->credential()->privileges->mapWithKeys(fn ($privilege) => [$privilege->id => [
            'recommendation' => $privilege->recommendation?->value ?? '',
            'note' => (string) $privilege->note,
        ]])->all();
    }

    public function submit(SubmitCredential $submit): void
    {
        if ($this->attempt(fn () => $submit->handle($this->credential())) instanceof SimCredential) {
            $this->fillItems();
            Flux::toast('Berkas diajukan. Kepala Unit memberi rekomendasi kewenangan.', variant: 'success');
        }
    }

    public function recommend(RecommendCredential $recommend): void
    {
        $this->validate([
            'items.*.recommendation' => ['required', 'in:independent,supervised,not_granted'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'recommendationNote' => ['nullable', 'string', 'max:1000'],
        ], [], ['items.*.recommendation' => 'rekomendasi kewenangan', 'items.*.note' => 'catatan kewenangan', 'recommendationNote' => 'catatan rekomendasi']);

        if ($this->attempt(fn () => $recommend->recommend($this->credential(), $this->items, $this->recommendationNote)) instanceof SimCredential) {
            Flux::toast('Rekomendasi kewenangan disimpan. Pimpinan menetapkan SPK.', variant: 'success');
        }
    }

    public function openDecision(string $modal): void
    {
        if (! in_array($modal, ['return-credential', 'establish-credential', 'reject-credential'], true)) {
            return;
        }

        $this->resetValidation();
        $this->decisionNote = '';
        Flux::modal($modal)->show();
    }

    public function returnToHr(RecommendCredential $recommend): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan pengembalian']);

        if ($this->attempt(fn () => $recommend->returnToHr($this->credential(), $this->decisionNote)) instanceof SimCredential) {
            Flux::modal('return-credential')->close();
            Flux::toast('Berkas dikembalikan ke Bagian SDM.', variant: 'success');
        }
    }

    public function establish(DecideCredential $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:500']]);

        $credential = $this->attempt(fn () => $decide->establish($this->credential(), $this->decisionNote));
        if ($credential instanceof SimCredential) {
            Flux::modal('establish-credential')->close();
            Flux::toast("SPK {$credential->spk_number} ditetapkan, berlaku sampai ".$credential->valid_until->translatedFormat('d M Y').'.', variant: 'success');
        }
    }

    public function reject(DecideCredential $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:500']], attributes: ['decisionNote' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->credential(), $this->decisionNote)) instanceof SimCredential) {
            Flux::modal('reject-credential')->close();
            Flux::toast('Berkas kredensial ditolak.', variant: 'success');
        }
    }

    public function render(Credentials $credentials): View
    {
        $credential = $this->credential();
        $settings = HrSettings::for($this->workspace);
        $status = $credential->status;
        $editable = in_array($status, [CredentialStatus::Draft, CredentialStatus::Returned], true);

        $checks = $editable || $credential->checks === null
            ? $credentials->checks($credential->employee, $settings, now())
            : $credential->checks;

        $canManage = HrAccess::allows(SimAbility::ManageCredentials);
        $canRecommend = HrAccess::allows(SimAbility::RecommendCredentials) && $status === CredentialStatus::Submitted;
        $canDecide = HrAccess::allows(SimAbility::ApproveHrDecisions) && $status === CredentialStatus::Recommended;

        $history = $credential->employee->credentials
            ->filter(fn (SimCredential $item) => $item->hasSpk() && $item->id !== $credential->id)
            ->sortByDesc(fn (SimCredential $item) => $item->valid_from->timestamp)
            ->values();

        return $this->simView('livewire.simulation.hr.credential-show', $credential->credential_number, [
            'credential' => $credential,
            'employee' => $credential->employee,
            'checks' => $checks,
            'checksFrozen' => ! $editable && $credential->checks !== null,
            'failures' => Credentials::failures($checks),
            'history' => $history,
            'recommendations' => PrivilegeRecommendation::cases(),
            'canSubmit' => $canManage && $editable,
            'canRecommend' => $canRecommend,
            'canDecide' => $canDecide,
            'nextStep' => match ($status) {
                CredentialStatus::Draft => 'Bagian SDM memeriksa KR-1 dan KR-2 lalu mengajukan berkas ke Kepala Unit.',
                CredentialStatus::Returned => 'Berkas dikembalikan Kepala Unit. Lengkapi kekurangannya lalu ajukan ulang.',
                CredentialStatus::Submitted => 'Kepala Unit menilai setiap kewenangan klinis: mandiri, dengan supervisi, atau tidak diberikan.',
                CredentialStatus::Recommended => 'Pimpinan menetapkan Surat Penugasan Klinis (SPK) atau menolak berkas.',
                CredentialStatus::Established => 'SPK berlaku. Rekredensial disiapkan paling cepat '.$settings->reminderDays.' hari sebelum SPK berakhir.',
                CredentialStatus::Superseded => 'SPK ini sudah digantikan SPK hasil rekredensial.',
                CredentialStatus::Rejected => 'Berkas ditolak. Bagian SDM dapat menyiapkan berkas baru dari menu Kredensial.',
            },
        ]);
    }
}

<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Ledger\DecideJournal;
use App\Actions\Simulation\Ledger\DeleteGeneralJournal;
use App\Actions\Simulation\Ledger\DeleteJournalProposals;
use App\Actions\Simulation\Ledger\PostJournals;
use App\Actions\Simulation\Ledger\RequestJournalReversal;
use App\Actions\Simulation\Ledger\SubmitGeneralJournal;
use App\Enums\JournalKind;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimJournal;
use App\Models\SimWorkspace;
use App\Simulation\Ledger\JournalSourceLinks;
use App\Simulation\Ledger\Ledger;
use App\Simulation\Ledger\LedgerAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu jurnal: baris debit-kredit, dokumen asal, jejak penyusun/penyetuju/pemosting, jurnal balik.
 * Tindakan menyesuaikan jenis & status: posting usulan, ajukan draf jurnal umum, setujui/tolak, minta jurnal balik.
 */
class JournalShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $journalId;

    public string $reason = '';

    public string $reversalDate = '';

    public function mount(SimWorkspace $workspace, int $journal): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LedgerAccess::canOpen(), 403, 'Halaman ini untuk Bagian Keuangan dan Pemberi Persetujuan (U-05B).');
        $this->journalId = SimJournal::query()->findOrFail($journal)->id;
    }

    public function post(PostJournals $post): void
    {
        $posted = $this->attempt(fn () => $post->handle([$this->journalId]));

        if (is_array($posted) && $posted !== []) {
            Flux::toast("Diposting sebagai {$posted[0]->journal_number}.", variant: 'success');
        }
    }

    public function deleteProposal(DeleteJournalProposals $delete): void
    {
        if (is_int($this->attempt(fn () => $delete->handle([$this->journalId])))) {
            Flux::toast('Usulan dihapus. Dokumennya kembali ke daftar belum dijurnal.', variant: 'success');
            $this->redirectRoute('sim.finance.journals', [$this->workspace, 'tab' => 'belum'], navigate: true);
        }
    }

    public function submit(SubmitGeneralJournal $submit): void
    {
        $journal = $this->attempt(fn () => $submit->handle($this->journal()));

        if ($journal instanceof SimJournal) {
            Flux::toast("Jurnal umum {$journal->journal_number} diajukan ke Pemberi Persetujuan.", variant: 'success');
        }
    }

    public function deleteDraft(DeleteGeneralJournal $delete): void
    {
        $deleted = $this->attempt(function () use ($delete): bool {
            $delete->handle($this->journal());

            return true;
        });

        if ($deleted === true) {
            Flux::toast('Draf jurnal umum dihapus.', variant: 'success');
            $this->redirectRoute('sim.finance.journals', [$this->workspace, 'tab' => 'umum'], navigate: true);
        }
    }

    public function openDialog(string $name): void
    {
        $this->resetValidation();
        $this->reason = '';
        $this->reversalDate = now()->toDateString();
        Flux::modal($name)->show();
    }

    public function approve(DecideJournal $decide): void
    {
        $this->validate(['reason' => ['nullable', 'string', 'max:500']]);

        if ($this->attempt(fn () => $decide->approve($this->journal(), $this->reason)) instanceof SimJournal) {
            Flux::modal('approve-journal')->close();
            Flux::toast('Jurnal disetujui dan langsung terposting ke buku besar.', variant: 'success');
        }
    }

    public function reject(DecideJournal $decide): void
    {
        $this->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], attributes: ['reason' => 'alasan penolakan']);

        if ($this->attempt(fn () => $decide->reject($this->journal(), $this->reason)) instanceof SimJournal) {
            Flux::modal('reject-journal')->close();
            Flux::toast('Jurnal ditolak dan dikembalikan ke Bagian Keuangan.', variant: 'success');
        }
    }

    public function requestReversal(RequestJournalReversal $request): void
    {
        $this->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'reversalDate' => ['required', 'date_format:Y-m-d'],
        ], attributes: ['reason' => 'alasan jurnal balik', 'reversalDate' => 'tanggal jurnal balik']);

        $reversal = $this->attempt(fn () => $request->handle($this->journal(), $this->reason, $this->reversalDate));

        if ($reversal instanceof SimJournal) {
            Flux::modal('reverse-journal')->close();
            Flux::toast("Jurnal balik {$reversal->journal_number} diajukan ke Pemberi Persetujuan.", variant: 'success');
            $this->redirectRoute('sim.finance.journal', [$this->workspace, $reversal->id], navigate: true);
        }
    }

    private function journal(): SimJournal
    {
        return SimJournal::query()->with([
            'lines.account', 'lines.costCenter', 'reverses', 'reversal',
            'preparer:id,name', 'decider:id,name', 'poster:id,name',
        ])->findOrFail($this->journalId);
    }

    public function render(): View
    {
        $journal = $this->journal();
        $canManage = LedgerAccess::allows(SimAbility::ManageJournals);
        $status = $journal->status;
        $isGeneral = $journal->kind === JournalKind::General;
        $pendingReversal = SimJournal::query()->where('reverses_journal_id', $journal->id)->where('status', JournalStatus::Submitted->value)->first();

        return $this->simView('livewire.simulation.finance.journal-show', $journal->journal_number ?? $journal->label(), [
            'journal' => $journal,
            'sourceLink' => JournalSourceLinks::for($this->workspace, [$journal])[JournalSourceLinks::key($journal) ?? ''] ?? null,
            'reversedBy' => SimJournal::query()->where('reverses_journal_id', $journal->id)->where('status', JournalStatus::Posted->value)->first(),
            'pendingReversal' => $pendingReversal,
            'canPost' => $canManage && $status === JournalStatus::Proposed,
            'canEdit' => $canManage && $isGeneral && $status === JournalStatus::Draft,
            'canDecide' => LedgerAccess::allows(SimAbility::ApproveJournals) && $journal->kind->needsApproval() && $status === JournalStatus::Submitted,
            'canReverse' => $canManage && Ledger::reversible($journal) && $pendingReversal === null,
            'roles' => [
                'preparer' => SimRole::tryFrom((string) $journal->preparer_sim_role)?->label(),
                'decider' => SimRole::tryFrom((string) $journal->decider_sim_role)?->label(),
                'poster' => SimRole::tryFrom((string) $journal->poster_sim_role)?->label(),
            ],
            'nextStep' => match (true) {
                $status === JournalStatus::Proposed => 'Usulan dari dokumen sumber. Periksa akun, pusat biaya, dan jumlahnya, lalu posting. Bila salah, hapus usulan dan perbaiki pemetaan akun.',
                $status === JournalStatus::Draft => 'Draf jurnal umum. Lengkapi barisnya sampai seimbang, lalu ajukan ke Pemberi Persetujuan.',
                $status === JournalStatus::Submitted => 'Menunggu keputusan Pemberi Persetujuan. Disetujui = langsung terposting.',
                $status === JournalStatus::Rejected => 'Ditolak. Susun jurnal umum baru bila transaksinya tetap perlu dicatat.',
                $journal->reversed_at !== null => 'Terposting, lalu dibalik dengan jurnal balik. Pengaruhnya pada saldo sudah dinolkan.',
                $journal->kind === JournalKind::Opening => 'Jurnal saldo awal dari paket data. Menjadi saldo awal buku besar dan tidak bisa dibalik.',
                default => 'Terposting di buku besar. Jurnal terposting tidak bisa diubah; bila salah, ajukan jurnal balik.',
            },
        ]);
    }
}

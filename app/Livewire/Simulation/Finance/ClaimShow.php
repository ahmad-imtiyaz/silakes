<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Claims\DeleteClaimDraft;
use App\Actions\Simulation\Claims\RecordClaimPayment;
use App\Actions\Simulation\Claims\SaveClaimDraft;
use App\Actions\Simulation\Claims\SubmitClaim;
use App\Actions\Simulation\Claims\TransferClaimItemToPatient;
use App\Enums\ClaimResult;
use App\Enums\ClaimStatus;
use App\Enums\JournalSourceType;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimJournal;
use App\Models\SimWorkspace;
use App\Simulation\Claims\ClaimAccess;
use App\Simulation\Claims\ClaimReadiness;
use App\Simulation\Claims\ClaimVerification;
use App\Simulation\Claims\ClaimVerifier;
use App\Simulation\Claims\ReadyClaimVisit;
use App\Simulation\Ledger\LedgerAccess;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Satu berkas klaim KLM-. Draf: pilih kunjungan (pratinjau VK-1–VK-5), simpan, ajukan, atau hapus. Sesudah diajukan:
 * hasil verifikasi tiruan per kunjungan, catat pembayaran (BKM-), tindak lanjut pending (berkas susulan) dan tidak
 * layak (dialihkan ke tanggungan pasien oleh Pemberi Persetujuan).
 */
class ClaimShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public int $claimId;

    /** @var list<string> */
    public array $selected = [];

    public string $notes = '';

    public string $paidOn = '';

    #[Locked]
    public ?int $transferItemId = null;

    public string $transferNote = '';

    public function mount(SimWorkspace $workspace, int $claim): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(ClaimAccess::canOpen(), 403, 'Halaman ini untuk Bagian Keuangan, Pemberi Persetujuan, dan Pimpinan (U-05B).');

        $record = SimClaim::query()->with('items')->findOrFail($claim);
        $this->claimId = $record->id;
        $this->selected = $record->items->pluck('sim_visit_id')->map(fn ($id) => (string) $id)->all();
        $this->notes = (string) $record->notes;
    }

    public function saveDraft(SaveClaimDraft $save): void
    {
        $this->validate(['notes' => ['nullable', 'string', 'max:500']], attributes: ['notes' => 'catatan']);

        $this->attempt(fn () => $save->handle(['visit_ids' => $this->selected, 'notes' => $this->notes], $this->claim()), 'Daftar kunjungan berkas klaim disimpan.');
    }

    public function submit(SaveClaimDraft $save, SubmitClaim $submit): void
    {
        $claim = $this->attempt(function () use ($save, $submit) {
            $draft = $save->handle(['visit_ids' => $this->selected, 'notes' => $this->notes], $this->claim());

            return $submit->handle($draft);
        });

        if ($claim instanceof SimClaim) {
            $claim->load('items');
            $counts = $claim->items->countBy(fn (SimClaimItem $item) => $item->result?->value);
            Flux::toast("Berkas {$claim->claim_number} diverifikasi (tiruan): ".($counts['eligible'] ?? 0).' layak, '.($counts['pending'] ?? 0).' pending, '.($counts['rejected'] ?? 0).' tidak layak.', variant: 'success');
        }
    }

    public function deleteDraft(DeleteClaimDraft $delete): void
    {
        $claim = $this->claim();
        $done = $this->attempt(function () use ($delete, $claim) {
            $delete->handle($claim);

            return true;
        });

        if ($done === true) {
            Flux::toast("Draf berkas klaim {$claim->claim_number} dihapus. Kunjungannya kembali siap diklaim.", variant: 'success');
            $this->redirectRoute('sim.finance.claims', [$this->workspace, 'tab' => 'berkas'], navigate: true);
        }
    }

    public function openPayment(): void
    {
        $this->resetValidation();
        $this->paidOn = now()->toDateString();
        Flux::modal('claim-payment')->show();
    }

    public function recordPayment(RecordClaimPayment $record): void
    {
        $this->validate(['paidOn' => ['required', 'date']], attributes: ['paidOn' => 'tanggal terima']);

        $claim = $this->attempt(fn () => $record->handle($this->claim(), $this->paidOn));

        if ($claim instanceof SimClaim) {
            Flux::modal('claim-payment')->close();
            Flux::toast("Pembayaran klaim dicatat dengan bukti kas masuk {$claim->receipt_number}: ".rupiah((float) $claim->approved_amount).'.', variant: 'success');
        }
    }

    public function openTransfer(int $itemId): void
    {
        $item = SimClaimItem::query()->where('sim_claim_id', $this->claimId)->find($itemId);
        if ($item === null) {
            return;
        }

        $this->resetValidation();
        $this->transferItemId = $item->id;
        $this->transferNote = '';
        Flux::modal('claim-transfer')->show();
    }

    public function transfer(TransferClaimItemToPatient $transfer): void
    {
        $this->validate(['transferNote' => ['nullable', 'string', 'max:500']], attributes: ['transferNote' => 'catatan']);
        $item = SimClaimItem::query()->where('sim_claim_id', $this->claimId)->findOrFail((int) $this->transferItemId);

        if ($this->attempt(fn () => $transfer->handle($item, $this->transferNote)) instanceof SimClaimItem) {
            Flux::modal('claim-transfer')->close();
            Flux::toast('Kunjungan dialihkan ke tanggungan pasien. Sisa tagihannya kini menjadi piutang pasien di Tagihan & Kasir.', variant: 'success');
        }
    }

    private function claim(): SimClaim
    {
        return SimClaim::query()->with(['payer', 'preparer:id,name'])->findOrFail($this->claimId);
    }

    /**
     * Pratinjau draf: kunjungan siap diklaim untuk berkas ini, masing-masing dengan pemeriksaan VK-1–VK-5 tiruan.
     *
     * @return Collection<int, array{ready: ReadyClaimVisit, check: ClaimVerification}>
     */
    private function draftRows(SimClaim $claim, ClaimReadiness $readiness, ClaimVerifier $verifier): Collection
    {
        return $readiness->ready($claim->payer, $claim->service_month->toImmutable(), $claim->kind, $claim)
            ->map(fn (ReadyClaimVisit $ready) => [
                'ready' => $ready,
                'check' => $verifier->verify($this->workspace, $claim, $ready->visit, $ready->guarantorShare),
            ])
            ->values();
    }

    public static function nextStep(SimClaim $claim, int $followUps): string
    {
        return match ($claim->status) {
            ClaimStatus::Draft => 'Draf: centang kunjungan yang diklaim dan periksa pratinjau VK-1–VK-5. Kunjungan yang gagal VK-3/VK-4/VK-5 akan pending; sebaiknya dibereskan dulu. Lalu ajukan ke verifikator tiruan.',
            ClaimStatus::Verified => (float) $claim->approved_amount > 0
                ? 'Sudah diverifikasi. Saat penjamin membayar, Bagian Keuangan mencatat pembayaran klaim (bukti kas masuk BKM-) sebesar jumlah disetujui.'
                : 'Sudah diverifikasi, tetapi tidak ada kunjungan layak. Tindak lanjuti kunjungan pending/tidak layak.',
            ClaimStatus::Paid => $followUps > 0
                ? "Pembayaran sudah dicatat. Masih ada {$followUps} kunjungan yang perlu tindak lanjut (pending → berkas susulan, tidak layak → dialihkan ke pasien)."
                : 'Pembayaran sudah dicatat.',
            ClaimStatus::Closed => 'Selesai: pembayaran dicatat dan semua kunjungan sudah ditindaklanjuti. Jurnalnya diusulkan di menu Jurnal.',
        };
    }

    public function render(ClaimReadiness $readiness, ClaimVerifier $verifier): View
    {
        $claim = $this->claim();
        $items = $claim->items()->with(['visit.patient', 'visit.serviceUnit', 'bill', 'tariff', 'followUpClaim'])->get()
            ->sortBy(fn (SimClaimItem $item) => $item->visit?->visit_number)->values();
        $canManage = ClaimAccess::allows(SimAbility::ManageClaims);
        $followUps = $items->filter(fn (SimClaimItem $item) => $item->needsFollowUp())->count();
        $draftRows = $claim->isDraft() ? $this->draftRows($claim, $readiness, $verifier) : collect();

        return $this->simView('livewire.simulation.finance.claim-show', 'Berkas Klaim '.$claim->claim_number, [
            'claim' => $claim,
            'items' => $items,
            'draftRows' => $draftRows,
            'selectedTotal' => round((float) $draftRows->filter(fn (array $row) => in_array((string) $row['ready']->visit->id, $this->selected, true))
                ->sum(fn (array $row) => $row['ready']->guarantorShare), 2),
            'canManage' => $canManage,
            'canEdit' => $canManage && $claim->isDraft(),
            'canPay' => $canManage && $claim->status === ClaimStatus::Verified && $claim->receipt_number === null && (float) $claim->approved_amount > 0,
            'canTransfer' => ClaimAccess::allows(SimAbility::ApprovePaymentCorrection),
            'followUps' => $followUps,
            'counts' => [
                'eligible' => $items->where('result', ClaimResult::Eligible)->count(),
                'pending' => $items->where('result', ClaimResult::Pending)->count(),
                'rejected' => $items->where('result', ClaimResult::Rejected)->count(),
            ],
            'difference' => round((float) $items->where('result', ClaimResult::Eligible)->sum(fn (SimClaimItem $item) => (float) $item->difference), 2),
            'nextStep' => self::nextStep($claim, $followUps),
            'preparerRole' => SimRole::tryFrom((string) $claim->preparer_sim_role)?->label(),
            'transferItem' => $this->transferItemId !== null ? $items->firstWhere('id', $this->transferItemId) : null,
            'journals' => LedgerAccess::canOpen()
                ? SimJournal::query()->where('source_type', JournalSourceType::ClaimPayment->value)->where('source_id', $claim->id)
                    ->whereIn('status', [JournalStatus::Proposed->value, JournalStatus::Posted->value])->orderBy('id')->get()
                : collect(),
            'canSeeJournals' => LedgerAccess::canOpen(),
        ]);
    }
}

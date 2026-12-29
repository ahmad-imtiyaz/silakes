<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Ledger\DeleteJournalProposals;
use App\Actions\Simulation\Ledger\PostJournals;
use App\Actions\Simulation\Ledger\ProposeJournals;
use App\Enums\JournalKind;
use App\Enums\JournalSourceType;
use App\Enums\JournalStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimJournal;
use App\Models\SimWorkspace;
use App\Simulation\Ledger\AccountingPeriods;
use App\Simulation\Ledger\GeneralJournalCases;
use App\Simulation\Ledger\JournalAccounts;
use App\Simulation\Ledger\JournalSourceLinks;
use App\Simulation\Ledger\LedgerAccess;
use App\Simulation\Ledger\LedgerReports;
use App\Simulation\Ledger\PendingDocuments;
use App\Simulation\Ledger\ProposalResult;
use App\Simulation\Ledger\SourceDocument;
use App\Simulation\Ledger\SourceRegistry;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu "Jurnal" (U-05B pengembangan, rancangan 20): dokumen sumber yang belum dijurnal → usulan → posting,
 * daftar jurnal dengan saringan, serta jurnal umum & jurnal balik yang menunggu persetujuan.
 */
class JournalIndex extends Component
{
    use InteractsWithSimulation;
    use WithPagination;

    public const TABS = ['belum' => 'Belum dijurnal', 'daftar' => 'Daftar jurnal', 'umum' => 'Jurnal umum & balik'];

    #[Url(as: 'tab')]
    public string $tab = 'belum';

    #[Url(as: 'jenis')]
    public string $type = '';

    #[Url(as: 'bulan')]
    public string $month = '';

    #[Url(as: 'periode')]
    public string $period = '';

    #[Url(as: 'macam')]
    public string $kind = '';

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'cari')]
    public string $search = '';

    /** @var list<string> kunci dokumen sumber yang dicentang */
    public array $selectedDocs = [];

    /** @var list<int|string> id usulan yang dicentang */
    public array $selectedProposals = [];

    /** @var list<string> dokumen yang belum bisa diusulkan pada usulan terakhir */
    public array $problems = [];

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LedgerAccess::canOpen(), 403, 'Halaman ini untuk Bagian Keuangan dan Pemberi Persetujuan (U-05B).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'belum';
        }

        if (JournalSourceType::tryFrom($this->type) === null) {
            $this->type = '';
        }

        // Daftar jurnal dibuka pada bulan berjalan; pilihan "Semua bulan" tetap tersedia.
        if ($this->period === '' && ! request()->has('periode')) {
            $this->period = now()->format('Y-m');
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['type', 'month'], true)) {
            $this->selectedDocs = [];
            $this->resetPage('dokumen');
        }

        if (in_array($property, ['period', 'kind', 'status', 'search'], true)) {
            $this->resetPage('jurnal');
        }
    }

    public function updatedTab(): void
    {
        $this->problems = [];
    }

    public function propose(ProposeJournals $propose): void
    {
        if ($this->selectedDocs === []) {
            Flux::toast('Centang dokumen yang akan diusulkan dulu.', variant: 'warning');

            return;
        }

        $this->showProposal($this->attempt(fn () => $propose->handle(null, null, array_values($this->selectedDocs))));
    }

    public function proposeAll(ProposeJournals $propose): void
    {
        $this->showProposal($this->attempt(fn () => $propose->handle(JournalSourceType::tryFrom($this->type), $this->month !== '' ? $this->month : null)));
    }

    private function showProposal(?ProposalResult $result): void
    {
        if ($result === null) {
            return;
        }

        $this->selectedDocs = [];
        $this->problems = $result->problems;
        $this->resetPage('dokumen');

        if ($result->created !== []) {
            Flux::toast(count($result->created).' usulan jurnal dibuat. Periksa debit dan kreditnya, lalu posting.', variant: 'success');
        } elseif ($result->problems !== []) {
            Flux::toast('Belum ada usulan yang dibuat. Lihat dokumen yang perlu dibereskan dulu.', variant: 'warning');
        }
    }

    public function post(PostJournals $post): void
    {
        $this->postIds($post, array_map('intval', $this->selectedProposals));
    }

    public function postAll(PostJournals $post): void
    {
        $this->postIds($post, SimJournal::query()->where('status', JournalStatus::Proposed->value)->pluck('id')->all());
    }

    /**
     * @param  list<int>  $ids
     */
    private function postIds(PostJournals $post, array $ids): void
    {
        if ($ids === []) {
            Flux::toast('Centang usulan yang akan diposting dulu.', variant: 'warning');

            return;
        }

        $posted = $this->attempt(fn () => $post->handle($ids));

        if (is_array($posted)) {
            $this->selectedProposals = [];
            $this->resetPage('usulan');
            $numbers = array_map(fn (SimJournal $journal) => $journal->journal_number, $posted);
            Flux::toast(count($posted).' jurnal diposting ke buku besar ('.(count($numbers) > 3 ? $numbers[0].' – '.end($numbers) : implode(', ', $numbers)).').', variant: 'success');
        }
    }

    public function deleteProposals(DeleteJournalProposals $delete): void
    {
        if ($this->selectedProposals === []) {
            Flux::toast('Centang usulan yang akan dihapus dulu.', variant: 'warning');

            return;
        }

        $count = $this->attempt(fn () => $delete->handle(array_map('intval', $this->selectedProposals)));

        if (is_int($count)) {
            $this->selectedProposals = [];
            $this->resetPage('usulan');
            Flux::toast("{$count} usulan dihapus. Dokumennya kembali ke daftar belum dijurnal.", variant: 'success');
        }
    }

    public function render(SourceRegistry $sources): View
    {
        $periods = new AccountingPeriods;
        $ready = $periods->openingDate() !== null;
        $months = $ready ? $periods->months() : [];

        $data = [
            'ready' => $ready,
            'months' => collect($months)->mapWithKeys(fn (string $month) => [$month => LedgerReports::monthLabel($month)])->all(),
            'canManage' => LedgerAccess::allows(SimAbility::ManageJournals),
            'canApprove' => LedgerAccess::allows(SimAbility::ApproveJournals),
            'awaiting' => $ready ? SimJournal::query()->where('status', JournalStatus::Submitted->value)->count() : 0,
            'proposedCount' => $ready ? SimJournal::query()->where('status', JournalStatus::Proposed->value)->count() : 0,
        ];

        if ($ready && $this->tab === 'belum') {
            $data += $this->pendingData($sources, $periods);
        } elseif ($ready && $this->tab === 'daftar') {
            $data += $this->listData();
        } elseif ($ready) {
            $data += $this->generalData();
        }

        return $this->simView('livewire.simulation.finance.journal-index', 'Jurnal', $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function pendingData(SourceRegistry $sources, AccountingPeriods $periods): array
    {
        $pending = new PendingDocuments($sources, $periods);
        $all = $pending->list(JournalSourceType::tryFrom($this->type), $this->month !== '' ? $this->month : null);
        $page = $this->getPage('dokumen');
        $documents = new LengthAwarePaginator($all->forPage($page, 15)->values(), $all->count(), 15, $page, ['path' => Paginator::resolveCurrentPath(), 'pageName' => 'dokumen']);

        // Pratinjau debit-kredit hanya untuk dokumen di halaman ini (paket Data Sebulan berisi ratusan dokumen).
        $accounts = SimAccount::withTrashed()->get()->keyBy('id');
        $centers = SimCostCenter::withTrashed()->get()->keyBy('id');
        $journalAccounts = new JournalAccounts;
        $previews = [];
        foreach ($documents as $document) {
            /** @var SourceDocument $document */
            try {
                $previews[$document->key()] = ['lines' => $sources->for($document->type)->lines($document, $journalAccounts), 'error' => null];
            } catch (BusinessRuleException $exception) {
                $previews[$document->key()] = ['lines' => [], 'error' => $exception->getMessage()];
            }
        }

        $proposals = SimJournal::query()->with(['lines.account', 'lines.costCenter'])
            ->where('status', JournalStatus::Proposed->value)
            ->orderBy('journal_date')->orderBy('id')
            ->paginate(10, pageName: 'usulan');

        $byType = $all->countBy(fn (SourceDocument $document) => $document->type->value);
        $monthCounts = collect($pending->counts())->map(fn (array $types) => array_sum($types))->all();

        return [
            'documents' => $documents,
            'documentTotal' => $all->count(),
            'previews' => $previews,
            'accounts' => $accounts,
            'centers' => $centers,
            'proposals' => $proposals,
            'typeCounts' => collect(JournalSourceType::cases())->mapWithKeys(fn (JournalSourceType $type) => [$type->value => (int) ($byType[$type->value] ?? 0)])->all(),
            'monthCounts' => $monthCounts,
            'allPending' => array_sum($monthCounts),
            'sourceLinks' => JournalSourceLinks::for($this->workspace, $documents->getCollection()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function listData(): array
    {
        $search = trim($this->search);
        $journals = SimJournal::query()
            ->when($this->period !== '', fn (Builder $query) => $query->where('period', $this->period))
            ->when(JournalKind::tryFrom($this->kind), fn (Builder $query, JournalKind $kind) => $query->where('kind', $kind->value))
            ->when(JournalStatus::tryFrom($this->status), fn (Builder $query, JournalStatus $status) => $query->where('status', $status->value))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('journal_number', 'like', "%{$search}%")
                ->orWhere('source_number', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->orderByDesc('journal_date')->orderByDesc('id')
            ->paginate(25, pageName: 'jurnal');

        return [
            'journals' => $journals,
            'sourceLinks' => JournalSourceLinks::for($this->workspace, $journals->getCollection()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function generalData(): array
    {
        $journals = SimJournal::query()->with(['preparer:id,name', 'reverses:id,journal_number'])
            ->whereIn('kind', [JournalKind::General->value, JournalKind::Reversal->value])
            ->orderByRaw("case status when 'submitted' then 0 when 'draft' then 1 when 'rejected' then 2 else 3 end")
            ->orderByDesc('id')
            ->get();

        return [
            'cases' => GeneralJournalCases::for($this->workspace),
            'generalJournals' => $journals,
            'caseJournals' => SimJournal::query()->where('kind', JournalKind::General->value)->whereNotIn('status', [JournalStatus::Rejected->value])->pluck('support_note')->filter()->all(),
        ];
    }
}

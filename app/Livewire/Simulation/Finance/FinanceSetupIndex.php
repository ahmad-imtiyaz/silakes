<?php

namespace App\Livewire\Simulation\Finance;

use App\Actions\Simulation\Finance\LinkFinanceCodes;
use App\Actions\Simulation\Finance\SaveAccount;
use App\Actions\Simulation\Finance\SaveCostCenter;
use App\Actions\Simulation\Ledger\SaveJournalMapping;
use App\Enums\AccountType;
use App\Enums\BalanceSide;
use App\Enums\BedClass;
use App\Enums\CostCenterType;
use App\Enums\JournalAccountKey;
use App\Enums\ServiceCategory;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimAccount;
use App\Models\Simulation\SimCostCenter;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimJournalMapping;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimStockLocation;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceAccess;
use App\Simulation\Ledger\LedgerAccess;
use App\Simulation\TariffResolver;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Menu "Akun, Pusat Biaya & Tarif" (dokumen Bu Arum: "Catat kode akun, unit atau pusat biaya,
 * jenis layanan, komponen tarif, periode berlaku, dan riwayat perubahan"). Akun dan pusat biaya
 * bisa diubah Bagian Keuangan; tab Pemasangan menghubungkan layanan, barang, dan lokasi stok ke
 * akun & pusat biaya; tab Tarif merangkum tarif berlaku (penetapan tarif tetap di Data Induk & Tarif).
 */
class FinanceSetupIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['akun' => 'Akun', 'pusat-biaya' => 'Pusat Biaya', 'pemasangan' => 'Pemasangan', 'pemetaan' => 'Pemetaan jurnal', 'tarif' => 'Tarif'];

    #[Url(as: 'tab')]
    public string $tab = 'akun';

    // Formulir akun
    public ?int $accountId = null;

    public string $accountCode = '';

    public string $accountName = '';

    public string $accountType = '';

    public bool $accountActive = true;

    /** '' = sesuai jenis akun, atau debit/credit */
    public string $accountNormal = '';

    // Formulir pusat biaya
    public ?int $centerId = null;

    public string $centerCode = '';

    public string $centerName = '';

    public string $centerType = '';

    public string $centerUnit = '';

    public bool $centerActive = true;

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(FinanceAccess::canOpen(), 403, 'Halaman ini untuk peran keuangan (U-05B).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'akun';
        }
    }

    public function openAccount(?int $id = null): void
    {
        if (! FinanceAccess::allows(SimAbility::ManageFinanceSetup)) {
            return;
        }

        $this->resetValidation();
        $account = $id !== null ? SimAccount::query()->findOrFail($id) : null;
        $this->accountId = $account?->id;
        $this->accountCode = (string) $account?->code;
        $this->accountName = (string) $account?->name;
        $this->accountType = $account->type->value ?? AccountType::Expense->value;
        $this->accountActive = $account->is_active ?? true;
        $this->accountNormal = (string) $account?->normal_balance?->value;
        Flux::modal('account-form')->show();
    }

    public function saveAccount(SaveAccount $save): void
    {
        $this->validate([
            'accountCode' => ['required', 'string', 'max:20'],
            'accountName' => ['required', 'string', 'max:120'],
            'accountType' => ['required', Rule::enum(AccountType::class)],
            'accountNormal' => ['nullable', Rule::enum(BalanceSide::class)],
        ], attributes: ['accountCode' => 'kode akun', 'accountName' => 'nama akun', 'accountType' => 'jenis akun', 'accountNormal' => 'saldo normal']);

        $account = $this->attempt(fn () => $save->handle([
            'code' => $this->accountCode,
            'name' => $this->accountName,
            'type' => $this->accountType,
            'is_active' => $this->accountActive,
            'normal_balance' => $this->accountNormal,
        ], $this->accountId !== null ? SimAccount::query()->findOrFail($this->accountId) : null));

        if ($account instanceof SimAccount) {
            Flux::modal('account-form')->close();
            Flux::toast("Akun {$account->code} {$account->name} disimpan.", variant: 'success');
        }
    }

    public function openCenter(?int $id = null): void
    {
        if (! FinanceAccess::allows(SimAbility::ManageFinanceSetup)) {
            return;
        }

        $this->resetValidation();
        $center = $id !== null ? SimCostCenter::query()->findOrFail($id) : null;
        $this->centerId = $center?->id;
        $this->centerCode = (string) $center?->code;
        $this->centerName = (string) $center?->name;
        $this->centerType = $center->type->value ?? CostCenterType::Revenue->value;
        $this->centerUnit = (string) $center?->sim_service_unit_id;
        $this->centerActive = $center->is_active ?? true;
        Flux::modal('center-form')->show();
    }

    public function saveCenter(SaveCostCenter $save): void
    {
        $this->validate([
            'centerCode' => ['required', 'string', 'max:20'],
            'centerName' => ['required', 'string', 'max:120'],
            'centerType' => ['required', Rule::enum(CostCenterType::class)],
            'centerUnit' => ['nullable', 'integer'],
        ], attributes: ['centerCode' => 'kode pusat biaya', 'centerName' => 'nama pusat biaya', 'centerType' => 'jenis pusat biaya']);

        $center = $this->attempt(fn () => $save->handle([
            'code' => $this->centerCode,
            'name' => $this->centerName,
            'type' => $this->centerType,
            'sim_service_unit_id' => $this->centerUnit !== '' ? (int) $this->centerUnit : null,
            'is_active' => $this->centerActive,
        ], $this->centerId !== null ? SimCostCenter::query()->findOrFail($this->centerId) : null));

        if ($center instanceof SimCostCenter) {
            Flux::modal('center-form')->close();
            Flux::toast("Pusat biaya {$center->code} {$center->name} disimpan.", variant: 'success');
        }
    }

    public function linkServiceAccount(int $typeId, string $value, LinkFinanceCodes $link): void
    {
        $type = SimServiceType::query()->findOrFail($typeId);
        $this->attempt(fn () => $link->serviceType($type, $this->account($value), $type->costCenter), "Akun pendapatan {$type->name} disimpan.");
    }

    public function linkServiceCenter(int $typeId, string $value, LinkFinanceCodes $link): void
    {
        $type = SimServiceType::query()->findOrFail($typeId);
        $this->attempt(fn () => $link->serviceType($type, $type->account, $this->center($value)), "Pusat biaya {$type->name} disimpan.");
    }

    public function linkItemAccount(int $itemId, string $value, LinkFinanceCodes $link): void
    {
        $item = SimItem::query()->findOrFail($itemId);
        $this->attempt(fn () => $link->item($item, $this->account($value)), "Akun belanja {$item->name} disimpan.");
    }

    public function linkLocationCenter(int $locationId, string $value, LinkFinanceCodes $link): void
    {
        $location = SimStockLocation::query()->findOrFail($locationId);
        $this->attempt(fn () => $link->location($location, $this->center($value)), "Pusat biaya {$location->name} disimpan.");
    }

    public function saveMapping(string $key, string $value, SaveJournalMapping $save): void
    {
        $mappingKey = JournalAccountKey::tryFrom($key);

        if ($mappingKey === null || $value === '') {
            return;
        }

        $this->attempt(fn () => $save->handle($mappingKey, SimAccount::query()->findOrFail((int) $value)), "Pemetaan {$mappingKey->label()} disimpan. Berlaku untuk usulan jurnal berikutnya.");
    }

    private function account(string $value): ?SimAccount
    {
        return $value === '' ? null : SimAccount::query()->findOrFail((int) $value);
    }

    private function center(string $value): ?SimCostCenter
    {
        return $value === '' ? null : SimCostCenter::query()->findOrFail((int) $value);
    }

    public function render(TariffResolver $tariffs): View
    {
        $accounts = SimAccount::query()->withCount(['serviceTypes', 'items', 'budgetLines'])->orderBy('code')->get();
        $centers = SimCostCenter::query()->with('serviceUnit')->withCount(['serviceTypes', 'stockLocations', 'budgets'])->orderBy('code')->get();
        $serviceTypes = SimServiceType::query()->with(['account', 'costCenter'])->orderBy('category')->orderBy('code')->get();
        $self = SimPayer::query()->where('type', 'self_pay')->first();

        // Tarif umum yang berlaku hari ini (kamar: kelas 3 sebagai contoh), hanya untuk rangkuman.
        $general = [];
        foreach ($serviceTypes as $type) {
            try {
                $tariff = $tariffs->resolve($type, $self, $type->category === ServiceCategory::Room ? BedClass::Class3 : null, now());
                $general[$type->id] = (float) $tariff->amount;
            } catch (BusinessRuleException) {
                $general[$type->id] = null;
            }
        }

        return $this->simView('livewire.simulation.finance.finance-setup-index', 'Akun, Pusat Biaya & Tarif', [
            'accounts' => $accounts,
            'centers' => $centers,
            'serviceTypes' => $serviceTypes,
            'items' => $this->tab === 'pemasangan' ? SimItem::query()->with('account')->orderBy('code')->get() : collect(),
            'locations' => $this->tab === 'pemasangan' ? SimStockLocation::query()->with('costCenter')->orderBy('id')->get() : collect(),
            'units' => SimServiceUnit::query()->orderBy('code')->get(),
            'generalTariffs' => $general,
            'canManage' => FinanceAccess::allows(SimAbility::ManageFinanceSetup),
            'canManageTariffs' => FinanceAccess::allows(SimAbility::ManageTariffs),
            'canManageMapping' => LedgerAccess::allows(SimAbility::ManageJournals),
            'mappings' => $this->tab === 'pemetaan' ? SimJournalMapping::query()->with('account')->get()->keyBy(fn (SimJournalMapping $m) => $m->key->value) : collect(),
            'revenueAccounts' => $accounts->filter(fn (SimAccount $a) => $a->type === AccountType::Revenue && $a->is_active),
            'expenseAccounts' => $accounts->filter(fn (SimAccount $a) => $a->type === AccountType::Expense && $a->is_active),
            'activeCenters' => $centers->filter(fn (SimCostCenter $c) => $c->is_active),
            'selectClass' => 'h-9 w-full rounded-lg border border-line bg-white px-2 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200 disabled:bg-surface disabled:text-muted',
        ]);
    }
}

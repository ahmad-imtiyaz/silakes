<?php

namespace App\Livewire\Simulation\Logistics;

use App\Actions\Simulation\Logistics\SaveItem;
use App\Actions\Simulation\Logistics\SaveSupplier;
use App\Enums\AssetGroup;
use App\Enums\ItemCategory;
use App\Enums\SimAbility;
use App\Enums\StockLocationType;
use App\Enums\StorageCondition;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimSupplier;
use App\Models\SimWorkspace;
use App\Simulation\Logistics\LogisticsAccess;
use App\Simulation\Logistics\StockLedger;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * U-05C "Data barang dan pemasok" (dokumen Bu Arum: "Catat kode, kategori, satuan dan konversi
 * kemasan, pemasok, gudang, lokasi rak, dan batas stok minimum"; keluaran "Daftar barang dan
 * pemasok"). Barang diubah petugas gudangnya, pemasok oleh Petugas Pengadaan.
 */
class ItemIndex extends Component
{
    use InteractsWithSimulation;

    public const TABS = ['barang' => 'Barang', 'pemasok' => 'Pemasok', 'lokasi' => 'Lokasi stok'];

    #[Url(as: 'tab')]
    public string $tab = 'barang';

    #[Url(as: 'kategori')]
    public string $category = '';

    #[Url(as: 'cari')]
    public string $search = '';

    // Formulir barang
    #[Locked]
    public ?int $editingItemId = null;

    public string $itemCode = '';

    public string $itemName = '';

    public string $itemCategory = '';

    public string $itemBaseUnit = '';

    public string $itemPackageUnit = '';

    public string $itemPackageSize = '';

    public bool $itemHasExpiry = true;

    public string $itemSupplierId = '';

    public string $itemRack = '';

    public string $itemMinStock = '0';

    /** Stok maksimum (Tahap 3, dasar jumlah usulan pemesanan ulang); kosong = titik pesan ulang tidak dihitung. */
    public string $itemMaxStock = '';

    public bool $itemActive = true;

    // Tahap 3 (rancangan 18): kondisi simpan, catatan stabilitas fiktif, dan tanda barang aset.
    public string $itemStorage = 'room';

    public string $itemStabilityNote = '';

    public bool $itemIsAsset = false;

    public string $itemAssetGroup = '';

    public string $itemUsefulLife = '';

    public string $itemResidual = '';

    // Formulir pemasok
    #[Locked]
    public ?int $editingSupplierId = null;

    public string $supplierCode = '';

    public string $supplierName = '';

    public string $supplierContact = '';

    public string $supplierAddress = '';

    /** Waktu tunggu pemasok dalam hari (Tahap 3, dipakai titik pesan ulang dan tanggal janji datang). */
    public string $supplierLeadTime = '7';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(LogisticsAccess::canOpen(), 403, 'Halaman ini untuk peran logistik (U-05C).');

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'barang';
        }
    }

    public function openItem(?int $itemId = null): void
    {
        $this->resetValidation();
        $categories = LogisticsAccess::manageableCategories();

        if ($itemId === null) {
            $this->editingItemId = null;
            $this->itemCode = $this->itemName = $this->itemBaseUnit = $this->itemPackageUnit = $this->itemPackageSize = $this->itemSupplierId = $this->itemRack = '';
            $this->itemCategory = ($categories[0] ?? ItemCategory::Bmhp)->value;
            $this->itemHasExpiry = $this->itemCategory !== ItemCategory::General->value;
            $this->itemMinStock = '0';
            $this->itemMaxStock = '';
            $this->itemActive = true;
            $this->itemStorage = StorageCondition::Room->value;
            $this->itemStabilityNote = $this->itemAssetGroup = $this->itemUsefulLife = $this->itemResidual = '';
            $this->itemIsAsset = false;
        } else {
            $item = SimItem::query()->findOrFail($itemId);
            $this->editingItemId = $item->id;
            $this->itemCode = $item->code;
            $this->itemName = $item->name;
            $this->itemCategory = $item->category->value;
            $this->itemBaseUnit = $item->base_unit;
            $this->itemPackageUnit = (string) $item->package_unit;
            $this->itemPackageSize = $item->package_unit === null ? '' : (string) $item->package_size;
            $this->itemHasExpiry = $item->has_expiry;
            $this->itemSupplierId = (string) $item->default_supplier_id;
            $this->itemRack = (string) $item->rack;
            $this->itemMinStock = (string) $item->min_stock;
            $this->itemMaxStock = (string) $item->max_stock;
            $this->itemActive = $item->is_active;
            $this->itemStorage = $item->storage_condition->value;
            $this->itemStabilityNote = (string) $item->stability_note;
            $this->itemIsAsset = $item->is_asset;
            $this->itemAssetGroup = (string) $item->asset_group?->value;
            $this->itemUsefulLife = (string) $item->useful_life_months;
            $this->itemResidual = $item->residual_value === null ? '' : (string) (float) $item->residual_value;
        }

        Flux::modal('item-form')->show();
    }

    public function saveItem(SaveItem $save): void
    {
        $this->validate([
            'itemCode' => ['required', 'string', 'max:20'],
            'itemName' => ['required', 'string', 'max:150'],
            'itemCategory' => ['required', 'in:'.implode(',', ItemCategory::values())],
            'itemBaseUnit' => ['required', 'string', 'max:20'],
            'itemPackageUnit' => ['nullable', 'string', 'max:20'],
            'itemPackageSize' => ['nullable', 'required_with:itemPackageUnit', 'integer', 'min:2', 'max:100000'],
            'itemRack' => ['nullable', 'string', 'max:30'],
            'itemMinStock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'itemMaxStock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'itemStorage' => ['required', 'in:'.implode(',', StorageCondition::values())],
            'itemStabilityNote' => ['nullable', 'string', 'max:255'],
            'itemUsefulLife' => ['nullable', 'integer', 'min:12', 'max:360'],
            'itemResidual' => ['nullable', 'numeric', 'min:0'],
        ], attributes: [
            'itemStorage' => 'kondisi simpan', 'itemStabilityNote' => 'catatan stabilitas', 'itemUsefulLife' => 'umur manfaat', 'itemResidual' => 'nilai sisa',
            'itemCode' => 'kode barang', 'itemName' => 'nama barang', 'itemCategory' => 'kategori', 'itemBaseUnit' => 'satuan dasar',
            'itemPackageUnit' => 'satuan kemasan', 'itemPackageSize' => 'isi per kemasan', 'itemRack' => 'lokasi rak', 'itemMinStock' => 'stok minimum',
            'itemMaxStock' => 'stok maksimum',
        ]);

        $category = ItemCategory::from($this->itemCategory);
        $warehouse = self::warehouseFor($category);

        $item = $this->attempt(fn () => $save->handle([
            'code' => $this->itemCode,
            'name' => $this->itemName,
            'category' => $category->value,
            'base_unit' => $this->itemBaseUnit,
            'package_unit' => $this->itemPackageUnit,
            'package_size' => (int) $this->itemPackageSize,
            'has_expiry' => $this->itemHasExpiry,
            'default_supplier_id' => $this->itemSupplierId === '' ? null : (int) $this->itemSupplierId,
            'warehouse_id' => (int) $warehouse?->id,
            'rack' => $this->itemRack,
            'min_stock' => (int) $this->itemMinStock,
            'max_stock' => $this->itemMaxStock === '' ? null : (int) $this->itemMaxStock,
            'is_active' => $this->itemActive,
            'storage_condition' => $this->itemStorage,
            'stability_note' => $this->itemStabilityNote,
            'is_asset' => $this->itemIsAsset && $category === ItemCategory::General,
            'asset_group' => $this->itemAssetGroup,
            'useful_life_months' => $this->itemUsefulLife === '' ? 0 : (int) $this->itemUsefulLife,
            'residual_value' => $this->itemResidual,
        ], $this->editingItemId === null ? null : SimItem::query()->findOrFail($this->editingItemId)));

        if ($item instanceof SimItem) {
            Flux::modal('item-form')->close();
            Flux::toast("Data barang {$item->code} {$item->name} tersimpan.", variant: 'success');
        }
    }

    public function openSupplier(?int $supplierId = null): void
    {
        $this->resetValidation();
        $supplier = $supplierId === null ? null : SimSupplier::query()->findOrFail($supplierId);
        $this->editingSupplierId = $supplier?->id;
        $this->supplierCode = (string) $supplier?->code;
        $this->supplierName = (string) $supplier?->name;
        $this->supplierContact = (string) $supplier?->contact;
        $this->supplierAddress = (string) $supplier?->address;
        $this->supplierLeadTime = (string) ($supplier?->lead_time_days ?? 7);

        Flux::modal('supplier-form')->show();
    }

    public function saveSupplier(SaveSupplier $save): void
    {
        $this->validate([
            'supplierCode' => ['required', 'string', 'max:20'],
            'supplierName' => ['required', 'string', 'max:150'],
            'supplierContact' => ['nullable', 'string', 'max:100'],
            'supplierAddress' => ['nullable', 'string', 'max:200'],
            'supplierLeadTime' => ['required', 'integer', 'min:0', 'max:180'],
        ], attributes: ['supplierCode' => 'kode pemasok', 'supplierName' => 'nama pemasok', 'supplierContact' => 'kontak', 'supplierAddress' => 'alamat', 'supplierLeadTime' => 'waktu tunggu']);

        $supplier = $this->attempt(fn () => $save->handle([
            'code' => $this->supplierCode,
            'name' => $this->supplierName,
            'contact' => $this->supplierContact,
            'address' => $this->supplierAddress,
            'lead_time_days' => (int) $this->supplierLeadTime,
        ], $this->editingSupplierId === null ? null : SimSupplier::query()->findOrFail($this->editingSupplierId)));

        if ($supplier instanceof SimSupplier) {
            Flux::modal('supplier-form')->close();
            Flux::toast("Data pemasok {$supplier->code} {$supplier->name} tersimpan.", variant: 'success');
        }
    }

    /** Gudang tempat barang kategori ini disimpan (Farmasi & BMHP → Gudang Farmasi, Umum → Gudang Umum). */
    public static function warehouseFor(ItemCategory $category): ?SimStockLocation
    {
        return SimStockLocation::query()
            ->where('type', StockLocationType::Warehouse->value)
            ->where('category', $category->warehouseCategory()->value)
            ->orderBy('id')
            ->first();
    }

    public function render(StockLedger $ledger): View
    {
        $items = SimItem::query()->with(['warehouse', 'defaultSupplier'])
            ->when($this->category !== '' && ItemCategory::tryFrom($this->category), fn ($q) => $q->where('category', $this->category))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('code', 'like', "%{$this->search}%")->orWhere('name', 'like', "%{$this->search}%")))
            ->orderBy('code')
            ->get();

        $locations = SimStockLocation::query()->with('serviceUnit')->withCount(['batches' => fn ($q) => $q->where('quantity', '>', 0)])->orderBy('id')->get();
        $formCategory = ItemCategory::tryFrom($this->itemCategory);

        return $this->simView('livewire.simulation.logistics.item-index', 'Data Barang & Pemasok', [
            'items' => $items,
            'warehouseBalances' => $items->mapWithKeys(fn (SimItem $item) => [$item->id => $ledger->balance($item, $item->warehouse)]),
            'suppliers' => SimSupplier::query()->withCount('items')->orderBy('code')->get(),
            'locations' => $locations,
            'categories' => ItemCategory::cases(),
            'manageableCategories' => LogisticsAccess::manageableCategories(),
            'canManageSuppliers' => LogisticsAccess::allows(SimAbility::ManageProcurement),
            'formWarehouse' => $formCategory === null ? null : self::warehouseFor($formCategory),
            'editingItem' => $this->editingItemId === null ? null : SimItem::query()->find($this->editingItemId),
            'storageConditions' => StorageCondition::cases(),
            'assetGroups' => AssetGroup::cases(),
        ]);
    }
}

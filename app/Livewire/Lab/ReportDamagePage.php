<?php

namespace App\Livewire\Lab;

use App\Livewire\Lab\Concerns\DamageForm;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Lapor kerusakan untuk semua peran (/lapor-kerusakan): cari alat lalu laporkan, dan pantau laporan sendiri.
 */
#[Title('Lapor Kerusakan')]
class ReportDamagePage extends Component
{
    use DamageForm;
    use WithFileUploads;
    use WithPagination;

    #[Url(as: 'cari')]
    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('create', DamageReport::class);

        $code = request()->query('alat');
        if (is_string($code) && ($item = InventoryItem::query()->where('code', $code)->first())) {
            $this->search = $item->code;
        }
    }

    public function render(): View
    {
        $term = trim($this->search);

        return view('livewire.lab.report-damage-page', [
            'results' => mb_strlen($term) >= 2
                ? InventoryItem::query()->with('room')
                    ->where(fn (Builder $q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"))
                    ->orderBy('code')->limit(8)->get()
                : collect(),
            'reports' => DamageReport::query()->with('item')->where('reporter_id', auth()->id())->latest()->paginate(10),
            'damageItem' => $this->damageFormItem(),
        ]);
    }
}

<?php

namespace App\Livewire\Simulation\Hr;

use App\Enums\EmployeeDocumentType;
use App\Enums\VerificationStatus;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Hr\Concerns\ManagesEmployeeDocuments;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimServiceUnit;
use App\Models\SimWorkspace;
use App\Simulation\Hr\DocumentState;
use App\Simulation\Hr\EmployeeDocuments;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu "Dokumen & Kompetensi" (dokumen Bu Arum U-05A: "Catat verifikasi kontrak, ijazah, sertifikat,
 * STR, SIP, dan izin lainnya sesuai profesi. Beri pengingat untuk dokumen yang memiliki tanggal akhir."
 * Keluaran: "Register dokumen dan pengingat").
 */
class DocumentIndex extends Component
{
    use InteractsWithSimulation;
    use ManagesEmployeeDocuments;
    use WithPagination;

    public const FILTERS = [
        'semua' => 'Register dokumen',
        'pengingat' => 'Pengingat',
        'menunggu' => 'Menunggu verifikasi',
        'wajib' => 'Wajib belum ada',
    ];

    #[Url(as: 'saringan')]
    public string $filter = 'semua';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Url(as: 'unit')]
    public string $unit = '';

    #[Url(as: 'jenis')]
    public string $type = '';

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpen(), 403, 'Halaman ini untuk Bagian SDM dan Kepala Unit (U-05A).');

        if (! array_key_exists($this->filter, self::FILTERS)) {
            $this->filter = 'semua';
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['filter', 'search', 'unit', 'type'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Dokumen menurut saringan (register, pengingat, menunggu verifikasi) beserta keadaannya.
     * Dipakai juga oleh cetak register & daftar pengingat.
     *
     * @return array{documents: Collection<int, SimEmployeeDocument>, states: array<int, DocumentState>}
     */
    public static function documents(string $filter, int $reminderDays, string $search = '', string $unit = '', string $type = ''): array
    {
        $all = SimEmployeeDocument::query()->with(['employee.serviceUnit', 'verifier:id,name'])->get();
        $states = app(EmployeeDocuments::class)->states($all, $reminderDays);
        $term = mb_strtolower(trim($search));

        $documents = $all
            ->filter(fn (SimEmployeeDocument $document) => match ($filter) {
                'pengingat' => $document->employee->is_active && $states[$document->id]->needsAction(),
                'menunggu' => $document->verification_status === VerificationStatus::Pending,
                default => true,
            })
            ->filter(fn (SimEmployeeDocument $document) => $term === ''
                || str_contains(mb_strtolower($document->employee->name.' '.$document->employee->employee_number.' '.$document->number.' '.$document->name), $term))
            ->filter(fn (SimEmployeeDocument $document) => ! ctype_digit($unit) || $document->employee->sim_service_unit_id === (int) $unit)
            ->filter(fn (SimEmployeeDocument $document) => $type === '' || $document->type->value === $type);

        $documents = $filter === 'pengingat'
            ? $documents->sortBy(fn (SimEmployeeDocument $document) => $document->expires_on->timestamp ?? PHP_INT_MAX)
            : $documents->sortBy(fn (SimEmployeeDocument $document) => $document->employee->employee_number.'|'.$document->type->value.'|'.(9_999_999_999 - $document->issued_on->getTimestamp()));

        return ['documents' => $documents->values(), 'states' => $states];
    }

    /**
     * Pegawai aktif yang dokumen wajibnya (sesuai profesi dan hubungan kerja) belum tercatat.
     *
     * @return Collection<int, array{employee: SimEmployee, missing: non-empty-list<EmployeeDocumentType>}>
     */
    public static function missing(HrSettings $settings, string $search = '', string $unit = ''): Collection
    {
        $term = mb_strtolower(trim($search));

        return SimEmployee::query()->where('is_active', true)->with(['documents', 'serviceUnit'])
            ->when(ctype_digit($unit), fn ($q) => $q->where('sim_service_unit_id', (int) $unit))
            ->orderBy('employee_number')->get()
            ->filter(fn (SimEmployee $employee) => $term === '' || str_contains(mb_strtolower($employee->name.' '.$employee->employee_number), $term))
            ->map(fn (SimEmployee $employee) => ['employee' => $employee, 'missing' => app(EmployeeDocuments::class)->missingRequired($employee, $settings)])
            ->filter(fn (array $row) => $row['missing'] !== [])
            ->values();
    }

    public function render(): View
    {
        $settings = HrSettings::for($this->workspace);
        $all = self::documents('semua', $settings->reminderDays);
        $reminders = self::documents('pengingat', $settings->reminderDays);
        $missing = self::missing($settings);

        $rows = null;
        $missingRows = null;
        if ($this->filter === 'wajib') {
            $missingRows = self::missing($settings, $this->search, $this->unit);
        } else {
            $result = self::documents($this->filter, $settings->reminderDays, $this->search, $this->unit, $this->type);
            $page = $this->getPage();
            $rows = new LengthAwarePaginator($result['documents']->forPage($page, 20)->values(), $result['documents']->count(), 20, $page, [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]);
        }

        return $this->simView('livewire.simulation.hr.document-index', 'Dokumen & Kompetensi', [
            'filters' => self::FILTERS,
            'rows' => $rows,
            'missingRows' => $missingRows,
            'states' => $all['states'],
            'units' => SimServiceUnit::query()->whereHas('employees')->orderBy('code')->get(),
            'types' => EmployeeDocumentType::cases(),
            'settings' => $settings,
            'stats' => [
                'expired' => $reminders['documents']->filter(fn (SimEmployeeDocument $d) => $reminders['states'][$d->id] === DocumentState::Expired)->count(),
                'expiring' => $reminders['documents']->filter(fn (SimEmployeeDocument $d) => $reminders['states'][$d->id] === DocumentState::Expiring)->count(),
                'pending' => $all['documents']->where('verification_status', VerificationStatus::Pending)->count(),
                'missing' => $missing->count(),
            ],
            ...$this->documentFormOptions(),
        ]);
    }
}

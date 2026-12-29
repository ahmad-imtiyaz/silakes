<?php

namespace App\Livewire\Admin;

use App\Grading\SemesterReport;
use App\Models\AcademicTerm;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Laporan semester untuk Prodi/Fakultas (rancangan 17 bagian D): tab kedua di halaman Laporan Kepala Lab.
 * Laboran tidak mendapat halaman ini karena isinya memuat nilai.
 *
 * @property-read Collection<int, AcademicTerm> $terms
 */
#[Title('Laporan Semester')]
class SemesterReportPage extends Component
{
    #[Url(as: 'semester')]
    public string $termId = '';

    public function mount(): void
    {
        Gate::authorize('view-semester-report');

        if ($this->terms->doesntContain('id', (int) $this->termId)) {
            $this->termId = (string) ($this->terms->firstWhere('is_active', true) ?? $this->terms->first())?->id;
        }
    }

    /** @return Collection<int, AcademicTerm> */
    #[Computed]
    public function terms(): Collection
    {
        return AcademicTerm::query()->orderByDesc('starts_on')->get();
    }

    public function render(): View
    {
        $term = $this->terms->firstWhere('id', (int) $this->termId);

        return view('livewire.admin.semester-report-page', [
            'term' => $term,
            'report' => $term ? SemesterReport::for($term) : null,
        ]);
    }
}

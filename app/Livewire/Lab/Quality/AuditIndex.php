<?php

namespace App\Livewire\Lab\Quality;

use App\Actions\Lab\Quality\SaveLabAudit;
use App\Lab\Quality\LabQualityDefaults;
use App\Livewire\Lab\Quality\Concerns\RunsLabQualityActions;
use App\Models\AcademicTerm;
use App\Models\LabAudit;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Audit Kelayakan Laboratorium (Panduan Lampiran 1, Bab 9.2): daftar audit per semester + susun audit baru.
 */
#[Title('Audit Kelayakan')]
class AuditIndex extends Component
{
    use RunsLabQualityActions;

    public string $termId = '';

    public string $auditedOn = '';

    public string $auditorName = '';

    public string $scope = '';

    public function mount(): void
    {
        Gate::authorize('manage-lab-quality');
    }

    public function openForm(): void
    {
        $this->resetErrorBag();
        $this->termId = (string) AcademicTerm::query()->active()->value('id');
        $this->auditedOn = today()->toDateString();
        $this->auditorName = (string) auth()->user()?->name;
        $this->scope = 'Ruang praktik terpadu, area komputer, alat, dokumen, dan K3';
        Flux::modal('lab-audit-form')->show();
    }

    public function saveAudit(SaveLabAudit $save): void
    {
        $audit = $this->attempt(fn () => $save->handle(null, [
            'academic_term_id' => $this->termId === '' ? null : (int) $this->termId, 'audited_on' => $this->auditedOn,
            'auditor_name' => $this->auditorName, 'scope' => $this->scope,
        ], $this->actor()), null, 'a');

        if ($audit !== null) {
            $this->redirectRoute('admin.quality.audit', $audit, navigate: true);
        }
    }

    public function render(): View
    {
        $audits = LabAudit::query()->with(['term:id,name', 'items:id,lab_audit_id,aspect,status'])->latest('audited_on')->latest('id')->get();

        return view('livewire.lab.quality.audit-index', [
            'audits' => $audits,
            'terms' => AcademicTerm::query()->orderByDesc('starts_on')->get(['id', 'name']),
            'aspects' => collect(LabQualityDefaults::AUDIT_ASPECTS)->map(fn (array $a, string $k) => ['key' => $k, 'title' => $a[0], 'count' => count($a[1])])->values(),
        ]);
    }
}

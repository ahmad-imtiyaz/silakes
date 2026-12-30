<?php

namespace App\Livewire\Simulation\Quality;

use App\Actions\Simulation\Quality\SaveFmeaSheet;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimFmeaSheet;
use App\Models\SimWorkspace;
use App\Simulation\Quality\FmeaPriority;
use App\Simulation\Quality\QualityAccess;
use App\Simulation\Quality\QualityReports;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * U-04 "FMEA" (tambahan dari dokumen lama Bu Arum; bukti praktik "FMEA sebelum perubahan alur pelabelan berkas"):
 * daftar lembar FMEA + kasus latihan. Tim Mutu menyusun; peran baca lain melihat.
 */
class FmeaIndex extends Component
{
    use InteractsWithSimulation;

    /** @var array<string, string> */
    public array $sheet = [];

    public function mount(SimWorkspace $workspace): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        QualityAccess::ensure();
    }

    public function openSheet(bool $fromCase = false): void
    {
        $case = $fromCase ? (QualityReports::fmeaCases($this->workspace)['labeling'] ?? null) : null;
        $this->resetValidation();
        $this->sheet = [
            'case_key' => $case ? 'labeling' : '',
            'process' => $case['process'] ?? '',
            'scope' => $case['scope'] ?? '',
            'team' => $case['team'] ?? '',
            'steps' => $case ? implode("\n", $case['steps']) : '',
            'change_effective_on' => $case ? today()->addDays((int) $case['change_in_days'])->toDateString() : '',
        ];
        Flux::modal('fmea-sheet')->show();
    }

    public function saveSheet(SaveFmeaSheet $save): void
    {
        $sheet = $this->attempt(fn () => $save->handle(null, $this->sheet));
        if ($sheet instanceof SimFmeaSheet) {
            $this->redirectRoute('sim.quality.fmea', ['workspace' => $this->workspace, 'fmea' => $sheet->id], navigate: true);
        }
    }

    public function render(): View
    {
        $sheets = SimFmeaSheet::query()->with('modes:id,sim_fmea_sheet_id,severity,rpn,after_rpn')->orderByDesc('id')->get();

        return $this->simView('livewire.simulation.quality.fmea-index', 'FMEA', [
            'sheets' => $sheets,
            'fmeaCase' => QualityReports::fmeaCases($this->workspace)['labeling'] ?? null,
            'canManage' => QualityAccess::allows(SimAbility::ManageFmea),
            'threshold' => FmeaPriority::RPN_THRESHOLD,
            'severityThreshold' => FmeaPriority::SEVERITY_THRESHOLD,
        ]);
    }
}

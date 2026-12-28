<?php

namespace App\Livewire\Simulation\Hr\Concerns;

use App\Actions\Simulation\Hr\DecideOvertimeRequest;
use App\Actions\Simulation\Hr\SubmitOvertimeRequest;
use App\Enums\SimAbility;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimOvertimeRequest;
use App\Simulation\Hr\HrAccess;
use Flux\Flux;
use Livewire\Attributes\Locked;

/**
 * Pengajuan lembur (Pegawai, atas nama pegawai fiktif yang dipilih) dan keputusannya (Kepala Unit).
 * Saat disetujui, tarif lembur per jam pegawai dibekukan. Partial: livewire.simulation.hr.partials.overtime-forms.
 */
trait ManagesOvertimeRequests
{
    public string $otEmployee = '';

    public string $otDate = '';

    public string $otStart = '';

    public string $otEnd = '';

    public string $otReason = '';

    #[Locked]
    public ?int $decideOvertimeId = null;

    public string $otDecisionNote = '';

    public function openOvertimeForm(): void
    {
        if (! HrAccess::allows(SimAbility::RequestLeave)) {
            return;
        }

        $this->resetValidation();
        $this->otEmployee = '';
        $this->otDate = now()->toDateString();
        $this->otStart = '';
        $this->otEnd = '';
        $this->otReason = '';

        Flux::modal('overtime-form')->show();
    }

    public function submitOvertime(SubmitOvertimeRequest $submit): void
    {
        $this->validate([
            'otEmployee' => ['required', 'integer'],
            'otDate' => ['required', 'date_format:Y-m-d'],
            'otStart' => ['required', 'string'],
            'otEnd' => ['required', 'string'],
            'otReason' => ['required', 'string', 'max:500'],
        ], [], ['otEmployee' => 'pegawai', 'otDate' => 'tanggal lembur', 'otStart' => 'jam mulai', 'otEnd' => 'jam selesai', 'otReason' => 'alasan lembur']);

        $request = $this->attempt(fn () => $submit->handle([
            'employee' => (int) $this->otEmployee,
            'work_date' => $this->otDate,
            'start_time' => $this->otStart,
            'end_time' => $this->otEnd,
            'reason' => $this->otReason,
        ]));

        if ($request instanceof SimOvertimeRequest) {
            Flux::modal('overtime-form')->close();
            Flux::toast("Lembur {$request->overtime_number} (".angka($request->hours).' jam) diajukan dan menunggu persetujuan Kepala Unit.', variant: 'success');
        }
    }

    public function openApproveOvertime(int $request): void
    {
        $this->openOvertimeDecision($request, 'approve-overtime');
    }

    public function openRejectOvertime(int $request): void
    {
        $this->openOvertimeDecision($request, 'reject-overtime');
    }

    public function approveOvertime(DecideOvertimeRequest $decide): void
    {
        $request = SimOvertimeRequest::query()->findOrFail((int) $this->decideOvertimeId);
        $result = $this->attempt(fn () => $decide->approve($request, $this->otDecisionNote));

        if ($result instanceof SimOvertimeRequest) {
            Flux::modal('approve-overtime')->close();
            Flux::toast("Lembur {$result->overtime_number} disetujui: ".rupiah($result->amount).'.', variant: 'success');
        }
    }

    public function rejectOvertime(DecideOvertimeRequest $decide): void
    {
        $request = SimOvertimeRequest::query()->findOrFail((int) $this->decideOvertimeId);
        $result = $this->attempt(fn () => $decide->reject($request, $this->otDecisionNote));

        if ($result instanceof SimOvertimeRequest) {
            Flux::modal('reject-overtime')->close();
            Flux::toast("Lembur {$result->overtime_number} ditolak.", variant: 'success');
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function overtimeFormData(): array
    {
        return [
            'canRequestOvertime' => HrAccess::allows(SimAbility::RequestLeave),
            'canDecideOvertime' => HrAccess::allows(SimAbility::ApproveLeave),
            'overtimeEmployees' => HrAccess::allows(SimAbility::RequestLeave) ? SimEmployee::query()->where('is_active', true)->orderBy('employee_number')->get() : collect(),
            'decidingOvertime' => $this->decideOvertimeId !== null ? SimOvertimeRequest::query()->with('employee')->find($this->decideOvertimeId) : null,
        ];
    }

    private function openOvertimeDecision(int $request, string $modal): void
    {
        if (! HrAccess::allows(SimAbility::ApproveLeave)) {
            return;
        }

        $this->resetValidation();
        $this->decideOvertimeId = SimOvertimeRequest::query()->findOrFail($request)->id;
        $this->otDecisionNote = '';
        Flux::modal($modal)->show();
    }
}

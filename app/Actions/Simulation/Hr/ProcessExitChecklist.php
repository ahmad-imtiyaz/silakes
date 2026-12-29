<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\EmploymentEndingStatus;
use App\Enums\HrRequestStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmploymentEnding;
use App\Models\Simulation\SimOvertimeRequest;
use App\Simulation\Hr\EmploymentChanges;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\LeaveBalance;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Daftar periksa keluar dan surat keterangan kerja (rancangan 19 G):
 * - serah terima tugas (Kepala Unit) wajib menunjuk penerima di unit yang sama;
 * - penyelesaian hak (Bagian SDM) membekukan sisa cuti tahunan dan ditolak bila masih ada lembur disetujui
 *   yang belum masuk rekap lembur (teruskan ke keuangan dulu);
 * - butir lain dicentang dengan catatan opsional;
 * - surat keterangan kerja (SKK-) terbit setelah semua butir selesai.
 */
class ProcessExitChecklist
{
    public function __construct(
        private SimContext $sim,
        private LeaveBalance $leave,
        private EmploymentChanges $changes,
    ) {}

    /**
     * @param  array<string, mixed>  $data  note, handover_employee_id (butir serah terima)
     */
    public function complete(SimEmploymentEnding $ending, string $key, array $data = []): SimEmploymentEnding
    {
        $this->sim->assertInWorkspace($ending);
        $hr = HrSettings::for($this->sim->workspace());

        return DB::transaction(function () use ($ending, $key, $data, $hr): SimEmploymentEnding {
            $ending = SimEmploymentEnding::query()->with('employee')->lockForUpdate()->findOrFail($ending->id);
            $checklist = (array) $ending->checklist;
            $index = collect($checklist)->search(fn (array $item) => $item['key'] === $key);

            if ($index === false) {
                throw new BusinessRuleException('Butir daftar periksa tidak ditemukan.');
            }

            $item = $checklist[$index];
            $this->sim->authorize($item['role'] === 'unit_head' ? SimAbility::ConfirmHandover : SimAbility::ManageEmploymentChanges);

            if ($ending->status !== EmploymentEndingStatus::Established) {
                throw new BusinessRuleException("Daftar periksa dikerjakan setelah akhir masa kerja ditetapkan ({$ending->ending_number}: {$ending->status->label()}).");
            }

            if ($item['done_at'] !== null) {
                throw new BusinessRuleException("Butir \"{$item['title']}\" sudah selesai.");
            }

            $note = HrRules::text($data['note'] ?? null, 500);
            $extra = [];

            if ($key === 'handover') {
                $receiver = SimEmployee::query()->find((int) ($data['handover_employee_id'] ?? 0))
                    ?? throw new BusinessRuleException('Pilih pegawai penerima serah terima tugas.');
                $this->sim->assertInWorkspace($receiver);

                if ($receiver->id === $ending->sim_employee_id || ! $receiver->is_active || $receiver->sim_service_unit_id !== $ending->employee->sim_service_unit_id) {
                    throw new BusinessRuleException('Penerima serah terima harus pegawai aktif lain di unit yang sama.');
                }

                $extra['handover_employee_id'] = $receiver->id;
                $note = trim("Diserahkan kepada {$receiver->employee_number} {$receiver->name}. ".($note ?? ''));
            }

            if ($key === 'settlement') {
                $pending = SimOvertimeRequest::query()
                    ->where('sim_employee_id', $ending->sim_employee_id)
                    ->where('status', HrRequestStatus::Approved->value)
                    ->whereNull('sim_overtime_recap_id')
                    ->orderBy('overtime_number')
                    ->pluck('overtime_number');

                if ($pending->isNotEmpty()) {
                    throw new BusinessRuleException('Lembur disetujui '.$pending->implode(', ').' belum masuk rekap lembur. Teruskan rekap lembur bulan itu ke keuangan dulu.');
                }

                $balance = $this->leave->remaining($ending->employee, $ending->last_working_day->year, $hr);
                $extra['leave_balance_days'] = $balance;
                $note = trim("Sisa cuti tahunan {$balance} hari. ".($note ?? ''));
            }

            $checklist[$index] = array_merge($item, [
                'done_at' => now()->toDateTimeString(),
                'done_by' => auth()->id(),
                'doer_sim_role' => $this->sim->current->role()?->value,
                'note' => $note === '' ? null : $note,
            ]);

            $ending->update(['checklist' => $checklist] + $extra);
            $this->sim->activity->log('exit_checklist_done', "Menyelesaikan \"{$item['title']}\" {$ending->ending_number} {$ending->employee->employee_number} {$ending->employee->name}", $ending, [
                'item' => $key,
            ], $note === '' ? null : $note);

            return $ending;
        });
    }

    /** Semua butir selesai → surat keterangan kerja SKK- dan status selesai. */
    public function finish(SimEmploymentEnding $ending): SimEmploymentEnding
    {
        $this->sim->authorize(SimAbility::ManageEmploymentChanges);
        $this->sim->assertInWorkspace($ending);

        return DB::transaction(function () use ($ending): SimEmploymentEnding {
            $ending = SimEmploymentEnding::query()->with('employee')->lockForUpdate()->findOrFail($ending->id);

            if ($ending->status !== EmploymentEndingStatus::Established) {
                throw new BusinessRuleException("Akhir masa kerja {$ending->ending_number} belum ditetapkan atau sudah selesai ({$ending->status->label()}).");
            }

            $open = collect((array) $ending->checklist)->whereNull('done_at')->pluck('title');
            if ($open->isNotEmpty()) {
                throw new BusinessRuleException('Daftar periksa keluar belum selesai: '.$open->implode('; ').'.');
            }

            $ending->update([
                'status' => EmploymentEndingStatus::Completed,
                'certificate_number' => $this->sim->numbers->hrNumber($this->sim->workspace(), 'SKK'),
                'completed_by' => auth()->id(),
                'completed_at' => now(),
            ]);

            $this->sim->activity->log('employment_ending_completed', "Menerbitkan surat keterangan kerja {$ending->certificate_number} ({$ending->ending_number}) {$ending->employee->employee_number} {$ending->employee->name}", $ending);

            if ($ending->applied_at === null && $ending->last_working_day->lt(now()->startOfDay())) {
                $this->changes->applyEnding($ending);
            }

            return $ending->refresh();
        });
    }
}

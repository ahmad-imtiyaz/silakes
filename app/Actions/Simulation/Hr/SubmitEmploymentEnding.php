<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\EmploymentEndingKind;
use App\Enums\EmploymentEndingStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmploymentEnding;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pengajuan akhir masa kerja (rancangan 19 G): pengunduran diri diajukan Pegawai (pegawai dipilih di formulir,
 * seperti cuti), jenis lain (pensiun, kontrak berakhir, meninggal dunia, pemberhentian) dicatat Bagian SDM.
 * Pemberitahuan kurang dari batas paket (30 hari) hanya peringatan. Daftar periksa keluar disalin dari templat paket.
 */
class SubmitEmploymentEnding
{
    public const MAX_DAYS_AHEAD = 365;

    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $data  sim_employee_id, kind, last_working_day, reason
     */
    public function handle(array $data): SimEmploymentEnding
    {
        $kind = EmploymentEndingKind::tryFrom((string) ($data['kind'] ?? '')) ?? throw new BusinessRuleException('Pilih jenis akhir masa kerja.');
        $this->sim->authorize($kind === EmploymentEndingKind::Resignation ? SimAbility::SubmitResignation : SimAbility::ManageEmploymentChanges);
        $workspace = $this->sim->workspace();
        $settings = HrDevelopmentSettings::for($workspace);

        return DB::transaction(function () use ($data, $kind, $settings, $workspace): SimEmploymentEnding {
            $employee = SimEmployee::query()->lockForUpdate()->find((int) ($data['sim_employee_id'] ?? 0))
                ?? throw new BusinessRuleException('Pilih pegawai.');
            $this->sim->assertInWorkspace($employee);

            if (! $employee->is_active) {
                throw new BusinessRuleException("{$employee->name} sudah tidak aktif.");
            }

            SaveEmployeeTransfer::assertNoOtherChange($employee);

            $lastDay = HrRules::date($data['last_working_day'] ?? null, 'Hari kerja terakhir');
            $today = now()->startOfDay();

            if ($lastDay->lt($today) || $lastDay->gt($today->copy()->addDays(self::MAX_DAYS_AHEAD))) {
                throw new BusinessRuleException('Hari kerja terakhir antara hari ini dan '.self::MAX_DAYS_AHEAD.' hari ke depan.');
            }

            $reason = HrRules::reason($data['reason'] ?? null, $kind === EmploymentEndingKind::Resignation ? 'pengunduran diri' : 'akhir masa kerja');

            $ending = SimEmploymentEnding::query()->create([
                'ending_number' => $this->sim->numbers->hrNumber($workspace, 'AMK'),
                'sim_employee_id' => $employee->id,
                'kind' => $kind,
                'notified_on' => $today->toDateString(),
                'last_working_day' => $lastDay->toDateString(),
                'reason' => $reason,
                'status' => EmploymentEndingStatus::Submitted,
                'checklist' => array_map(fn (array $item) => [
                    'key' => $item['key'],
                    'title' => $item['title'],
                    'role' => $item['role'],
                    'done_at' => null,
                    'done_by' => null,
                    'doer_sim_role' => null,
                    'note' => null,
                ], $settings->exitChecklistFor($kind->value)),
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
                'submitted_at' => now(),
            ]);

            $shortNotice = $kind === EmploymentEndingKind::Resignation && $ending->noticeDays() < $settings->resignationNoticeDays;

            $this->sim->activity->log('employment_ending_submitted', "Mengajukan {$kind->label()} {$ending->ending_number} {$employee->employee_number} {$employee->name} (hari kerja terakhir "
                .$lastDay->translatedFormat('d M Y').')', $ending, [
                    'kind' => $kind->value,
                    'notice_days' => $ending->noticeDays(),
                    'short_notice' => $shortNotice,
                ], $reason);

            return $ending;
        });
    }
}

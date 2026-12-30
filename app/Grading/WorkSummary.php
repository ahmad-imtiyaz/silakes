<?php

namespace App\Grading;

use App\Models\ScenarioStep;
use App\Models\SimWorkspace;
use App\Models\StepProgress;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

/**
 * Ringkasan hasil kerja satu ruang simulasi untuk dosen yang menilai: langkah yang dicentang,
 * data yang dihasilkan sejak data awal dimuat, dan kontribusi tiap anggota dari jejak aktivitas.
 */
final class WorkSummary
{
    public function __construct(private SimWorkspace $workspace) {}

    /**
     * @return array{total: int, done: int, items: list<array{step: ScenarioStep, progress: ?StepProgress}>}
     */
    public function steps(): array
    {
        $steps = $this->workspace->session->scenario->steps()->orderBy('position')->get();
        $progress = $this->workspace->stepProgress()->with('doneBy:id,name')->get()->keyBy('scenario_step_id');

        $items = array_values($steps->map(fn (ScenarioStep $step) => ['step' => $step, 'progress' => $progress->get($step->id)])->all());

        return ['total' => $steps->count(), 'done' => $progress->filter(fn ($p, $id) => $steps->contains('id', $id))->count(), 'items' => $items];
    }

    /** Hasil kerja yang dihitung, dari peristiwa di jejak aktivitas. */
    public const OUTPUTS = [
        'patient_registered' => 'Pasien baru didaftarkan',
        'visit_registered' => 'Kunjungan baru',
        'visit_finished' => 'Kunjungan selesai dilayani',
        'patient_admitted' => 'Pasien masuk rawat inap',
        'record_finalized' => 'RME difinalisasi',
        'record_addendum_added' => 'Adendum RME',
        'bill_generated' => 'Tagihan dibuat',
        'payment_recorded' => 'Pembayaran dicatat',
        'report_finalized' => 'Laporan final (U-03/U-06)',
        'exchange_sent' => 'Data terkirim (U-03)',
        'quality_measurement_validated' => 'Pengukuran mutu divalidasi (U-04)',
        'incident_reported' => 'Insiden dilaporkan (U-04)',
        'rca_finalized' => 'RCA final (U-04)',
        'audit_reported' => 'Audit dilaporkan (U-04)',
        'fmea_finalized' => 'FMEA final (U-04)',
        'quality_action_closed' => 'Tindak lanjut ditutup efektif (U-04)',
        'job_description_approved' => 'Uraian jabatan disetujui (U-05A)',
        'workload_finalized' => 'Lembar ABK final (U-05A)',
        'leave_approved' => 'Cuti/lembur diputuskan (U-05A)',
        'overtime_recap_forwarded' => 'Rekap lembur diteruskan (U-05A)',
        'new_hire_registered' => 'Pegawai baru diterima (U-05A)',
        'orientation_completed' => 'Orientasi selesai (U-05A)',
        'training_participant_passed' => 'Peserta pelatihan lulus (U-05A)',
        'credential_established' => 'SPK ditetapkan (U-05A)',
        'performance_review_finalized' => 'Penilaian kinerja ditetapkan (U-05A)',
        'employee_transfer_established' => 'Mutasi ditetapkan (U-05A)',
        'employment_ending_established' => 'Akhir masa kerja ditetapkan (U-05A)',
        'goods_received' => 'Barang diterima (U-05C)',
        'stock_transfer_received' => 'Distribusi diterima unit (U-05C)',
        'stock_opname_approved' => 'Koreksi stok disetujui (U-05C)',
        'reorder_plan_approved' => 'Usulan pemesanan ulang disetujui (U-05C)',
        'supplier_evaluation_approved' => 'Evaluasi pemasok disetujui (U-05C)',
        'temperature_excursion_verified' => 'Penyimpangan suhu diverifikasi (U-05C)',
        'asset_moved' => 'Aset ditempatkan (U-05C)',
        'depreciation_posted' => 'Penyusutan ditetapkan (U-05C)',
        'budget_approved' => 'Anggaran disetujui (U-05B)',
        'supplier_invoice_paid' => 'Tagihan pemasok dibayar (U-05B)',
        'bill_adjustment_approved' => 'Koreksi rincian tagihan disetujui (U-05B)',
        'cost_sheet_finalized' => 'Lembar biaya final (U-05B)',
        'reconciliation_finalized' => 'Rekonsiliasi final (U-05B)',
        'journal_posted' => 'Jurnal diposting (U-05B)',
        'general_journal_approved' => 'Jurnal umum disetujui (U-05B)',
        'payroll_paid' => 'Daftar gaji dibayar (U-05B)',
        'claim_submitted' => 'Berkas klaim diajukan (U-05B)',
        'claim_paid' => 'Pembayaran klaim diterima (U-05B)',
        'statements_closed' => 'Laporan keuangan ditetapkan (U-05B)',
        'program_activity_recorded' => 'Kegiatan program dicatat (U-06)',
        'activity_plan_approved' => 'RUK/RPK disetujui (U-06)',
        'program_evaluation_finalized' => 'Lembar evaluasi final (U-06)',
        'follow_up_created' => 'RTL disusun (U-06)',
    ];

    /**
     * Peristiwa lain yang dihitung ke kartu hasil kerja yang sama (kunci = peristiwa, nilai = kunci di OUTPUTS).
     */
    public const OUTPUT_ALIASES = [
        'leave_rejected' => 'leave_approved',
        'overtime_approved' => 'leave_approved',
        'overtime_rejected' => 'leave_approved',
    ];

    /**
     * Hasil kerja percobaan terakhir. Dihitung dari jejak aktivitas (waktu nyata), bukan dari
     * tanggal di data simulasi, agar data riwayat bawaan paket tidak ikut terhitung.
     *
     * @return list<array{label: string, value: int}>
     */
    public function outputs(): array
    {
        $raw = $this->currentAttempt()
            ->whereIn('event', [...array_keys(self::OUTPUTS), ...array_keys(self::OUTPUT_ALIASES)])
            ->selectRaw('event, count(*) as total')
            ->groupBy('event')
            ->pluck('total', 'event');

        $counts = self::tally(array_map(intval(...), $raw->all()));

        $rows = [];
        foreach (self::OUTPUTS as $event => $label) {
            $rows[] = ['label' => $label, 'value' => $counts[$event] ?? 0];
        }

        return $rows;
    }

    /**
     * Jumlah per kartu hasil kerja dari jumlah per peristiwa (peristiwa alias digabung ke kartunya).
     * Dipakai juga oleh halaman Pantau Sesi agar angkanya sama dengan lembar penilaian.
     *
     * @param  array<string, int>  $eventCounts  peristiwa => jumlah
     * @return array<string, int> kunci OUTPUTS => jumlah
     */
    public static function tally(array $eventCounts): array
    {
        $counts = [];
        foreach ($eventCounts as $event => $total) {
            $key = self::OUTPUT_ALIASES[$event] ?? $event;
            if (isset(self::OUTPUTS[$key])) {
                $counts[$key] = ($counts[$key] ?? 0) + $total;
            }
        }

        return $counts;
    }

    /**
     * Jejak aktivitas simulasi ruang ini (perubahan penting yang dicatat sistem).
     *
     * @return Builder<Activity>
     */
    public function activityQuery(): Builder
    {
        return Activity::query()
            ->where('log_name', 'sim')
            ->where('properties->sim_workspace_id', $this->workspace->id);
    }

    /**
     * Aktivitas percobaan terakhir: sejak data awal dimuat (ulang), tanpa catatan reset/pemulihan dan tanpa
     * tindakan yang datanya sudah diganti isi cadangan.
     *
     * @return Builder<Activity>
     */
    public function currentAttempt(): Builder
    {
        return $this->activityQuery()
            ->whereNotIn('event', ['workspace_reset', 'workspace_restored'])
            ->when($this->workspace->seeded_at, fn (Builder $q, $since) => $q->where('created_at', '>=', $since))
            ->when($this->workspace->discardedWindows(), function (Builder $q, array $windows): void {
                // Data ruang dipulihkan dari cadangan: tindakan sesudah cadangan dibuat sudah tidak berlaku.
                // Tindakan pada detik yang sama dengan pembuatan cadangan dianggap ikut tercadang.
                foreach ($windows as [$from, $to]) {
                    $q->where(fn (Builder $window) => $window->where('created_at', '<=', $from)->orWhere('created_at', '>', $to));
                }
            });
    }

    /**
     * Kontribusi anggota: jumlah tindakan tercatat dan peran yang dipakai.
     *
     * @return list<array{user: User, actions: int, roles: list<string>}>
     */
    public function contributions(): array
    {
        $activities = $this->currentAttempt()->get(['causer_id', 'causer_type', 'properties']);

        return array_values($this->workspace->members()->map(function (User $member) use ($activities): array {
            $mine = $activities->filter(fn (Activity $a) => (int) $a->causer_id === $member->id && $a->causer_type === $member->getMorphClass());
            $roles = $mine->map(fn (Activity $a) => $a->getProperty('sim_role'))
                ->filter(fn (mixed $role) => is_string($role) && $role !== '')
                ->unique();

            return [
                'user' => $member,
                'actions' => $mine->count(),
                'roles' => array_values(array_map(strval(...), $roles->all())),
            ];
        })->all());
    }

    /**
     * Waktu tindakan pertama dan terakhir yang tercatat.
     *
     * @return array{first: ?CarbonInterface, last: ?CarbonInterface}
     */
    public function period(): array
    {
        $query = $this->currentAttempt();

        return [
            'first' => $query->clone()->oldest()->first()?->created_at,
            'last' => $query->clone()->latest()->first()?->created_at,
        ];
    }
}

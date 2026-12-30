<?php

namespace App\Simulation;

use App\Enums\AdmissionEntrySource;
use App\Enums\BedClass;
use App\Enums\BedStatus;
use App\Enums\BillStatus;
use App\Enums\MedicalRecordStatus;
use App\Enums\PaymentMethod;
use App\Enums\RecordFileStatus;
use App\Enums\VerificationStatus;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ReferenceCode;
use App\Models\SimDataset;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimBedOccupancy;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimBillItem;
use App\Models\Simulation\SimDoctorSchedule;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimRecordFile;
use App\Models\Simulation\SimReferral;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimTariff;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimVisitService;
use App\Models\Simulation\SimWard;
use App\Models\SimWorkspace;
use App\Simulation\Finance\FinanceDataCopier;
use App\Simulation\Hr\HrDataCopier;
use App\Simulation\Ledger\LedgerDataCopier;
use App\Simulation\Logistics\LogisticsDataCopier;
use App\Simulation\Puskesmas\PuskesmasDataCopier;
use App\Simulation\Quality\QualityDataCopier;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Menyalin isi paket data (sim_datasets.payload) ke tabel sim_* milik satu workspace.
 *
 * Dipanggil saat sesi disiapkan dan saat workspace di-reset. Workspace harus kosong.
 * Rujukan antar-data di paket memakai KODE (mis. "POLI-UMUM"), lalu diubah ke id di sini.
 */
class SimWorkspaceSeeder
{
    public function __construct(
        private CurrentWorkspace $current,
        private SimNumberGenerator $numbers,
        private VisitServiceRecorder $services,
        private BulkHistoryCopier $bulkHistory,
        private LogisticsDataCopier $logistics,
        private FinanceDataCopier $finance,
        private HrDataCopier $hr,
        private PuskesmasDataCopier $puskesmas,
        private LedgerDataCopier $ledger,
        private QualityDataCopier $quality,
    ) {}

    public function seed(SimWorkspace $workspace, SimDataset $dataset): void
    {
        if (SimFacility::query()->forWorkspace($workspace)->exists()) {
            throw new BusinessRuleException('Workspace ini sudah berisi data. Kosongkan (reset) dulu sebelum diisi ulang.');
        }

        /** @var array<string, mixed> $payload */
        $payload = $dataset->payload ?? [];

        DB::transaction(function () use ($workspace, $payload): void {
            $this->current->run($workspace, fn () => $this->copy($workspace, $payload));
            $workspace->forceFill(['seeded_at' => now()])->save();
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function copy(SimWorkspace $workspace, array $payload): void
    {
        $facilities = [];
        foreach ($this->rows($payload, 'facilities') as $row) {
            $facilities[$row['code']] = SimFacility::query()->create(Arr::only($row, ['type', 'code', 'name', 'address', 'profile', 'logo_path']))->id;
        }

        $units = [];
        foreach ($this->rows($payload, 'service_units') as $row) {
            $units[$row['code']] = SimServiceUnit::query()->create([
                ...Arr::only($row, ['code', 'name', 'type']),
                'sim_facility_id' => $facilities[$row['facility']],
            ])->id;
        }

        $wards = [];
        foreach ($this->rows($payload, 'wards') as $row) {
            $wards[$row['code']] = SimWard::query()->create([
                ...Arr::only($row, ['code', 'name']),
                'sim_facility_id' => $facilities[$row['facility']],
            ])->id;
        }

        $beds = [];
        foreach ($this->rows($payload, 'beds') as $row) {
            $beds[$row['code']] = SimBed::query()->create([
                ...Arr::only($row, ['code', 'room_name', 'bed_class']),
                'sim_ward_id' => $wards[$row['ward']],
                'status' => $row['status'] ?? BedStatus::Available->value,
            ])->id;
        }

        $employees = [];
        foreach ($this->rows($payload, 'employees') as $row) {
            $employees[$row['employee_number']] = SimEmployee::query()->create([
                ...Arr::only($row, ['employee_number', 'name', 'profession', 'position', 'employment_type', 'started_on', 'is_active', 'overtime_rate', 'base_salary', 'allowance', 'payroll_group']),
                // Pegawai baru di paket (U-05A pengembangan): mulai kerja relatif terhadap tanggal muat.
                ...(isset($row['started_days_ago']) ? ['started_on' => now()->startOfDay()->subDays((int) $row['started_days_ago'])->toDateString()] : []),
                'sim_facility_id' => $facilities[$row['facility']],
                'sim_service_unit_id' => isset($row['unit']) ? $units[$row['unit']] : null,
            ])->id;
        }

        // Jadwal praktik dokter: satu baris paket bisa berlaku untuk beberapa hari ('days': 1 = Senin … 7 = Minggu).
        foreach ($this->rows($payload, 'doctor_schedules') as $row) {
            foreach ((array) $row['days'] as $day) {
                SimDoctorSchedule::query()->create([
                    'sim_employee_id' => $employees[$row['doctor']],
                    'sim_service_unit_id' => $units[$row['unit']],
                    'day_of_week' => (int) $day,
                    'starts_at' => $row['start'],
                    'ends_at' => $row['end'],
                    'quota' => $row['quota'] ?? null,
                ]);
            }
        }

        $payers = [];
        foreach ($this->rows($payload, 'payers') as $row) {
            $payers[$row['code']] = SimPayer::query()->create(Arr::only($row, ['code', 'name', 'type']))->id;
        }

        $serviceTypes = [];
        foreach ($this->rows($payload, 'service_types') as $row) {
            $serviceTypes[$row['code']] = SimServiceType::query()->create(Arr::only($row, ['code', 'name', 'category']))->id;
        }

        foreach ($this->rows($payload, 'tariffs') as $row) {
            SimTariff::query()->create([
                'sim_service_type_id' => $serviceTypes[$row['service']],
                'sim_payer_id' => isset($row['payer']) ? $payers[$row['payer']] : null,
                'bed_class' => $row['bed_class'] ?? null,
                'amount' => $row['amount'],
                'valid_from' => $row['valid_from'] ?? $payload['tariff_valid_from'] ?? '2026-01-01',
                'valid_to' => $row['valid_to'] ?? null,
            ]);
        }

        $highestRm = 0;
        $patients = [];
        foreach ($this->rows($payload, 'patients') as $row) {
            $patients[$row['rm_number']] = $patient = SimPatient::query()->create([
                ...Arr::only($row, ['rm_number', 'name', 'nik', 'birth_date', 'sex', 'address', 'phone', 'jkn_number']),
                // Umur relatif (paket Puskesmas: balita tetap balita kapan pun data dimuat).
                ...(isset($row['birth_months_ago']) ? ['birth_date' => now()->subMonthsNoOverflow((int) $row['birth_months_ago'])->toDateString()] : []),
                'default_payer_id' => isset($row['payer']) ? $payers[$row['payer']] : null,
            ]);

            // Berkas fisik disimpan dengan sistem angka akhir (terminal digit): 2 digit terakhir No. RM.
            SimRecordFile::query()->create([
                'sim_patient_id' => $patient->id,
                'shelf_code' => $row['shelf_code'] ?? 'RAK-'.substr($patient->rm_number, -2),
                'status' => RecordFileStatus::Active,
            ]);

            $highestRm = max($highestRm, (int) preg_replace('/\D/', '', $patient->rm_number));
        }

        // Pasien baru melanjutkan nomor setelah pasien bawaan paket (mis. SIM-000021).
        $this->numbers->bumpTo($workspace, 'rm', $highestRm);

        $facilityId = reset($facilities);
        if ($facilityId === false) {
            return;
        }

        // U-05C: lokasi stok, pemasok, barang, bets + kartu stok, pesanan awal.
        $this->logistics->copy($workspace, $payload, $facilityId, $units);

        // U-05B lanjutan: akun, pusat biaya + pemasangan, anggaran disetujui.
        $this->finance->copy($workspace, $payload, $facilityId, $units);

        // U-05A SDM: pusat biaya pegawai, dokumen pegawai, uraian jabatan contoh.
        $this->hr->copy($workspace, $payload, $units);

        foreach ($this->rows($payload, 'record_history') as $row) {
            $this->copyHistoryVisit($workspace, $row, [
                'facility' => $facilityId,
                'units' => $units,
                'payers' => $payers,
                'employees' => $employees,
                'beds' => $beds,
                'patients' => $patients,
            ]);
        }

        // Paket "Data Sebulan": riwayat 30 hari yang sudah tuntas, untuk latihan rekap & laporan U-03.
        $this->bulkHistory->copy($workspace, $this->rows($payload, 'bulk_history'), [
            'facility' => $facilityId,
            'units' => $units,
            'payers' => $payers,
            'employees' => $employees,
            'patients' => $patients,
        ]);

        // U-05B pengembangan: pemetaan akun jurnal + jurnal saldo awal SA-0001 (setelah semua riwayat dimuat,
        // karena piutang/utang/aset saldo awal dihitung dari data paket).
        $this->ledger->copy($workspace, $payload);

        // U-06 Puskesmas: wilayah, jejaring, sasaran, program, rencana, dan kegiatan (setelah kunjungan
        // riwayat, karena peserta kegiatan dalam gedung menunjuk kunjungan poli).
        $this->puskesmas->copy($workspace, $payload, $facilityId, $units);

        // U-04 Mutu: unit pengelola, master indikator (Bu Arum), riwayat pengukuran, draf bulan lalu.
        $this->quality->copy($workspace, $payload, $units);
    }

    /**
     * Kunjungan lampau (sudah selesai) beserta RME-nya, untuk latihan U-02.
     *
     * @param  array<string, mixed>  $row
     * @param  array{facility: int, units: array<int>, payers: array<int>, employees: array<int>, beds: array<int>, patients: array<SimPatient>}  $maps
     */
    private function copyHistoryVisit(SimWorkspace $workspace, array $row, array $maps): void
    {
        $patient = $maps['patients'][$row['rm_number']];
        // Tanggal riwayat: 'days_ago' (n hari lalu) atau 'months_ago' + 'day' (hari ke-n bulan kalender itu,
        // dipakai paket Puskesmas agar kunjungan jatuh di bulan yang sama dengan kegiatan program).
        $registeredAt = isset($row['months_ago'])
            ? PuskesmasDataCopier::date(['months_ago' => $row['months_ago'], 'day' => $row['day'] ?? 1], CarbonImmutable::now()->startOfDay())->toMutable()->setTime(8, 30)
            : now()->subDays((int) $row['days_ago'])->setTime(8, 30);
        $admission = $row['admission'] ?? null;
        $finishedAt = $admission !== null
            ? $registeredAt->copy()->addDays((int) $admission['days'])->setTime(10, 0)
            : $registeredAt->copy()->addMinutes(50);

        $visit = SimVisit::query()->create([
            'visit_number' => $this->numbers->visitNumber($workspace, $registeredAt),
            'sim_patient_id' => $patient->id,
            'sim_facility_id' => $maps['facility'],
            'sim_service_unit_id' => $maps['units'][$row['unit']],
            'doctor_id' => isset($row['doctor']) ? $maps['employees'][$row['doctor']] : null,
            'sim_payer_id' => $maps['payers'][$row['payer']],
            'visit_type' => $row['visit_type'],
            'status' => VisitStatus::Done,
            'registered_at' => $registeredAt,
            'called_at' => $registeredAt->copy()->addMinutes(10),
            'started_at' => $registeredAt->copy()->addMinutes(15),
            'finished_at' => $finishedAt,
        ]);

        if ($admission !== null) {
            $admittedAt = $registeredAt->copy()->addHour();
            $stay = SimAdmission::query()->create([
                'sim_visit_id' => $visit->id,
                'entry_source' => AdmissionEntrySource::FromVisit,
                'admitted_at' => $admittedAt,
                'discharged_at' => $finishedAt,
                'discharge_status' => $admission['discharge_status'],
            ]);
            SimBedOccupancy::query()->create([
                'sim_admission_id' => $stay->id,
                'sim_bed_id' => $maps['beds'][$admission['bed']],
                'from_at' => $admittedAt,
                'to_at' => $finishedAt,
            ]);
        }

        $this->copyHistoryServices($visit, $row['services'] ?? [], $registeredAt, $finishedAt);

        if (isset($row['referral'])) {
            SimReferral::query()->create([
                'sim_visit_id' => $visit->id,
                'destination' => $row['referral']['destination'],
                'reason' => $row['referral']['reason'],
                'referred_at' => $finishedAt->copy()->subMinutes(5),
            ]);
        }

        if (isset($row['bill'])) {
            $this->copyHistoryBill($workspace, $visit, (array) $row['bill'], $finishedAt);
        }

        $record = $row['record'];
        $status = MedicalRecordStatus::from($record['status']);
        $closedAt = $finishedAt->copy()->addDay();

        $medicalRecord = new SimMedicalRecord([
            'sim_visit_id' => $visit->id,
            'form' => $record['form'],
            'status' => $status,
            'verified_at' => $status === MedicalRecordStatus::Draft ? null : $closedAt,
            'finalized_at' => $status === MedicalRecordStatus::Final ? $closedAt : null,
        ]);
        // RME riwayat ditulis saat kunjungan berlangsung, bukan saat workspace diisi.
        $medicalRecord->created_at = $visit->started_at;
        $medicalRecord->updated_at = $status === MedicalRecordStatus::Draft ? $finishedAt : $closedAt;
        $medicalRecord->save();

        foreach ($record['codes'] ?? [] as $code) {
            $reference = ReferenceCode::query()->where('code', $code['code'])->first();

            if ($reference === null) {
                continue; // kode belum ada di daftar kode latihan: lewati, jangan gagalkan sesi
            }

            SimRecordCode::query()->create([
                'sim_medical_record_id' => $medicalRecord->id,
                'reference_code_id' => $reference->id,
                'kind' => $reference->system->codeKind(),
                'is_primary' => $code['primary'] ?? false,
                'verification_status' => VerificationStatus::Verified,
            ]);
        }

        $patient->recordFile()->update(['last_activity_at' => $finishedAt]);
    }

    /**
     * Tagihan final riwayat beserta kuitansinya, langsung ditulis (tanpa aturan kasir) agar bisa
     * memuat kesalahan yang sengaja ditanam, mis. pembayaran ganda SIM-000014 (jebakan duplicate_payment).
     *
     * @param  array<string, mixed>  $data
     */
    private function copyHistoryBill(SimWorkspace $workspace, SimVisit $visit, array $data, CarbonInterface $finishedAt): void
    {
        $finalizedAt = $finishedAt->copy()->addMinutes(5);
        $bill = new SimBill([
            'sim_visit_id' => $visit->id,
            'bill_number' => $this->numbers->billNumber($workspace, $finalizedAt),
            'sim_payer_id' => $visit->sim_payer_id,
            'total_amount' => 0,
            'paid_amount' => 0,
            'status' => BillStatus::Final,
            'finalized_at' => $finalizedAt,
        ]);
        $bill->created_at = $finalizedAt;
        $bill->updated_at = $finalizedAt;
        $bill->save();

        $services = SimVisitService::query()->with('serviceType')->where('sim_visit_id', $visit->id)->orderBy('performed_at')->orderBy('id')->get();
        foreach ($services as $service) {
            SimBillItem::query()->create([
                'sim_bill_id' => $bill->id,
                'sim_visit_service_id' => $service->id,
                'description' => $service->serviceType->name,
                'qty' => $service->qty,
                'unit_price' => $service->unit_price,
                'amount' => $service->amount,
            ]);
        }

        $paid = 0.0;
        foreach ((array) ($data['payments'] ?? []) as $row) {
            $paidAt = $finalizedAt->copy()->addMinutes((int) ($row['minutes_after'] ?? 0));
            SimPayment::query()->create([
                'sim_bill_id' => $bill->id,
                'receipt_number' => $this->numbers->receiptNumber($workspace, $paidAt),
                'method' => PaymentMethod::from((string) $row['method']),
                'amount' => (float) $row['amount'],
                'paid_at' => $paidAt,
            ]);
            $paid += (float) $row['amount'];
        }

        $total = round((float) $services->sum(fn (SimVisitService $service) => (float) $service->amount), 2);
        $bill->forceFill([
            'total_amount' => $total,
            'paid_amount' => round($paid, 2),
            'status' => SimBill::settledStatus($paid, $total),
        ])->saveQuietly();
    }

    /**
     * Layanan kunjungan riwayat (sumber tagihan U-05B), dengan harga dibekukan dari tarif
     * yang berlaku saat layanan diberikan. Biaya kamar dicatat saat pasien pulang.
     *
     * @param  list<string|array{code: string, qty?: int|float, bed_class?: string}>  $services
     */
    private function copyHistoryServices(SimVisit $visit, array $services, CarbonInterface $registeredAt, CarbonInterface $finishedAt): void
    {
        foreach ($services as $index => $service) {
            $code = is_array($service) ? $service['code'] : $service;
            $type = SimServiceType::query()->where('code', $code)->first();

            if ($type === null) {
                continue; // kode layanan tidak ada di paket: lewati, jangan gagalkan sesi
            }

            $this->services->record(
                $visit,
                $type,
                is_array($service) ? (float) ($service['qty'] ?? 1) : 1,
                is_array($service) && isset($service['bed_class']) ? BedClass::from($service['bed_class']) : null,
                null,
                $code === ServiceCodes::ROOM ? $finishedAt : $registeredAt->copy()->addMinutes(20 + $index * 5),
            );
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private function rows(array $payload, string $key): array
    {
        return array_values($payload[$key] ?? []);
    }
}

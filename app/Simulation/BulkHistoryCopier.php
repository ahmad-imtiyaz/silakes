<?php

namespace App\Simulation;

use App\Enums\BedClass;
use App\Enums\BillStatus;
use App\Enums\DischargeStatus;
use App\Enums\MedicalRecordStatus;
use App\Enums\SimRole;
use App\Enums\VerificationStatus;
use App\Enums\VisitServiceStatus;
use App\Enums\VisitStatus;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimBill;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimTariff;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimVisitService;
use App\Models\SimWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi riwayat pelayanan massal (paket "Data Sebulan") dengan insert bertumpuk, supaya
 * menyiapkan sesi tetap cepat walau ada ratusan baris.
 *
 * Aturan bisnisnya sama dengan transaksi biasa: harga dibekukan dari tarif yang berlaku
 * (TariffResolver::pick), biaya kamar dihitung per tanggal, nomor kunjungan/tagihan/kuitansi
 * diambil dari penghitung workspace lalu dilanjutkan, RME final dengan kode terverifikasi,
 * dan tagihan lunas. Semua isi klinis hanyalah teks latihan fiktif.
 */
class BulkHistoryCopier
{
    private const CHUNK = 100;

    /** Keluhan fiktif per kode diagnosis latihan (teks latihan administrasi, bukan acuan medis). */
    private const COMPLAINTS = [
        'J06.9' => 'Batuk dan pilek beberapa hari (fiktif).',
        'K29.7' => 'Nyeri ulu hati dan mual (fiktif).',
        'M54.5' => 'Nyeri punggung bawah setelah mengangkat barang (fiktif).',
        'R50.9' => 'Demam sejak dua hari (fiktif).',
        'Z00.0' => 'Pemeriksaan kesehatan untuk keperluan administrasi (fiktif).',
        'A09' => 'Buang air besar cair sejak pagi (fiktif).',
        'I10' => 'Kontrol tekanan darah rutin (fiktif).',
        'E11.9' => 'Kontrol gula darah rutin (fiktif).',
        'A91' => 'Demam tinggi tiga hari dan lemas (fiktif).',
        'J18.9' => 'Batuk berdahak dan sesak (fiktif).',
    ];

    public function __construct(private SimNumberGenerator $numbers) {}

    /**
     * @param  list<array<string, mixed>>  $rows  baris "bulk_history" dari paket data
     * @param  array{facility: int, units: array<int>, payers: array<int>, employees: array<int>, patients: array<SimPatient>}  $maps
     */
    public function copy(SimWorkspace $workspace, array $rows, array $maps): void
    {
        if ($rows === []) {
            return;
        }

        $types = SimServiceType::query()->get()->keyBy('code');
        $tariffs = SimTariff::query()->get();
        $beds = SimBed::query()->get()->keyBy('code');
        $references = ReferenceCode::query()->get()->keyBy('code');
        $doctorNames = SimEmployee::query()->pluck('name', 'id');

        $plans = $this->plan($rows);

        $visitIds = $this->insertVisits($workspace, $plans, $maps);
        $services = $this->insertServices($workspace, $plans, $visitIds, $maps, $types, $tariffs, $beds);
        $this->insertAdmissions($workspace, $plans, $visitIds, $beds);
        $this->insertRecords($workspace, $plans, $visitIds, $references, $doctorNames, $maps);
        $this->insertBills($workspace, $plans, $visitIds, $services, $maps);

        // Aktivitas terakhir berkas rekam medis = kunjungan riwayat terakhir pasien.
        $lastActivity = [];
        foreach ($plans as $plan) {
            $rm = (string) $plan['row']['rm_number'];
            if (! isset($lastActivity[$rm]) || $plan['finished']->greaterThan($lastActivity[$rm])) {
                $lastActivity[$rm] = $plan['finished'];
            }
        }
        foreach ($lastActivity as $rm => $at) {
            $maps['patients'][$rm]->recordFile()->update(['last_activity_at' => $this->dt($at)]);
        }
    }

    /**
     * Waktu tiap kunjungan dihitung mundur dari sekarang, lalu diurutkan agar nomornya berurutan.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{row: array<string, mixed>, registered: CarbonImmutable, called: CarbonImmutable, started: CarbonImmutable, finished: CarbonImmutable, admittedAt: ?CarbonImmutable}>
     */
    private function plan(array $rows): array
    {
        $now = CarbonImmutable::now();
        $plans = [];

        foreach ($rows as $row) {
            $registered = $now->subDays((int) $row['days_ago'])->setTimeFromTimeString((string) $row['registered_at']);
            $called = $registered->addMinutes((int) $row['wait_minutes']);
            $started = $called->addMinutes((int) $row['start_after_call']);
            $finished = $started->addMinutes((int) $row['service_minutes']);
            $admittedAt = null;

            if (isset($row['admission'])) {
                // Dirawat dari IGD/poli pada hari yang sama, pulang N hari kemudian.
                $admittedAt = $finished;
                $finished = $registered->startOfDay()->addDays((int) $row['admission']['days'])->addMinutes((int) $row['admission']['discharge_minute']);
            }

            $plans[] = compact('row', 'registered', 'called', 'started', 'finished', 'admittedAt');
        }

        usort($plans, fn (array $a, array $b) => $a['registered'] <=> $b['registered']);

        return $plans;
    }

    /**
     * @param  list<array<string, mixed>>  $plans
     * @param  array<string, mixed>  $maps
     * @return array<int, int> index rencana => id kunjungan
     */
    private function insertVisits(SimWorkspace $workspace, array $plans, array $maps): array
    {
        $sequence = [];
        $rows = [];
        $numbers = [];

        foreach ($plans as $index => $plan) {
            $row = $plan['row'];
            $day = $plan['registered']->format('Ymd');
            $sequence[$day] ??= $this->numbers->current($workspace, "visit:{$day}");
            $numbers[$index] = 'KJ-'.$day.'-'.str_pad((string) ++$sequence[$day], 4, '0', STR_PAD_LEFT);

            $rows[] = [
                'sim_workspace_id' => $workspace->id,
                'visit_number' => $numbers[$index],
                'sim_patient_id' => $maps['patients'][$row['rm_number']]->id,
                'sim_facility_id' => $maps['facility'],
                'sim_service_unit_id' => $maps['units'][$row['unit']],
                'doctor_id' => $maps['employees'][$row['doctor']] ?? null,
                'sim_payer_id' => $maps['payers'][$row['payer']],
                'visit_type' => $row['visit_type'],
                'status' => VisitStatus::Done->value,
                'registered_at' => $this->dt($plan['registered']),
                'called_at' => $this->dt($plan['called']),
                'started_at' => $this->dt($plan['started']),
                'finished_at' => $this->dt($plan['finished']),
                'created_at' => $this->dt($plan['registered']),
                'updated_at' => $this->dt($plan['finished']),
            ];
        }

        $this->insert('sim_visits', $rows);

        foreach ($sequence as $day => $value) {
            $this->numbers->bumpTo($workspace, "visit:{$day}", $value);
        }

        $ids = SimVisit::query()->whereIn('visit_number', $numbers)->pluck('id', 'visit_number');

        return array_map(fn (string $number) => (int) $ids[$number], $numbers);
    }

    /**
     * Layanan kunjungan dengan harga beku dari tarif saat layanan diberikan.
     *
     * @param  list<array<string, mixed>>  $plans
     * @param  array<int, int>  $visitIds
     * @param  array<string, mixed>  $maps
     * @param  Collection<string, SimServiceType>  $types
     * @param  Collection<int, SimTariff>  $tariffs
     * @param  Collection<string, SimBed>  $beds
     * @return Collection<array-key, EloquentCollection<int, SimVisitService>> per id kunjungan
     */
    private function insertServices(SimWorkspace $workspace, array $plans, array $visitIds, array $maps, $types, $tariffs, $beds)
    {
        $rows = [];

        foreach ($plans as $index => $plan) {
            $row = $plan['row'];
            $payerId = $maps['payers'][$row['payer']];
            $codes = $row['services'];

            if ($plan['admittedAt'] !== null) {
                $codes[] = ServiceCodes::ROOM;
            }

            foreach (array_values($codes) as $position => $code) {
                $type = $types->get($code);

                if ($type === null) {
                    continue; // kode layanan tidak ada di paket: lewati, jangan gagalkan sesi
                }

                $bedClass = null;
                $qty = 1;
                $performedAt = $position === 0 ? $plan['registered'] : $plan['started']->addMinutes($position * 2);

                if ($code === ServiceCodes::ROOM && $plan['admittedAt'] !== null) {
                    $bedClass = $beds->get($row['admission']['bed'])?->bed_class;
                    $qty = max(1, (int) $plan['admittedAt']->startOfDay()->diffInDays($plan['finished']->startOfDay()));
                    $performedAt = $plan['finished'];
                } elseif ($code === 'ADM-RI' && $plan['admittedAt'] !== null) {
                    $performedAt = $plan['admittedAt'];
                }

                $tariff = TariffResolver::pick($tariffs, $type->id, $payerId, $bedClass instanceof BedClass ? $bedClass : null, $performedAt);

                if ($tariff === null) {
                    continue;
                }

                $price = (float) $tariff->amount;
                $rows[] = [
                    'sim_workspace_id' => $workspace->id,
                    'sim_visit_id' => $visitIds[$index],
                    'sim_service_type_id' => $type->id,
                    'sim_ancillary_order_id' => null,
                    'qty' => $qty,
                    'unit_price' => $price,
                    'amount' => round($qty * $price, 2),
                    'status' => VisitServiceStatus::Done->value,
                    'performed_at' => $this->dt($performedAt),
                    'created_at' => $this->dt($performedAt),
                    'updated_at' => $this->dt($performedAt),
                ];
            }
        }

        $this->insert('sim_visit_services', $rows);

        return SimVisitService::query()
            ->with('serviceType')
            ->whereIn('sim_visit_id', $visitIds)
            ->orderBy('id')
            ->get()
            ->groupBy('sim_visit_id');
    }

    /**
     * @param  list<array<string, mixed>>  $plans
     * @param  array<int, int>  $visitIds
     * @param  Collection<string, SimBed>  $beds
     */
    private function insertAdmissions(SimWorkspace $workspace, array $plans, array $visitIds, $beds): void
    {
        $admitted = array_filter($plans, fn (array $plan) => $plan['admittedAt'] !== null);

        if ($admitted === []) {
            return;
        }

        $rows = [];
        foreach ($admitted as $index => $plan) {
            $rows[] = [
                'sim_workspace_id' => $workspace->id,
                'sim_visit_id' => $visitIds[$index],
                'entry_source' => 'from_visit',
                'admitted_at' => $this->dt($plan['admittedAt']),
                'discharged_at' => $this->dt($plan['finished']),
                'discharge_status' => DischargeStatus::from($plan['row']['admission']['discharge_status'])->value,
                'created_at' => $this->dt($plan['admittedAt']),
                'updated_at' => $this->dt($plan['finished']),
            ];
        }
        $this->insert('sim_admissions', $rows);

        $admissionIds = SimAdmission::query()->whereIn('sim_visit_id', $visitIds)->pluck('id', 'sim_visit_id');

        $occupancies = [];
        foreach ($admitted as $index => $plan) {
            $occupancies[] = [
                'sim_workspace_id' => $workspace->id,
                'sim_admission_id' => $admissionIds[$visitIds[$index]],
                'sim_bed_id' => $beds->get($plan['row']['admission']['bed'])?->id,
                'from_at' => $this->dt($plan['admittedAt']),
                'to_at' => $this->dt($plan['finished']),
                'created_at' => $this->dt($plan['admittedAt']),
                'updated_at' => $this->dt($plan['finished']),
            ];
        }
        $this->insert('sim_bed_occupancies', $occupancies);
    }

    /**
     * RME final, kode terverifikasi, dan riwayat cek kelengkapan (sebagian baru lengkap pada cek kedua).
     *
     * @param  list<array<string, mixed>>  $plans
     * @param  array<int, int>  $visitIds
     * @param  Collection<string, ReferenceCode>  $references
     * @param  Collection<int, string>  $doctorNames
     * @param  array<string, mixed>  $maps
     */
    private function insertRecords(SimWorkspace $workspace, array $plans, array $visitIds, $references, $doctorNames, array $maps): void
    {
        $records = [];
        $timeline = [];

        foreach ($plans as $index => $plan) {
            $row = $plan['row'];
            $firstCheck = $plan['finished']->addHours(2);
            $lastCheck = $row['missing_on_first_check'] !== null ? $firstCheck->addDay() : $firstCheck;
            $verifiedAt = $lastCheck->addMinutes(10);
            $finalizedAt = $verifiedAt->addMinutes(20);
            $timeline[$index] = compact('firstCheck', 'lastCheck');

            $diagnosis = $references->get($row['diagnosis']);
            $procedure = $row['procedure'] !== null ? $references->get($row['procedure']) : null;
            $form = [
                'complaint' => self::COMPLAINTS[$row['diagnosis']] ?? 'Keluhan sesuai catatan kasus (fiktif).',
                'examination' => 'Keadaan umum dicatat sesuai lembar kasus (teks latihan).',
                'diagnosis_text' => ($diagnosis->description ?? 'Diagnosis latihan').' (teks latihan).',
                'procedure_text' => $procedure->description ?? 'Wawancara dan pemeriksaan fisik umum.',
                'plan' => 'Edukasi dan kontrol bila keluhan menetap (teks latihan).',
                'provider_name' => $doctorNames[$maps['employees'][$row['doctor']] ?? 0] ?? 'Petugas pelayanan (fiktif)',
                'signed' => true,
            ];

            if ($plan['admittedAt'] !== null) {
                $form['discharge_summary'] = 'Dirawat '.$row['admission']['days'].' hari, pulang dengan status '
                    .mb_strtolower(DischargeStatus::from($row['admission']['discharge_status'])->label()).' (teks latihan).';
            }

            $records[] = [
                'sim_workspace_id' => $workspace->id,
                'sim_visit_id' => $visitIds[$index],
                'form' => json_encode($form, JSON_UNESCAPED_UNICODE),
                'status' => MedicalRecordStatus::Final->value,
                'version' => 1,
                'verified_at' => $this->dt($verifiedAt),
                'finalized_at' => $this->dt($finalizedAt),
                'created_at' => $this->dt($plan['started']),
                'updated_at' => $this->dt($finalizedAt),
            ];
        }
        $this->insert('sim_medical_records', $records);

        $recordIds = SimMedicalRecord::query()->whereIn('sim_visit_id', $visitIds)->pluck('id', 'sim_visit_id');

        $codes = [];
        $checks = [];
        foreach ($plans as $index => $plan) {
            $row = $plan['row'];
            $recordId = $recordIds[$visitIds[$index]];
            $stamp = $this->dt($timeline[$index]['firstCheck']);

            foreach ([[$row['diagnosis'], true], [$row['procedure'], false]] as [$code, $primary]) {
                $reference = $code !== null ? $references->get($code) : null;

                if ($reference === null) {
                    continue; // kode belum ada di daftar kode latihan: lewati
                }

                $codes[] = [
                    'sim_workspace_id' => $workspace->id,
                    'sim_medical_record_id' => $recordId,
                    'reference_code_id' => $reference->id,
                    'kind' => $reference->system->codeKind()->value,
                    'is_primary' => $primary,
                    'verification_status' => VerificationStatus::Verified->value,
                    'created_at' => $stamp,
                    'updated_at' => $stamp,
                ];
            }

            $items = array_keys(MedicalRecordForm::CHECKLIST);
            if ($plan['admittedAt'] === null) {
                $items = array_values(array_diff($items, ['discharge_summary']));
            }
            $complete = array_fill_keys($items, true);

            if ($row['missing_on_first_check'] !== null) {
                $missing = (string) $row['missing_on_first_check'];
                $checks[] = $this->checkRow($workspace, $recordId, [...$complete, $missing => false], $timeline[$index]['firstCheck'],
                    'Belum lengkap: '.mb_strtolower(MedicalRecordForm::CHECKLIST[$missing] ?? $missing).'.');
            }

            $checks[] = $this->checkRow($workspace, $recordId, $complete, $timeline[$index]['lastCheck'], null);
        }

        $this->insert('sim_record_codes', $codes);
        $this->insert('sim_completeness_checks', $checks);
    }

    /**
     * @param  array<string, bool>  $checklist
     * @return array<string, mixed>
     */
    private function checkRow(SimWorkspace $workspace, int $recordId, array $checklist, CarbonImmutable $at, ?string $notes): array
    {
        $complete = ! in_array(false, $checklist, true);

        return [
            'sim_workspace_id' => $workspace->id,
            'sim_medical_record_id' => $recordId,
            'checklist' => json_encode($checklist),
            'is_complete' => $complete,
            'returned_to_sim_role' => $complete ? null : SimRole::CareProvider->value,
            'notes' => $notes,
            'checked_at' => $this->dt($at),
            'created_at' => $this->dt($at),
            'updated_at' => $this->dt($at),
        ];
    }

    /**
     * Tagihan lunas: rincian dari layanan, satu pembayaran sesuai penjamin.
     *
     * @param  list<array<string, mixed>>  $plans
     * @param  array<int, int>  $visitIds
     * @param  Collection<array-key, EloquentCollection<int, SimVisitService>>  $services
     * @param  array<string, mixed>  $maps
     */
    private function insertBills(SimWorkspace $workspace, array $plans, array $visitIds, $services, array $maps): void
    {
        // Nomor tagihan & kuitansi mengikuti urutan waktu tagihan dibuat.
        $order = array_keys($plans);
        usort($order, fn (int $a, int $b) => $plans[$a]['finished'] <=> $plans[$b]['finished']);

        $billSeq = [];
        $receiptSeq = [];
        $bills = [];
        $payments = [];

        foreach ($order as $index) {
            $plan = $plans[$index];
            $visitServices = $services->get($visitIds[$index], collect());
            $total = round((float) $visitServices->sum(fn (SimVisitService $s) => (float) $s->amount), 2);
            $createdAt = $plan['finished']->addMinutes(15);
            $finalizedAt = $plan['finished']->addMinutes(20);
            $paidAt = $plan['finished']->addMinutes(25);

            $month = $createdAt->format('Ym');
            $billSeq[$month] ??= $this->numbers->current($workspace, "bill:{$month}");
            $billNumber = 'TG-'.$month.'-'.str_pad((string) ++$billSeq[$month], 4, '0', STR_PAD_LEFT);

            $receiptMonth = $paidAt->format('Ym');
            $receiptSeq[$receiptMonth] ??= $this->numbers->current($workspace, "receipt:{$receiptMonth}");
            $receiptNumber = 'KW-'.$receiptMonth.'-'.str_pad((string) ++$receiptSeq[$receiptMonth], 4, '0', STR_PAD_LEFT);

            $bills[$index] = [
                'sim_workspace_id' => $workspace->id,
                'sim_visit_id' => $visitIds[$index],
                'bill_number' => $billNumber,
                'sim_payer_id' => $maps['payers'][$plan['row']['payer']],
                'total_amount' => $total,
                'paid_amount' => $total,
                'status' => BillStatus::Paid->value,
                'finalized_at' => $this->dt($finalizedAt),
                'created_at' => $this->dt($createdAt),
                'updated_at' => $this->dt($paidAt),
            ];

            $payments[$index] = [
                'receipt_number' => $receiptNumber,
                'method' => $plan['row']['payment_method'],
                'amount' => $total,
                'paid_at' => $this->dt($paidAt),
            ];
        }

        $this->insert('sim_bills', array_values($bills));

        foreach ($billSeq as $month => $value) {
            $this->numbers->bumpTo($workspace, "bill:{$month}", $value);
        }
        foreach ($receiptSeq as $month => $value) {
            $this->numbers->bumpTo($workspace, "receipt:{$month}", $value);
        }

        $billIds = SimBill::query()->whereIn('sim_visit_id', $visitIds)->pluck('id', 'sim_visit_id');

        $items = [];
        $paymentRows = [];
        foreach ($order as $index) {
            $billId = $billIds[$visitIds[$index]];

            foreach ($services->get($visitIds[$index], collect()) as $service) {
                $items[] = [
                    'sim_workspace_id' => $workspace->id,
                    'sim_bill_id' => $billId,
                    'sim_visit_service_id' => $service->id,
                    'description' => $service->serviceType->name,
                    'qty' => $service->qty,
                    'unit_price' => $service->unit_price,
                    'amount' => $service->amount,
                    'created_at' => $bills[$index]['created_at'],
                    'updated_at' => $bills[$index]['created_at'],
                ];
            }

            $paymentRows[] = [
                'sim_workspace_id' => $workspace->id,
                'sim_bill_id' => $billId,
                ...$payments[$index],
                'created_at' => $payments[$index]['paid_at'],
                'updated_at' => $payments[$index]['paid_at'],
            ];
        }

        $this->insert('sim_bill_items', $items);
        $this->insert('sim_payments', $paymentRows);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function insert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function dt(CarbonImmutable $at): string
    {
        return $at->format('Y-m-d H:i:s');
    }
}

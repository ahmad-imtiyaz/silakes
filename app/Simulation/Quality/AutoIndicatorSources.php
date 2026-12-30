<?php

namespace App\Simulation\Quality;

use App\Enums\ClaimKind;
use App\Enums\ClaimResult;
use App\Enums\OrientationStatus;
use App\Enums\QualityActionSource;
use App\Enums\StockOpnameStatus;
use App\Enums\StockTransferStatus;
use App\Enums\VerificationStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimClaimItem;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimGoodsReceiptLine;
use App\Models\Simulation\SimIncident;
use App\Models\Simulation\SimOrientation;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimQualityAction;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimStockOpnameLine;
use App\Models\Simulation\SimStockTransfer;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Simulation\Hr\Credentials;
use App\Simulation\Hr\HrSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Indikator mutu otomatis (keputusan user 30 Des 2026, rancangan 21 tabel B): pembilang & penyebut
 * dihitung dari data ruang simulasi pada satu periode, beserta daftar pengenal sumbernya (nomor
 * kunjungan, No. RM, nomor dokumen) untuk panel Telusuri (uji penerimaan "indikator dapat ditelusuri
 * ke sumber"). Data riwayat paket ikut dihitung bila tanggalnya jatuh di periode itu.
 */
class AutoIndicatorSources
{
    /** Batas waktu tunggu rawat jalan INM-05 (menit). */
    public const OUTPATIENT_WAIT_MINUTES = 60;

    /**
     * @var array<string, array{module: string, numerator: string, denominator: string, refs: string}>
     */
    public const SOURCES = [
        'registration_complete' => [
            'module' => 'U-01 Pendaftaran',
            'numerator' => 'Kunjungan yang pasiennya punya NIK, tanggal lahir, alamat, dan telepon terisi',
            'denominator' => 'Kunjungan terdaftar pada periode itu (tidak batal)',
            'refs' => 'No. kunjungan',
        ],
        'registration_unique' => [
            'module' => 'U-01 Registrasi pasien',
            'numerator' => 'Pasien baru tanpa calon duplikat (nama + tanggal lahir, atau NIK, sama dengan pasien lain)',
            'denominator' => 'Pasien baru pada periode itu (kunjungan pertamanya jatuh di periode itu)',
            'refs' => 'No. RM',
        ],
        'outpatient_wait' => [
            'module' => 'U-01 Rawat jalan',
            'numerator' => 'Kunjungan rawat jalan dengan waktu tunggu (daftar sampai mulai dilayani) ≤ 60 menit',
            'denominator' => 'Kunjungan rawat jalan yang sudah mulai dilayani pada periode itu',
            'refs' => 'No. kunjungan',
        ],
        'discharge_summary' => [
            'module' => 'U-02 Kelengkapan RME',
            'numerator' => 'Pasien rawat inap pulang yang cek kelengkapannya mencentang "Ringkasan pulang diisi"',
            'denominator' => 'Pasien rawat inap pulang pada periode itu yang RME-nya sudah dicek kelengkapan',
            'refs' => 'No. kunjungan',
        ],
        'primary_code' => [
            'module' => 'U-02 Pengodean',
            'numerator' => 'Kode diagnosis utama yang terverifikasi',
            'denominator' => 'Kode diagnosis utama yang sudah diverifikasi (terverifikasi + ditolak), kunjungan pada periode itu',
            'refs' => 'No. kunjungan',
        ],
        'request_fulfilled' => [
            'module' => 'U-05C Permintaan & distribusi',
            'numerator' => 'Permintaan yang sudah diterima unit dengan jumlah dikirim sama dengan jumlah disetujui',
            'denominator' => 'Permintaan barang yang disetujui pada periode itu',
            'refs' => 'No. permintaan',
        ],
        'opname_match' => [
            'module' => 'U-05C Stok opname',
            'numerator' => 'Baris opname dengan jumlah fisik sama dengan jumlah sistem',
            'denominator' => 'Baris stok opname yang disetujui pada periode itu',
            'refs' => 'No. opname / kode barang',
        ],
        'receipt_match' => [
            'module' => 'U-05C Penerimaan barang',
            'numerator' => 'Baris penerimaan dengan jumlah lolos sama dengan jumlah dipesan dan tanpa tolakan',
            'denominator' => 'Baris penerimaan barang pada periode itu',
            'refs' => 'No. penerimaan / kode barang',
        ],
        'orientation_on_time' => [
            'module' => 'U-05A Orientasi',
            'numerator' => 'Orientasi yang selesai "layak mandiri" paling lambat tanggal rencana selesai',
            'denominator' => 'Orientasi yang tanggal rencana selesainya jatuh di periode itu',
            'refs' => 'No. orientasi',
        ],
        'credential_complete' => [
            'module' => 'U-05A Kredensial & dokumen',
            'numerator' => 'Tenaga kesehatan dengan SPK berlaku dan dokumen wajib terverifikasi serta berlaku',
            'denominator' => 'Tenaga kesehatan aktif pada akhir periode (atau hari ini bila periode belum selesai)',
            'refs' => 'No. pegawai',
        ],
        'incident_review_on_time' => [
            'module' => 'U-04 Insiden keselamatan pasien',
            'numerator' => 'Laporan insiden yang telaah awalnya selesai paling lambat tenggat (2 × 24 jam sejak dilaporkan)',
            'denominator' => 'Laporan insiden yang tenggat telaah awalnya jatuh pada periode itu',
            'refs' => 'No. insiden',
        ],
        'audit_action_on_time' => [
            'module' => 'U-04 Audit mutu internal',
            'numerator' => 'Tindak lanjut temuan audit yang bukti pelaksanaannya dicatat paling lambat tenggat awal',
            'denominator' => 'Tindak lanjut temuan audit yang tenggat awalnya jatuh pada periode itu',
            'refs' => 'No. tindakan',
        ],
        'claim_first_pass' => [
            'module' => 'U-05B Klaim penjamin',
            'numerator' => 'Baris klaim yang hasilnya "layak" pada pengajuan pertama (berkas reguler)',
            'denominator' => 'Baris klaim pada berkas reguler yang diajukan pada periode itu',
            'refs' => 'No. klaim / no. kunjungan',
        ],
    ];

    public function __construct(private Credentials $credentials) {}

    public static function exists(?string $key): bool
    {
        return $key !== null && isset(self::SOURCES[$key]);
    }

    /**
     * @return array{module: string, numerator: string, denominator: string, refs: string}
     */
    public static function describe(string $key): array
    {
        return self::SOURCES[$key] ?? throw new InvalidArgumentException("Sumber data indikator {$key} tidak dikenal.");
    }

    public function compute(string $key, QualityPeriod $period, SimWorkspace $workspace): AutoMeasurement
    {
        $from = $period->start->startOfDay();
        $to = $period->end->endOfDay();

        [$numerator, $denominator] = match ($key) {
            'registration_complete' => $this->registrationComplete($from, $to),
            'registration_unique' => $this->registrationUnique($from, $to),
            'outpatient_wait' => $this->outpatientWait($from, $to),
            'discharge_summary' => $this->dischargeSummary($from, $to),
            'primary_code' => $this->primaryCode($from, $to),
            'request_fulfilled' => $this->requestFulfilled($from, $to),
            'opname_match' => $this->opnameMatch($from, $to),
            'receipt_match' => $this->receiptMatch($from, $to),
            'orientation_on_time' => $this->orientationOnTime($period),
            'credential_complete' => $this->credentialComplete($period, $workspace),
            'claim_first_pass' => $this->claimFirstPass($from, $to),
            'incident_review_on_time' => $this->incidentReviewOnTime($from, $to),
            'audit_action_on_time' => $this->auditActionOnTime($from, $to),
            default => throw new InvalidArgumentException("Sumber data indikator {$key} tidak dikenal."),
        };

        return new AutoMeasurement(array_values($numerator), array_values($denominator), self::describe($key)['refs']);
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function registrationComplete(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $visits = SimVisit::query()->with('patient')
            ->whereBetween('registered_at', [$from, $to])
            ->where('status', '!=', VisitStatus::Cancelled->value)
            ->orderBy('registered_at')->orderBy('id')->get();

        $filled = fn (mixed $value) => trim((string) $value) !== '';

        return [
            $visits->filter(fn (SimVisit $visit) => $filled($visit->patient?->nik) && $visit->patient?->birth_date !== null
                && $filled($visit->patient?->address) && $filled($visit->patient?->phone))->pluck('visit_number')->all(),
            $visits->pluck('visit_number')->all(),
        ];
    }

    /**
     * Pasien baru = kunjungan pertamanya (tidak batal) jatuh di periode itu. Calon duplikat memakai aturan
     * cek duplikasi U-01: nama + tanggal lahir sama, atau NIK sama.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function registrationUnique(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $firstVisits = SimVisit::query()
            ->where('status', '!=', VisitStatus::Cancelled->value)
            ->selectRaw('sim_patient_id, min(registered_at) as first_at')
            ->groupBy('sim_patient_id')
            ->pluck('first_at', 'sim_patient_id');

        $patients = SimPatient::query()->orderBy('rm_number')->get();
        $newPatients = $patients->filter(function (SimPatient $patient) use ($firstVisits, $from, $to): bool {
            $first = $firstVisits[$patient->id] ?? null;

            return $first !== null && CarbonImmutable::parse($first)->betweenIncluded($from, $to);
        });

        $nameKey = fn (SimPatient $p) => mb_strtolower(preg_replace('/\s+/', ' ', trim($p->name)) ?? '').'|'.$p->birth_date?->toDateString();
        $byName = $patients->countBy($nameKey);
        $byNik = $patients->filter(fn (SimPatient $p) => trim((string) $p->nik) !== '')->countBy(fn (SimPatient $p) => trim((string) $p->nik));

        $unique = $newPatients->filter(fn (SimPatient $p) => ($byName[$nameKey($p)] ?? 0) <= 1
            && (trim((string) $p->nik) === '' || ($byNik[trim((string) $p->nik)] ?? 0) <= 1));

        return [$unique->pluck('rm_number')->all(), $newPatients->pluck('rm_number')->all()];
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function outpatientWait(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $visits = SimVisit::query()
            ->where('visit_type', VisitType::Outpatient->value)
            ->whereBetween('registered_at', [$from, $to])
            ->whereNotNull('started_at')
            ->where('status', '!=', VisitStatus::Cancelled->value)
            ->orderBy('registered_at')->orderBy('id')->get();

        return [
            $visits->filter(fn (SimVisit $visit) => $visit->registered_at->diffInMinutes($visit->started_at) <= self::OUTPATIENT_WAIT_MINUTES)->pluck('visit_number')->all(),
            $visits->pluck('visit_number')->all(),
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function dischargeSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $checked = SimAdmission::query()->with('visit.medicalRecord.latestCheck')
            ->whereBetween('discharged_at', [$from, $to])
            ->orderBy('discharged_at')->orderBy('id')->get()
            ->filter(fn (SimAdmission $admission) => $admission->visit?->medicalRecord?->latestCheck !== null);

        return [
            $checked->filter(fn (SimAdmission $admission) => ($admission->visit->medicalRecord->latestCheck->checklist['discharge_summary'] ?? false) === true)
                ->map(fn (SimAdmission $admission) => $admission->visit->visit_number)->all(),
            $checked->map(fn (SimAdmission $admission) => $admission->visit->visit_number)->all(),
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function primaryCode(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $codes = SimRecordCode::query()->with('medicalRecord.visit')
            ->where('is_primary', true)
            ->where('kind', 'diagnosis')
            ->whereIn('verification_status', [VerificationStatus::Verified->value, VerificationStatus::Rejected->value])
            ->whereHas('medicalRecord.visit', fn ($q) => $q->whereBetween('registered_at', [$from, $to]))
            ->get()
            ->sortBy(fn (SimRecordCode $code) => [$code->medicalRecord->visit->registered_at->timestamp, $code->id]);

        return [
            $codes->filter(fn (SimRecordCode $code) => $code->verification_status === VerificationStatus::Verified)->map(fn (SimRecordCode $code) => $code->medicalRecord->visit->visit_number)->all(),
            $codes->map(fn (SimRecordCode $code) => $code->medicalRecord->visit->visit_number)->all(),
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function requestFulfilled(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $transfers = SimStockTransfer::query()->with('lines')
            ->whereBetween('decided_at', [$from, $to])
            ->whereIn('status', [StockTransferStatus::Approved->value, StockTransferStatus::InTransit->value, StockTransferStatus::Received->value])
            ->orderBy('decided_at')->orderBy('id')->get();

        return [
            $transfers->filter(fn (SimStockTransfer $transfer) => $transfer->status === StockTransferStatus::Received
                && $transfer->lines->every(fn ($line) => (float) $line->shipped_quantity === (float) $line->approved_quantity))->pluck('transfer_number')->all(),
            $transfers->pluck('transfer_number')->all(),
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function opnameMatch(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $lines = SimStockOpnameLine::query()->with(['opname', 'item'])
            ->whereHas('opname', fn ($q) => $q->where('status', StockOpnameStatus::Approved->value)->whereBetween('decided_at', [$from, $to]))
            ->orderBy('id')->get();
        $ref = fn (SimStockOpnameLine $line) => $line->opname->opname_number.' / '.$line->item?->code;

        return [
            $lines->filter(fn (SimStockOpnameLine $line) => $line->physical_quantity !== null && (float) $line->physical_quantity === (float) $line->system_quantity)->map($ref)->all(),
            $lines->map($ref)->all(),
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function receiptMatch(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $lines = SimGoodsReceiptLine::query()->with(['receipt', 'orderLine', 'item'])
            ->whereHas('receipt', fn ($q) => $q->whereBetween('received_at', [$from, $to]))
            ->orderBy('id')->get();
        $ref = fn (SimGoodsReceiptLine $line) => $line->receipt->receipt_number.' / '.$line->item?->code;

        return [
            $lines->filter(fn (SimGoodsReceiptLine $line) => $line->orderLine !== null
                && (float) $line->accepted_quantity === (float) $line->orderLine->quantity
                && (float) $line->rejected_quantity === 0.0)->map($ref)->all(),
            $lines->map($ref)->all(),
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function orientationOnTime(QualityPeriod $period): array
    {
        $orientations = SimOrientation::query()
            ->whereBetween('planned_end_on', [$period->start->toDateString(), $period->end->toDateString()])
            ->orderBy('planned_end_on')->orderBy('id')->get();

        return [
            $orientations->filter(fn (SimOrientation $orientation) => $orientation->status === OrientationStatus::Completed
                && $orientation->completed_at !== null
                && $orientation->completed_at->toDateString() <= $orientation->planned_end_on->toDateString())->pluck('orientation_number')->all(),
            $orientations->pluck('orientation_number')->all(),
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function credentialComplete(QualityPeriod $period, SimWorkspace $workspace): array
    {
        $today = CarbonImmutable::now()->startOfDay();
        $date = $period->end->lt($today) ? $period->end : $today;
        $settings = HrSettings::for($workspace);

        /** @var Collection<int, SimEmployee> $staff */
        $staff = SimEmployee::query()->with(['credentials', 'documents', 'orientations'])
            ->orderBy('employee_number')->get()
            ->filter(fn (SimEmployee $employee) => $settings->requiresCredential($employee->profession)
                && ($employee->started_on === null || $employee->started_on->lte($date))
                && ($employee->ended_on === null ? $employee->is_active : $employee->ended_on->gt($date)));

        return [
            $staff->filter(function (SimEmployee $employee) use ($settings, $date): bool {
                $documents = collect($this->credentials->checks($employee, $settings, $date))->firstWhere('code', 'KR-1');

                return $this->credentials->validSpk($employee, $date) !== null && ($documents['passed'] ?? false);
            })->pluck('employee_number')->all(),
            $staff->pluck('employee_number')->all(),
        ];
    }

    /**
     * @return array{0: list<string>, 1: list<string>}
     */
    private function claimFirstPass(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $items = SimClaimItem::query()->with(['claim', 'visit'])
            ->whereHas('claim', fn ($q) => $q->where('kind', ClaimKind::Regular->value)->whereBetween('submitted_at', [$from, $to]))
            ->orderBy('id')->get();
        $ref = fn (SimClaimItem $item) => $item->claim->claim_number.' / '.$item->visit?->visit_number;

        return [
            $items->filter(fn (SimClaimItem $item) => $item->result === ClaimResult::Eligible)->map($ref)->all(),
            $items->map($ref)->all(),
        ];
    }

    /**
     * MUT-01: telaah awal ≤ tenggat (master: "laporan dengan telaah awal selesai pada atau sebelum tenggat").
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function incidentReviewOnTime(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $incidents = SimIncident::query()->whereBetween('review_due_at', [$from, $to])->orderBy('review_due_at')->orderBy('id')->get();

        return [
            $incidents->filter(fn (SimIncident $incident) => $incident->reviewed_at !== null && $incident->reviewed_at->lte($incident->review_due_at))->pluck('incident_number')->all(),
            $incidents->pluck('incident_number')->all(),
        ];
    }

    /**
     * MUT-02: tindak lanjut temuan audit selesai sesuai tenggat dan berbukti (master: efektivitas dicatat
     * terpisah, jadi yang dihitung = bukti pelaksanaan pertama ≤ tenggat awal).
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function auditActionOnTime(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $actions = SimQualityAction::query()->where('source_type', QualityActionSource::Finding->value)
            ->whereBetween('original_due_on', [$from->toDateString(), $to->toDateString()])
            ->orderBy('original_due_on')->orderBy('id')->get();

        return [
            $actions->filter(fn (SimQualityAction $action) => $action->completed_at !== null && $action->completed_at->lte($action->original_due_on->endOfDay()))->pluck('action_number')->all(),
            $actions->pluck('action_number')->all(),
        ];
    }
}

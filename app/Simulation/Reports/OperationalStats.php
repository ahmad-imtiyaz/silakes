<?php

namespace App\Simulation\Reports;

use App\Enums\BedStatus;
use App\Enums\CodeKind;
use App\Enums\MedicalRecordStatus;
use App\Enums\PaymentMethod;
use App\Enums\ServiceUnitType;
use App\Enums\VerificationStatus;
use App\Enums\VisitStatus;
use App\Enums\VisitType;
use App\Models\Simulation\SimAdmission;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Satu-satunya penghitung angka U-03. Dasbor, rekap, laporan, dan ekspor memanggil kelas ini
 * dengan saringan yang sama, sehingga angkanya pasti identik (uji penerimaan U-03).
 *
 * Semua angka dihitung langsung dari data workspace (tanpa tabel salinan). Bekerja di dalam
 * workspace aktif (WorkspaceScope).
 */
final class OperationalStats
{
    /** Unit yang punya antrean/waktu tunggu: poli dan IGD. */
    private const QUEUE_UNIT_TYPES = [ServiceUnitType::OutpatientClinic, ServiceUnitType::Emergency];

    public function __construct(public readonly ReportFilters $filters) {}

    /**
     * Kunjungan yang dihitung: tidak batal, tanggal daftar di dalam periode, sesuai unit & penjamin.
     *
     * @return Builder<SimVisit>
     */
    public function visitQuery(): Builder
    {
        return $this->applyVisitFilters(SimVisit::query());
    }

    /**
     * @template TBuilder of Builder<SimVisit>
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public function applyVisitFilters(Builder $query): Builder
    {
        return $query
            ->where('status', '!=', VisitStatus::Cancelled->value)
            ->whereBetween('registered_at', [$this->filters->start(), $this->filters->end()])
            ->when($this->filters->unitId, fn (Builder $q, int $id) => $q->where('sim_service_unit_id', $id))
            ->when($this->filters->payerId, fn (Builder $q, int $id) => $q->where('sim_payer_id', $id));
    }

    /**
     * Unit pelayanan yang ditampilkan di rekap (poli & IGD), urut seperti di paket data.
     *
     * @return Collection<int, SimServiceUnit>
     */
    public function queueUnits(): Collection
    {
        return SimServiceUnit::query()
            ->whereIn('type', array_map(fn (ServiceUnitType $t) => $t->value, self::QUEUE_UNIT_TYPES))
            ->when($this->filters->unitId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{total: int, cancelled: int, new_patients: int, returning: int, admitted: int,
     *     by_type: array<string, int>, by_unit: list<array{id: int, name: string, total: int, new: int, admitted: int}>,
     *     by_payer: list<array{id: int, name: string, total: int}>, by_day: array<string, int>}
     */
    public function visitSummary(): array
    {
        $visits = $this->visitQuery()->get(['id', 'sim_patient_id', 'sim_service_unit_id', 'sim_payer_id', 'visit_type', 'registered_at']);

        $firstVisit = SimVisit::query()
            ->where('status', '!=', VisitStatus::Cancelled->value)
            ->whereIn('sim_patient_id', $visits->pluck('sim_patient_id')->unique()->values())
            ->selectRaw('sim_patient_id, min(registered_at) as first_at')
            ->groupBy('sim_patient_id')
            ->pluck('first_at', 'sim_patient_id');

        $isNew = fn (SimVisit $v) => CarbonImmutable::parse((string) $firstVisit[$v->sim_patient_id])->equalTo($v->registered_at);
        $admitted = fn (SimVisit $v) => $v->visit_type === VisitType::Inpatient;

        $cancelled = SimVisit::query()
            ->where('status', VisitStatus::Cancelled->value)
            ->whereBetween('registered_at', [$this->filters->start(), $this->filters->end()])
            ->when($this->filters->unitId, fn (Builder $q, int $id) => $q->where('sim_service_unit_id', $id))
            ->when($this->filters->payerId, fn (Builder $q, int $id) => $q->where('sim_payer_id', $id))
            ->count();

        $byUnit = [];
        $units = $this->queueUnits()->keyBy('id');
        // Unit lain yang punya kunjungan (mis. admisi langsung) tetap ikut dihitung agar total cocok.
        $otherIds = $visits->pluck('sim_service_unit_id')->unique()->diff($units->keys());
        $units = $units->union(SimServiceUnit::query()->whereKey($otherIds->all())->orderBy('id')->get()->keyBy('id'));

        foreach ($units as $unit) {
            $rows = $visits->where('sim_service_unit_id', $unit->id);
            $byUnit[] = [
                'id' => $unit->id,
                'name' => $unit->name,
                'total' => $rows->count(),
                'new' => $rows->filter($isNew)->count(),
                'admitted' => $rows->filter($admitted)->count(),
            ];
        }

        $byPayer = SimPayer::query()
            ->when($this->filters->payerId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->orderBy('id')
            ->get()
            ->map(fn (SimPayer $payer) => [
                'id' => $payer->id,
                'name' => $payer->name,
                'total' => $visits->where('sim_payer_id', $payer->id)->count(),
            ])
            ->all();
        $byPayer = array_values($byPayer);

        $byDay = array_fill_keys($this->filters->dates(), 0);
        foreach ($visits as $visit) {
            $byDay[$visit->registered_at->toDateString()]++;
        }

        $byType = [];
        foreach (VisitType::cases() as $type) {
            $byType[$type->value] = $visits->where('visit_type', $type)->count();
        }

        $new = $visits->filter($isNew)->count();

        return [
            'total' => $visits->count(),
            'cancelled' => $cancelled,
            'new_patients' => $new,
            'returning' => $visits->count() - $new,
            'admitted' => $visits->filter($admitted)->count(),
            'by_type' => $byType,
            'by_unit' => $byUnit,
            'by_payer' => $byPayer,
            'by_day' => $byDay,
        ];
    }

    /**
     * Waktu tunggu = jam mulai dilayani − jam daftar (menit), untuk kunjungan poli & IGD.
     *
     * @return array{count: int, median: ?float, average: ?float, max: ?int, over_60: int,
     *     by_unit: list<array{id: int, name: string, count: int, median: ?float, average: ?float, max: ?int}>}
     */
    public function waitTimes(): array
    {
        $visits = $this->visitQuery()
            ->whereNotNull('started_at')
            ->whereHas('serviceUnit', fn (Builder $q) => $q->whereIn('type', array_map(fn (ServiceUnitType $t) => $t->value, self::QUEUE_UNIT_TYPES)))
            ->get(['id', 'sim_service_unit_id', 'registered_at', 'started_at']);

        $minutes = $visits->mapWithKeys(fn (SimVisit $v) => [$v->id => self::waitMinutes($v)]);

        $byUnit = $this->queueUnits()->map(function (SimServiceUnit $unit) use ($visits, $minutes) {
            $values = array_values($visits->where('sim_service_unit_id', $unit->id)->map(fn (SimVisit $v) => $minutes[$v->id])->all());

            return ['id' => $unit->id, 'name' => $unit->name, ...self::describe($values)];
        })->all();
        $byUnit = array_values($byUnit);

        $all = array_values($minutes->all());

        return [...self::describe($all), 'over_60' => count(array_filter($all, fn (int $m) => $m > 60)), 'by_unit' => $byUnit];
    }

    public static function waitMinutes(SimVisit $visit): int
    {
        if ($visit->started_at === null) {
            return 0;
        }

        return max(0, intdiv($visit->started_at->getTimestamp() - $visit->registered_at->getTimestamp(), 60));
    }

    /**
     * Indikator tempat tidur (Barber-Johnson) untuk periode. Saringan unit & penjamin tidak berlaku:
     * indikator ini menggambarkan pemakaian seluruh tempat tidur fasilitas.
     *
     * @return array{beds: int, days: int, patient_days: int, discharges: int, los_days: int,
     *     bor: ?float, alos: ?float, bto: ?float, toi: ?float, current: array<string, int>}
     */
    public function bedIndicators(): array
    {
        $beds = SimBed::query()->count();
        $days = $this->filters->days();
        $from = $this->filters->from;
        $to = $this->filters->to;

        $admissions = SimAdmission::query()
            ->where('admitted_at', '<=', $this->filters->end())
            ->where(fn (Builder $q) => $q->whereNull('discharged_at')->orWhere('discharged_at', '>=', $this->filters->start()))
            ->get(['id', 'admitted_at', 'discharged_at']);

        $patientDays = 0;
        $discharges = 0;
        $losDays = 0;

        foreach ($admissions as $admission) {
            $patientDays += self::patientDaysWithin($admission->admitted_at, $admission->discharged_at, $this->filters);

            $in = CarbonImmutable::instance($admission->admitted_at)->startOfDay();
            $out = $admission->discharged_at !== null ? CarbonImmutable::instance($admission->discharged_at)->startOfDay() : null;

            if ($out !== null && $out->betweenIncluded($from, $to)) {
                $discharges++;
                $losDays += self::lengthOfStay($in, $out);
            }
        }

        $capacity = $beds * $days;

        return [
            'beds' => $beds,
            'days' => $days,
            'patient_days' => $patientDays,
            'discharges' => $discharges,
            'los_days' => $losDays,
            'bor' => $capacity > 0 ? round($patientDays / $capacity * 100, 1) : null,
            'alos' => $discharges > 0 ? round($losDays / $discharges, 1) : null,
            'bto' => $beds > 0 ? round($discharges / $beds, 2) : null,
            'toi' => $discharges > 0 ? round(($capacity - $patientDays) / $discharges, 1) : null,
            'current' => self::bedStatusNow(),
        ];
    }

    /**
     * Hari perawatan satu admisi di dalam periode: setiap tanggal pasien menempati tempat tidur.
     * Tanggal pulang tidak dihitung, kecuali masuk dan pulang di hari yang sama (= 1 hari).
     * Pasien yang masih dirawat dihitung sampai hari ini.
     */
    public static function patientDaysWithin(CarbonInterface $admittedAt, ?CarbonInterface $dischargedAt, ReportFilters $filters): int
    {
        $in = CarbonImmutable::instance($admittedAt)->startOfDay();
        $out = $dischargedAt !== null ? CarbonImmutable::instance($dischargedAt)->startOfDay() : null;

        $last = match (true) {
            $out === null => CarbonImmutable::today(),
            $out->equalTo($in) => $in,
            default => $out->subDay(),
        };
        $start = $in->max($filters->from);
        $end = $last->min($filters->to);

        return $end->greaterThanOrEqualTo($start) ? (int) $start->diffInDays($end) + 1 : 0;
    }

    /** Lama dirawat = selisih tanggal masuk dan pulang, minimal 1 hari (sama dengan hitungan biaya kamar). */
    public static function lengthOfStay(CarbonInterface $admittedAt, CarbonInterface $dischargedAt): int
    {
        return max(1, (int) CarbonImmutable::instance($admittedAt)->startOfDay()->diffInDays(CarbonImmutable::instance($dischargedAt)->startOfDay()));
    }

    /**
     * Status tempat tidur saat ini (bukan per periode).
     *
     * @return array<string, int>
     */
    public static function bedStatusNow(): array
    {
        $counts = SimBed::query()->get(['id', 'status'])->countBy(fn (SimBed $bed) => $bed->status->value);
        $result = [];

        foreach (BedStatus::cases() as $status) {
            $result[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $result;
    }

    /**
     * Diagnosis utama terverifikasi pada RME final dari kunjungan dalam saringan.
     *
     * @return array{coded: int, rows: list<array{code: string, description: string, total: int, percent: float}>}
     */
    public function topDiagnoses(int $limit = 10): array
    {
        $counts = SimRecordCode::query()
            ->where('kind', CodeKind::Diagnosis->value)
            ->where('is_primary', true)
            ->where('verification_status', VerificationStatus::Verified->value)
            ->whereHas('medicalRecord', fn (Builder $q) => $q
                ->where('status', MedicalRecordStatus::Final->value)
                ->whereHas('visit', fn (Builder $v) => $this->applyVisitFilters($v)))
            ->with('referenceCode:id,code,description')
            ->get(['id', 'reference_code_id'])
            ->groupBy('reference_code_id');

        $coded = $counts->sum(fn (Collection $rows) => $rows->count());

        $rows = $counts
            ->map(function (Collection $rows) use ($coded) {
                /** @var SimRecordCode $first */
                $first = $rows->first();

                return [
                    'code' => (string) $first->referenceCode?->code,
                    'description' => (string) $first->referenceCode?->description,
                    'total' => $rows->count(),
                    'percent' => $coded > 0 ? round($rows->count() / $coded * 100, 1) : 0.0,
                ];
            })
            ->sortBy([['total', 'desc'], ['code', 'asc']])
            ->take($limit)
            ->all();

        return ['coded' => $coded, 'rows' => array_values($rows)];
    }

    /**
     * Pembayaran yang dihitung: tanggal bayar di dalam periode, sesuai unit kunjungan & penjamin tagihan.
     *
     * @return Builder<SimPayment>
     */
    public function paymentQuery(): Builder
    {
        return SimPayment::query()
            ->whereBetween('paid_at', [$this->filters->start(), $this->filters->end()])
            ->when($this->filters->unitId, fn (Builder $q, int $id) => $q->whereHas('bill.visit', fn (Builder $v) => $v->where('sim_service_unit_id', $id)))
            ->when($this->filters->payerId, fn (Builder $q, int $id) => $q->whereHas('bill', fn (Builder $b) => $b->where('sim_payer_id', $id)));
    }

    /**
     * @return array{gross: float, corrections: float, net: float, receipts: int,
     *     by_method: array<string, float>, by_payer: list<array{id: int, name: string, methods: array<string, float>, corrections: float, net: float}>,
     *     by_day: array<string, float>}
     */
    public function revenue(): array
    {
        $payments = $this->paymentQuery()->with('bill:id,sim_payer_id')->get(['id', 'sim_bill_id', 'method', 'amount', 'paid_at']);

        $amount = fn (SimPayment $p) => (float) $p->amount;
        $positive = $payments->filter(fn (SimPayment $p) => (float) $p->amount > 0);
        $negative = $payments->filter(fn (SimPayment $p) => (float) $p->amount < 0);

        $byMethod = [];
        foreach (PaymentMethod::cases() as $method) {
            $byMethod[$method->value] = round((float) $positive->where('method', $method)->sum($amount), 2);
        }

        $byPayer = SimPayer::query()
            ->when($this->filters->payerId, fn (Builder $q, int $id) => $q->whereKey($id))
            ->orderBy('id')
            ->get()
            ->map(function (SimPayer $payer) use ($positive, $negative, $amount) {
                $mine = fn (SimPayment $p) => $p->bill?->sim_payer_id === $payer->id;
                $methods = [];
                foreach (PaymentMethod::cases() as $method) {
                    $methods[$method->value] = round((float) $positive->filter($mine)->where('method', $method)->sum($amount), 2);
                }
                $corrections = round((float) $negative->filter($mine)->sum($amount), 2);

                return [
                    'id' => $payer->id,
                    'name' => $payer->name,
                    'methods' => $methods,
                    'corrections' => $corrections,
                    'net' => round(array_sum($methods) + $corrections, 2),
                ];
            })
            ->all();
        $byPayer = array_values($byPayer);

        $byDay = array_fill_keys($this->filters->dates(), 0.0);
        foreach ($payments as $payment) {
            $byDay[$payment->paid_at->toDateString()] = round($byDay[$payment->paid_at->toDateString()] + (float) $payment->amount, 2);
        }

        $gross = round((float) $positive->sum($amount), 2);
        $corrections = round((float) $negative->sum($amount), 2);

        return [
            'gross' => $gross,
            'corrections' => $corrections,
            'net' => round($gross + $corrections, 2),
            'receipts' => $positive->count(),
            'by_method' => $byMethod,
            'by_payer' => $byPayer,
            'by_day' => $byDay,
        ];
    }

    /**
     * Kelengkapan RME untuk kunjungan selesai dalam saringan.
     *
     * @return array{done: int, checked: int, first_pass: int, first_pass_percent: ?float, final: int, final_percent: ?float,
     *     by_unit: list<array{id: int, name: string, done: int, checked: int, first_pass: int, first_pass_percent: ?float, final: int, final_percent: ?float}>}
     */
    public function recordCompleteness(): array
    {
        $visits = $this->visitQuery()
            ->where('status', VisitStatus::Done->value)
            ->with(['medicalRecord' => fn ($q) => $q->select(['id', 'sim_visit_id', 'status'])->with(['completenessChecks' => fn ($c) => $c->select(['id', 'sim_medical_record_id', 'is_complete', 'checked_at'])->orderBy('checked_at')->orderBy('id')])])
            ->get(['id', 'sim_service_unit_id']);

        $summarize = function (Collection $rows): array {
            $records = $rows->map(fn (SimVisit $v) => $v->medicalRecord)->filter();
            $checked = $records->filter(fn ($r) => $r->completenessChecks->isNotEmpty());
            $firstPass = $checked->filter(fn ($r) => (bool) $r->completenessChecks->first()?->is_complete)->count();
            $final = $records->filter(fn ($r) => $r->status === MedicalRecordStatus::Final)->count();
            $done = $rows->count();

            return [
                'done' => $done,
                'checked' => $checked->count(),
                'first_pass' => $firstPass,
                'first_pass_percent' => $checked->count() > 0 ? round($firstPass / $checked->count() * 100, 1) : null,
                'final' => $final,
                'final_percent' => $done > 0 ? round($final / $done * 100, 1) : null,
            ];
        };

        $units = $this->queueUnits()->keyBy('id');
        $otherIds = $visits->pluck('sim_service_unit_id')->unique()->diff($units->keys());
        $units = $units->union(SimServiceUnit::query()->whereKey($otherIds->all())->orderBy('id')->get()->keyBy('id'));

        $byUnit = array_values($units->map(fn (SimServiceUnit $unit) => [
            'id' => $unit->id,
            'name' => $unit->name,
            ...$summarize($visits->where('sim_service_unit_id', $unit->id)),
        ])->all());

        return [...$summarize($visits), 'by_unit' => $byUnit];
    }

    /**
     * @param  list<int>  $values
     * @return array{count: int, median: ?float, average: ?float, max: ?int}
     */
    public static function describe(array $values): array
    {
        sort($values);
        $count = count($values);

        if ($count === 0) {
            return ['count' => 0, 'median' => null, 'average' => null, 'max' => null];
        }

        $middle = intdiv($count, 2);
        $median = $count % 2 === 1 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;

        return [
            'count' => $count,
            'median' => round((float) $median, 1),
            'average' => round(array_sum($values) / $count, 1),
            'max' => max($values),
        ];
    }
}

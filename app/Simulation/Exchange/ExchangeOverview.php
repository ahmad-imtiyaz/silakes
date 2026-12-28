<?php

namespace App\Simulation\Exchange;

use App\Enums\CodeKind;
use App\Enums\ExchangeStatus;
use App\Enums\ExchangeType;
use App\Enums\VerificationStatus;
use App\Enums\VisitStatus;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimRecordCode;
use App\Models\Simulation\SimVisit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Hitungan dan saringan halaman Pertukaran Data. Dipakai halaman dan ekspor log sekaligus, supaya
 * angka di kartu, daftar, dan berkas ekspor selalu sama.
 */
final class ExchangeOverview
{
    /** Status kirim per kunjungan selesai (kunci = nilai saringan di URL). */
    public const STATES = [
        'terkirim' => ['label' => 'Terkirim', 'tone' => 'success'],
        'gagal' => ['label' => 'Gagal', 'tone' => 'danger'],
        'belum' => ['label' => 'Belum dikirim', 'tone' => 'gray'],
    ];

    /**
     * Kunjungan selesai (hanya itu yang boleh dikirim), disaring status kirim dan kata kunci.
     *
     * @return Builder<SimVisit>
     */
    public static function visits(string $state = '', string $search = ''): Builder
    {
        $search = trim($search);

        return SimVisit::query()
            ->where('status', VisitStatus::Done->value)
            ->when($state === 'terkirim', fn (Builder $q) => $q->whereHas('exchangeLogs', self::sentScope(...)))
            ->when($state === 'gagal', fn (Builder $q) => $q->whereDoesntHave('exchangeLogs', self::sentScope(...))->whereHas('exchangeLogs', self::bundleScope(...)))
            ->when($state === 'belum', fn (Builder $q) => $q->whereDoesntHave('exchangeLogs', self::bundleScope(...)))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('visit_number', 'like', "%{$search}%")
                ->orWhereHas('patient', fn (Builder $p) => $p->where('rm_number', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))));
    }

    /**
     * Kartu jumlah: terkirim + gagal + belum dikirim = semua kunjungan selesai.
     *
     * @return array{done: int, terkirim: int, gagal: int, belum: int, eligibility: int}
     */
    public static function counts(): array
    {
        return [
            'done' => self::visits()->count(),
            'terkirim' => self::visits('terkirim')->count(),
            'gagal' => self::visits('gagal')->count(),
            'belum' => self::visits('belum')->count(),
            'eligibility' => SimExchangeLog::query()->where('type', ExchangeType::Eligibility->value)->count(),
        ];
    }

    /**
     * Status kirim satu kunjungan dari percobaannya (sudah dimuat).
     *
     * @param  Collection<int, SimExchangeLog>|\Illuminate\Support\Collection<int, SimExchangeLog>  $logs
     * @return 'terkirim'|'gagal'|'belum'
     */
    public static function stateOf($logs): string
    {
        return match (true) {
            $logs->contains(fn (SimExchangeLog $log) => $log->succeeded()) => 'terkirim',
            $logs->isNotEmpty() => 'gagal',
            default => 'belum',
        };
    }

    /**
     * Kesiapan diagnosis menurut aturan D-1 dan D-2 penerima tiruan (relasi kode sudah dimuat).
     *
     * @return array{label: string, tone: string, codes: string}
     */
    public static function diagnosisState(SimVisit $visit): array
    {
        $codes = $visit->medicalRecord?->codes
            ->filter(fn (SimRecordCode $c) => $c->kind === CodeKind::Diagnosis && $c->verification_status !== VerificationStatus::Rejected)
            ->sortByDesc('is_primary')
            ->values() ?? collect();
        $list = $codes->map(fn (SimRecordCode $c) => $c->referenceCode->code)->implode(', ');

        return match (true) {
            ! $codes->contains('is_primary', true) => ['label' => 'Belum dikode', 'tone' => 'danger', 'codes' => $list],
            $codes->contains(fn (SimRecordCode $c) => $c->verification_status !== VerificationStatus::Verified) => ['label' => 'Belum diverifikasi', 'tone' => 'warning', 'codes' => $list],
            default => ['label' => 'Terverifikasi', 'tone' => 'success', 'codes' => $list],
        };
    }

    /**
     * Log pengiriman dan cek kepesertaan, disaring jenis, hasil, dan tanggal percobaan.
     *
     * @param  array{type?: string, status?: string, from?: string, to?: string}  $filters
     * @return Builder<SimExchangeLog>
     */
    public static function logs(array $filters): Builder
    {
        $type = ExchangeType::tryFrom($filters['type'] ?? '');
        $status = ExchangeStatus::tryFrom($filters['status'] ?? '');
        $from = self::date($filters['from'] ?? '');
        $to = self::date($filters['to'] ?? '');

        return SimExchangeLog::query()
            ->with(['patient:id,rm_number,name', 'sender:id,name'])
            ->when($type, fn (Builder $q) => $q->where('type', $type?->value))
            ->when($status, fn (Builder $q) => $q->where('status', $status?->value))
            ->when($from, fn (Builder $q) => $q->where('created_at', '>=', $from?->startOfDay()))
            ->when($to, fn (Builder $q) => $q->where('created_at', '<=', $to?->endOfDay()))
            ->latest('id');
    }

    /**
     * Keterangan saringan log untuk berkas ekspor.
     *
     * @param  array{type?: string, status?: string, from?: string, to?: string}  $filters
     * @return array{type: string, status: string, period: string}
     */
    public static function logFilterLabels(array $filters): array
    {
        $from = self::date($filters['from'] ?? '');
        $to = self::date($filters['to'] ?? '');

        return [
            'type' => ExchangeType::tryFrom($filters['type'] ?? '')?->label() ?? 'Semua jenis',
            'status' => ExchangeStatus::tryFrom($filters['status'] ?? '')?->label() ?? 'Semua hasil',
            'period' => match (true) {
                $from !== null && $to !== null => $from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y'),
                $from !== null => 'Sejak '.$from->translatedFormat('d M Y'),
                $to !== null => 'Sampai '.$to->translatedFormat('d M Y'),
                default => 'Semua tanggal',
            },
        ];
    }

    private static function date(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $value);

        return $date === null ? null : $date->startOfDay();
    }

    /** @param  Builder<SimExchangeLog>  $q */
    private static function bundleScope(Builder $q): void
    {
        $q->where('type', ExchangeType::VisitBundle->value);
    }

    /** @param  Builder<SimExchangeLog>  $q */
    private static function sentScope(Builder $q): void
    {
        $q->where('type', ExchangeType::VisitBundle->value)->where('status', ExchangeStatus::Success->value);
    }
}

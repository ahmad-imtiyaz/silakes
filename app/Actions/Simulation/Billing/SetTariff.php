<?php

namespace App\Actions\Simulation\Billing;

use App\Enums\BedClass;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimTariff;
use App\Simulation\SimContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Bagian Keuangan menetapkan tarif baru yang berlaku mulai tanggal tertentu (dokumen Bu Arum,
 * U-05B "Akun, pusat biaya, dan tarif"). Tarif lama ditutup sehari sebelumnya, jadi riwayat
 * periode tetap utuh. Tagihan yang sudah tercatat tidak berubah karena harganya dibekukan
 * saat layanan diberikan.
 */
class SetTariff
{
    public const MAX_AMOUNT = 1_000_000_000;

    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $input  serviceTypeId, payerId?, bedClass?, amount, validFrom (Y-m-d), reason
     */
    public function handle(array $input): SimTariff
    {
        $this->sim->authorize(SimAbility::ManageTariffs);

        $data = Validator::make($input, [
            'serviceTypeId' => ['required', 'integer'],
            'payerId' => ['nullable', 'integer'],
            'bedClass' => ['nullable', Rule::enum(BedClass::class)],
            'amount' => ['required', 'integer', 'min:0', 'max:'.self::MAX_AMOUNT],
            'validFrom' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'reason' => ['required', 'string', 'min:5', 'max:300'],
        ], [
            'amount.required' => 'Isi tarif baru.',
            'amount.integer' => 'Tarif ditulis dalam rupiah tanpa titik atau koma.',
            'validFrom.after_or_equal' => 'Tarif baru berlaku paling cepat hari ini. Tarif masa lalu tidak boleh diubah.',
            'reason.required' => 'Tulis alasan perubahan tarif.',
            'reason.min' => 'Alasan minimal 5 karakter.',
        ], [
            'amount' => 'tarif',
            'validFrom' => 'tanggal berlaku',
            'reason' => 'alasan',
        ])->validate();

        $serviceType = SimServiceType::query()->findOrFail((int) $data['serviceTypeId']);
        $payer = filled($data['payerId'] ?? null) ? SimPayer::query()->findOrFail((int) $data['payerId']) : null;
        $bedClass = filled($data['bedClass'] ?? null) ? BedClass::from($data['bedClass']) : null;
        $validFrom = Carbon::createFromFormat('Y-m-d', $data['validFrom'])->startOfDay();
        $amount = (int) $data['amount'];

        return DB::transaction(function () use ($serviceType, $payer, $bedClass, $validFrom, $amount, $data): SimTariff {
            $sameScope = SimTariff::query()
                ->where('sim_service_type_id', $serviceType->id)
                ->where('sim_payer_id', $payer?->id)
                ->where('bed_class', $bedClass?->value)
                ->lockForUpdate()
                ->orderByDesc('valid_from')
                ->get();

            $latest = $sameScope->first();
            $scope = self::scopeLabel($payer, $bedClass);
            $date = $validFrom->translatedFormat('d M Y');

            if ($latest !== null && $latest->valid_from->gt($validFrom)) {
                throw new BusinessRuleException("Sudah ada tarif {$serviceType->name} ({$scope}) yang mulai berlaku {$latest->valid_from->translatedFormat('d M Y')}. Tarif baru harus mulai sesudah tanggal itu.");
            }

            if ($latest !== null && (int) $latest->amount === $amount && ($latest->valid_to === null || $latest->valid_to->gte($validFrom))) {
                throw new BusinessRuleException('Tarif baru sama dengan tarif yang sedang berlaku.');
            }

            $old = $latest !== null && ($latest->valid_to === null || $latest->valid_to->gte($validFrom)) ? (int) $latest->amount : null;

            if ($latest !== null && $latest->valid_from->equalTo($validFrom)) {
                // Koreksi tarif yang dibuat untuk tanggal yang sama (mis. salah ketik).
                $latest->update(['amount' => $amount]);
                $tariff = $latest;
            } else {
                if ($latest !== null && ($latest->valid_to === null || $latest->valid_to->gte($validFrom))) {
                    $latest->update(['valid_to' => $validFrom->copy()->subDay()]);
                }

                $tariff = SimTariff::query()->create([
                    'sim_service_type_id' => $serviceType->id,
                    'sim_payer_id' => $payer?->id,
                    'bed_class' => $bedClass,
                    'amount' => $amount,
                    'valid_from' => $validFrom,
                ]);
            }

            $change = $old === null ? 'ditetapkan '.rupiah($amount) : rupiah($old).' → '.rupiah($amount);

            $this->sim->activity->log(
                'tariff_changed',
                "Tarif {$serviceType->name} ({$scope}) {$change} mulai {$date}",
                $tariff,
                ['service_type' => $serviceType->code, 'scope' => $scope, 'old_amount' => $old, 'new_amount' => $amount, 'valid_from' => $validFrom->toDateString()],
                $data['reason'],
            );

            return $tariff;
        });
    }

    public static function scopeLabel(?SimPayer $payer, ?BedClass $bedClass): string
    {
        return implode(' · ', [$payer->name ?? 'Semua penjamin', $bedClass?->label() ?? 'Semua kelas']);
    }
}

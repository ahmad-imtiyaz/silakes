<?php

namespace App\Simulation;

use App\Enums\BedClass;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimTariff;
use Carbon\CarbonInterface;

/**
 * Mencari tarif yang berlaku untuk satu layanan pada satu waktu.
 *
 * Urutan prioritas: tarif khusus penjamin > tarif umum; tarif khusus kelas > tarif semua kelas;
 * bila masih ada beberapa, pakai yang mulai berlaku paling akhir.
 * Harga hasil pencarian ini DIBEKUKAN ke transaksi (unit_price), jadi perubahan tarif
 * di kemudian hari tidak mengubah tagihan lama.
 */
class TariffResolver
{
    public function resolve(SimServiceType $serviceType, ?SimPayer $payer, ?BedClass $bedClass, CarbonInterface $at): SimTariff
    {
        $tariff = self::pick(
            SimTariff::query()->where('sim_service_type_id', $serviceType->id)->get(),
            $serviceType->id,
            $payer?->id,
            $bedClass,
            $at,
        );

        if ($tariff === null) {
            $class = $bedClass !== null ? " ({$bedClass->label()})" : '';

            throw new BusinessRuleException("Tarif layanan \"{$serviceType->name}\"{$class} belum diatur untuk tanggal {$at->translatedFormat('d M Y')}.");
        }

        return $tariff;
    }

    /**
     * Aturan pemilihan tarif yang sama, dijalankan pada daftar tarif yang sudah dimuat
     * (dipakai juga saat mengisi riwayat paket data secara massal).
     *
     * @param  iterable<SimTariff>  $tariffs
     */
    public static function pick(iterable $tariffs, int $serviceTypeId, ?int $payerId, ?BedClass $bedClass, CarbonInterface $at): ?SimTariff
    {
        $date = $at->toDateString();

        return collect($tariffs)
            ->filter(fn (SimTariff $t) => $t->sim_service_type_id === $serviceTypeId
                && $t->valid_from->toDateString() <= $date
                && ($t->valid_to === null || $t->valid_to->toDateString() >= $date)
                && ($t->sim_payer_id === null || $t->sim_payer_id === $payerId)
                && ($t->bed_class === null || $t->bed_class === $bedClass))
            ->sortByDesc(fn (SimTariff $t) => [
                $t->sim_payer_id !== null ? 1 : 0,
                $t->bed_class !== null ? 1 : 0,
                $t->valid_from->timestamp,
            ])
            ->first();
    }
}

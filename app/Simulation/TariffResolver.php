<?php

namespace App\Simulation;

use App\Enums\BedClass;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimTariff;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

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
        $date = $at->toDateString();

        $tariff = SimTariff::query()
            ->where('sim_service_type_id', $serviceType->id)
            ->whereDate('valid_from', '<=', $date)
            ->where(fn (Builder $q) => $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $date))
            ->where(fn (Builder $q) => $q->whereNull('sim_payer_id')->orWhere('sim_payer_id', $payer?->id))
            ->where(fn (Builder $q) => $q->whereNull('bed_class')->orWhere('bed_class', $bedClass?->value))
            ->get()
            ->sortByDesc(fn (SimTariff $t) => [
                $t->sim_payer_id !== null ? 1 : 0,
                $t->bed_class !== null ? 1 : 0,
                $t->valid_from->timestamp,
            ])
            ->first();

        if ($tariff === null) {
            $class = $bedClass !== null ? " ({$bedClass->label()})" : '';

            throw new BusinessRuleException("Tarif layanan \"{$serviceType->name}\"{$class} belum diatur untuk tanggal {$at->translatedFormat('d M Y')}.");
        }

        return $tariff;
    }
}

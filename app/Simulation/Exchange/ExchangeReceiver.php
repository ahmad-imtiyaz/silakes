<?php

namespace App\Simulation\Exchange;

/**
 * Penerima pesan pertukaran data U-03. Isinya saat ini hanya MockExchangeReceiver (respons tiruan).
 * Sandbox resmi kelak cukup menjadi isi kedua, dan hanya ditambahkan atas permintaan eksplisit
 * (AGENT.md §2 butir 4, dokumen Bu Arum: "Sandbox SATUSEHAT dapat ditambahkan untuk kelas yang membutuhkan").
 */
interface ExchangeReceiver
{
    /**
     * Terima satu paket data kunjungan (pasien, kunjungan, diagnosis). Semua atau tidak sama sekali.
     *
     * @param  array<string, mixed>  $message
     */
    public function receiveVisitBundle(array $message): ExchangeResult;

    /** Cek kepesertaan JKN untuk satu nomor kartu. */
    public function checkEligibility(string $cardNumber): ExchangeResult;
}

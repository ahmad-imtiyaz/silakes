<?php

namespace App\Simulation\Exchange;

use App\Enums\ExchangeStatus;

/**
 * Jawaban penerima atas satu percobaan: status, ringkasan untuk daftar log, dan isi respons lengkap.
 */
final readonly class ExchangeResult
{
    /**
     * @param  array<string, mixed>  $response
     */
    public function __construct(public ExchangeStatus $status, public string $summary, public array $response) {}
}

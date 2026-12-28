<?php

namespace App\Simulation\Exchange;

use App\Enums\ExchangeType;
use App\Enums\SimRole;
use App\Models\Simulation\SimExchangeLog;
use App\Models\Simulation\SimFacility;
use App\Simulation\Datasets\RsuSehatBersamaDataset;

/**
 * Ekspor "log pengiriman" U-03 (dokumen Bu Arum, keluaran: "Contoh pemetaan dan log pengiriman").
 * Saringannya sama dengan tab Log di halaman Pertukaran Data; label simulasi di atas dan bawah.
 */
final class ExchangeLogExporter
{
    public const COLUMNS = ['Waktu', 'Jenis', 'Rujukan', 'No. RM', 'Nama pasien', 'Hasil', 'Ringkasan', 'ID tiruan', 'Petugas', 'Peran simulasi'];

    /** Indeks baris judul kolom (setelah 8 baris keterangan). */
    public const HEADER_INDEX = 8;

    /**
     * @param  array{type?: string, status?: string, from?: string, to?: string}  $filters
     * @return list<list<string|int|float|null>>
     */
    public static function lines(array $filters): array
    {
        $labels = ExchangeOverview::logFilterLabels($filters);
        $logs = ExchangeOverview::logs($filters)->get();

        $lines = [
            [RsuSehatBersamaDataset::LABEL],
            ['Log pengiriman', 'Demo pertukaran data dengan respons tiruan (tanpa sambungan ke luar aplikasi)'],
            ['Fasilitas (fiktif)', (string) SimFacility::query()->orderBy('id')->value('name')],
            ['Saringan', "{$labels['type']} · {$labels['status']} · {$labels['period']}"],
            ['Jumlah baris', $logs->count()],
            ['Diunduh', now()->translatedFormat('d M Y H:i')],
            [],
            [],
            self::COLUMNS,
        ];

        foreach ($logs as $log) {
            $lines[] = self::rowLine($log);
        }

        $lines[] = [];
        $lines[] = [RsuSehatBersamaDataset::LABEL];

        return $lines;
    }

    /**
     * @return list<string|null>
     */
    private static function rowLine(SimExchangeLog $log): array
    {
        return [
            $log->created_at?->translatedFormat('d M Y H:i:s'),
            $log->type->label(),
            $log->reference,
            $log->patient?->rm_number,
            $log->patient?->name,
            $log->type === ExchangeType::Eligibility && $log->succeeded() ? 'Dijawab' : $log->status->label(),
            $log->summary,
            self::encounterId($log),
            $log->sender?->name,
            SimRole::tryFrom((string) $log->sim_role)?->label(),
        ];
    }

    /** ID tiruan kunjungan bila terkirim. */
    public static function encounterId(SimExchangeLog $log): ?string
    {
        $id = $log->response['parts']['encounter']['id'] ?? null;

        return is_string($id) ? $id : null;
    }
}

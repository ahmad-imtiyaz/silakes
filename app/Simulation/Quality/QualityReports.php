<?php

namespace App\Simulation\Quality;

use App\Enums\QualityPeriodType;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityMeasurement;
use App\Models\SimWorkspace;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Cetakan & ekspor U-04 bagian indikator: master indikator dalam format berkas Bu Arum (bisa diimpor ulang),
 * daftar pengukuran per periode, dan lembar pengumpulan data dari paket.
 */
final class QualityReports
{
    public const MEASUREMENT_HEADERS = ['Kode', 'Nama indikator', 'Unit sumber', 'Periode', 'Mulai', 'Selesai', 'Sumber', 'Data A (pembilang)', 'Data B (penyebut)', 'Data lengkap', 'Target', 'Capaian', 'Status capaian', 'Status validasi', 'Catatan'];

    /**
     * Baris master dengan 14 kolom Bu Arum (operator ≥/≤, kategori INM/Internal simulasi, periode Bulanan/Semesteran).
     *
     * @return list<list<string|float>>
     */
    public static function masterRows(): array
    {
        return SimQualityIndicator::query()->with('unit')->orderBy('position')->orderBy('code')->get()
            ->map(fn (SimQualityIndicator $i) => [
                $i->code,
                $i->unit->name,
                $i->name,
                $i->category->masterText(),
                $i->target_operator->symbol(),
                (float) $i->target_value,
                $i->unit_label,
                $i->period_type === QualityPeriodType::Semester ? 'Semesteran' : 'Bulanan',
                $i->numerator_definition,
                $i->denominator_definition,
                $i->formula_text,
                (string) $i->data_source,
                (string) $i->definition,
                (string) $i->target_reference,
            ])->all();
    }

    /** CSV seperti berkas Bu Arum: UTF-8 dengan BOM, pemisah koma, desimal titik. */
    public static function masterCsv(string $fileName): StreamedResponse
    {
        $rows = self::masterRows();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_values(QualityMasterTemplate::HEADERS), ',', '"', '');
            foreach ($rows as $row) {
                $row[5] = rtrim(rtrim(number_format((float) $row[5], 2, '.', ''), '0'), '.');
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Excel: baris 1 label simulasi (dilewati saat impor ulang), baris 2 judul kolom Bu Arum. */
    public static function masterXlsx(string $fileName): BinaryFileResponse
    {
        $base = (string) tempnam(sys_get_temp_dir(), 'qmx');
        @unlink($base);
        $path = $base.'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Master Indikator');
        $writer->addRow(Row::fromValues([RsuSehatBersamaDataset::LABEL]));
        $writer->addRow(Row::fromValues(array_values(QualityMasterTemplate::HEADERS)));
        foreach (self::masterRows() as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return response()->download($path, $fileName)->deleteFileAfterSend();
    }

    /**
     * Pengukuran pada satu bulan (indikator bulanan) dan semester yang memuat bulan itu (indikator semesteran).
     *
     * @return Collection<int, SimQualityMeasurement>
     */
    public static function measurements(QualityPeriod $month, QualityPeriod $semester): Collection
    {
        return SimQualityMeasurement::query()
            ->with(['indicator', 'unit'])
            ->where(fn ($q) => $q->whereDate('period_start', $month->start->toDateString())->orWhereDate('period_start', $semester->start->toDateString()))
            ->get()
            ->filter(fn (SimQualityMeasurement $m) => $m->period_start->toDateString() === ($m->indicator->period_type === QualityPeriodType::Semester ? $semester : $month)->key())
            ->sortBy(fn (SimQualityMeasurement $m) => sprintf('%05d-%s', $m->indicator->position, $m->unit->name))
            ->values();
    }

    /**
     * @param  Collection<int, SimQualityMeasurement>  $measurements
     * @return list<list<string|int|float|null>>
     */
    public static function measurementLines(Collection $measurements, string $title): array
    {
        $lines = [[RsuSehatBersamaDataset::LABEL], [$title], [], self::MEASUREMENT_HEADERS];
        foreach ($measurements as $m) {
            $period = QualityPeriod::fromStart($m->indicator->period_type, $m->period_start);
            $lines[] = [
                $m->indicator->code,
                $m->indicator->name,
                $m->unit->name,
                $period->label(),
                $m->period_start->format('Y-m-d'),
                $m->period_end->format('Y-m-d'),
                $m->source->label(),
                $m->numerator === null ? null : (float) $m->numerator,
                $m->denominator === null ? null : (float) $m->denominator,
                $m->data_complete ? 'Ya' : 'Belum',
                $m->target_operator->symbol().' '.rtrim(rtrim(number_format((float) $m->target_value, 2, ',', '.'), '0'), ','),
                $m->result === null ? null : round((float) $m->result, 2),
                $m->outcome->label(),
                $m->status->label(),
                $m->note,
            ];
        }

        return $lines;
    }

    /**
     * Lembar pengumpulan data dari paket (payload quality.collection_sheet).
     *
     * @return list<array{code: string, unit: string, text: string}>
     */
    public static function collectionSheet(SimWorkspace $workspace): array
    {
        return array_values(array_filter(
            (array) ($workspace->datasetPayload()['quality']['collection_sheet'] ?? []),
            fn ($row) => is_array($row) && isset($row['code'], $row['text']),
        ));
    }

    /**
     * Kartu kasus latihan insiden dari paket (tanpa jawaban), mis. KASUS-U04-01.
     *
     * @return array{code: string, title: string, unit: string, time: string, text: list<string>}|null
     */
    public static function incidentCase(SimWorkspace $workspace): ?array
    {
        $case = $workspace->datasetPayload()['quality']['safety']['incident_case'] ?? null;

        return is_array($case) ? $case : null;
    }

    /**
     * Kasus latihan FMEA dari paket (proses + langkah), mis. alur pelabelan berkas.
     *
     * @return array<string, array{process: string, scope: string, team: string, steps: list<string>, change_in_days: int}>
     */
    public static function fmeaCases(SimWorkspace $workspace): array
    {
        $cases = $workspace->datasetPayload()['quality']['safety']['fmea_cases'] ?? [];

        return is_array($cases) ? $cases : [];
    }
}

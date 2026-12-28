<?php

namespace App\Simulation\Imports\Templates;

use App\Enums\ImportErrorKind;
use App\Enums\ReferenceCodeSystem;
use App\Enums\ServiceUnitType;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\Imports\ImportCheckContext;
use App\Simulation\Imports\ImportColumn;
use App\Simulation\Imports\ImportDateTime;
use App\Simulation\Imports\ImportTemplateDefinition;

/**
 * Templat "Kunjungan Rawat Jalan & IGD": satu baris = satu kunjungan dari sumber di luar aplikasi
 * (mis. register manual satu bulan). Rancangan: docs/erd/09-u03-impor-validasi.md.
 *
 * @phpstan-import-type ImportError from ImportTemplateDefinition
 */
final class VisitImportTemplate implements ImportTemplateDefinition
{
    public function label(): string
    {
        return 'Kunjungan Rawat Jalan & IGD';
    }

    public function description(): string
    {
        return 'Satu baris = satu kunjungan pasien ke poli atau IGD, mis. dari register manual satu bulan.';
    }

    public function identifierKey(): string
    {
        return 'no_kunjungan';
    }

    public function columns(): array
    {
        return [
            new ImportColumn('no_kunjungan', 'No. kunjungan', true,
                'Nomor kunjungan dari sumber data. Pengenal unik setiap baris.',
                'Teks, maks. 30 karakter', 'RJ-2701-001',
                'Tidak boleh sama dengan baris lain di berkas, dan tidak boleh sudah ada di impor lain yang sudah final.',
                30, ['nomorkunjungan', 'nokj', 'nomorkj']),
            new ImportColumn('no_rm', 'No. RM', true,
                'Nomor rekam medis pasien.',
                'SIM-000000', 'SIM-000001',
                'Harus berpola SIM- diikuti 6 angka, dan harus ada di Indeks Pasien kelompok (relasi ke data pasien).',
                20, ['nomorrm', 'norekammedis', 'nomorrekammedis', 'rm']),
            new ImportColumn('nama_pasien', 'Nama pasien', false,
                'Nama pasien, untuk membantu mencocokkan dengan Indeks Pasien.',
                'Teks, maks. 100 karakter', 'Ahmad Fauzi',
                'Tidak diperiksa (hanya keterangan).',
                100, ['nama', 'namalengkap']),
            new ImportColumn('waktu_daftar', 'Waktu daftar', true,
                'Tanggal dan jam pasien mendaftar.',
                'HH/BB/TTTT JJ:MM atau TTTT-BB-HH JJ:MM, atau sel tanggal Excel', '05/01/2027 08:40',
                'Tanggal harus benar (mis. 30/02 ditolak) dan berada di dalam periode laporan.',
                30, ['tanggaldaftar', 'tanggaljamdaftar', 'tgldaftar', 'jamdaftar']),
            new ImportColumn('waktu_dilayani', 'Waktu dilayani', false,
                'Tanggal dan jam pasien mulai dilayani. Dipakai menghitung waktu tunggu.',
                'Sama dengan waktu daftar', '05/01/2027 09:05',
                'Tidak boleh lebih awal dari waktu daftar (urutan tanggal). Boleh berbeda hari, mis. pasien IGD yang daftar 23:50 dan dilayani 00:10.',
                30, ['tanggaldilayani', 'tanggaljamdilayani', 'tgldilayani', 'jamdilayani', 'mulaidilayani']),
            new ImportColumn('kode_unit', 'Kode unit', true,
                'Unit layanan tujuan (poli atau IGD).',
                'Kode unit layanan', 'POLI-UMUM',
                'Harus ada di Data Induk (unit bertipe poli atau IGD).',
                20, ['unit', 'kodepoli', 'poli']),
            new ImportColumn('kode_penjamin', 'Kode penjamin', true,
                'Penjamin biaya pelayanan.',
                'Kode penjamin', 'JKN',
                'Harus ada di Data Induk.',
                20, ['penjamin', 'carabayar']),
            new ImportColumn('kode_diagnosis', 'Kode diagnosis', true,
                'Diagnosis utama kunjungan (kode latihan).',
                'Kode diagnosis latihan', 'J06.9',
                'Harus ada di daftar kode referensi latihan.',
                20, ['diagnosis', 'kodeicd', 'icd', 'kodediagnosa', 'diagnosa']),
        ];
    }

    public function lookups(): array
    {
        $upper = fn (iterable $pairs): array => collect($pairs)->mapWithKeys(fn ($name, $code) => [mb_strtoupper((string) $code) => (string) $name])->all();

        return [
            'unit' => $upper(SimServiceUnit::query()
                ->whereIn('type', [ServiceUnitType::OutpatientClinic->value, ServiceUnitType::Emergency->value])
                ->orderBy('id')->pluck('name', 'code')),
            'payer' => $upper(SimPayer::query()->orderBy('id')->pluck('name', 'code')),
            'diagnosis' => $upper(ReferenceCode::query()
                ->where('system', ReferenceCodeSystem::DiagnosisPractice->value)
                ->orderBy('code')->pluck('description', 'code')),
            'patient' => $upper(SimPatient::query()->orderBy('rm_number')->pluck('name', 'rm_number')),
        ];
    }

    public function referenceLists(array $lookups): array
    {
        return [
            ['title' => 'Unit layanan (poli & IGD)', 'column' => 'kode_unit', 'items' => $lookups['unit'] ?? []],
            ['title' => 'Penjamin', 'column' => 'kode_penjamin', 'items' => $lookups['payer'] ?? []],
            ['title' => 'Kode diagnosis latihan', 'column' => 'kode_diagnosis', 'items' => $lookups['diagnosis'] ?? []],
        ];
    }

    public function notes(): array
    {
        return [
            'Pengenal unik: No. kunjungan. Satu nomor hanya boleh muncul sekali di berkas dan belum pernah diimpor di impor lain yang sudah final.',
            'Format tanggal: HH/BB/TTTT JJ:MM (mis. 05/01/2027 08:40) atau TTTT-BB-HH JJ:MM (2027-01-05 08:40). Sel tanggal Excel juga diterima.',
            'Periode laporan: dipilih saat mengunggah (satu bulan). Waktu daftar setiap baris harus berada di dalam periode itu.',
            'Kode unit, penjamin, dan diagnosis harus sama dengan daftar kode referensi (huruf besar/kecil tidak dibedakan).',
            'Judul kolom boleh sedikit berbeda, mis. "No. RM" atau "NO RM". Lembar selain lembar pertama tidak dibaca.',
        ];
    }

    public function validate(array $data, ImportCheckContext $context): array
    {
        $errors = [];
        $value = fn (string $key): string => trim($data[$key] ?? '');
        $error = function (string $column, ImportErrorKind $kind, string $message) use (&$errors): void {
            $errors[] = ['column' => $column, 'kind' => $kind->value, 'message' => $message];
        };

        foreach ($this->columns() as $column) {
            $text = $value($column->key);

            if ($text === '') {
                if ($column->required) {
                    $error($column->key, ImportErrorKind::Empty, "{$column->label} wajib diisi.");
                }

                continue;
            }

            if (mb_strlen($text) > $column->maxLength) {
                $error($column->key, ImportErrorKind::InvalidFormat, "{$column->label} paling banyak {$column->maxLength} karakter.");
            }
        }

        $rm = mb_strtoupper($value('no_rm'));
        if ($rm !== '') {
            if (preg_match('/^SIM-\d{6}$/', $rm) !== 1) {
                $error('no_rm', ImportErrorKind::InvalidFormat, "No. RM \"{$value('no_rm')}\" harus berpola SIM-000000 (SIM- diikuti 6 angka).");
            } elseif (! $context->has('patient', $rm)) {
                $error('no_rm', ImportErrorKind::BrokenRelation, "No. RM {$rm} tidak ditemukan di Indeks Pasien.");
            }
        }

        $registered = null;
        if ($value('waktu_daftar') !== '') {
            $registered = ImportDateTime::parse($value('waktu_daftar'));

            if ($registered === null) {
                $error('waktu_daftar', ImportErrorKind::InvalidFormat, "Waktu daftar \"{$value('waktu_daftar')}\" tidak valid. Tulis HH/BB/TTTT JJ:MM, mis. 05/01/2027 08:40.");
            } elseif (! $context->inPeriod($registered)) {
                $error('waktu_daftar', ImportErrorKind::OutOfPeriod, 'Waktu daftar '.ImportDateTime::format($registered).' di luar periode laporan ('.$context->periodLabel().').');
            }
        }

        if ($value('waktu_dilayani') !== '') {
            $served = ImportDateTime::parse($value('waktu_dilayani'));

            if ($served === null) {
                $error('waktu_dilayani', ImportErrorKind::InvalidFormat, "Waktu dilayani \"{$value('waktu_dilayani')}\" tidak valid. Tulis HH/BB/TTTT JJ:MM, mis. 05/01/2027 09:05.");
            } elseif ($registered !== null && $served->lessThan($registered)) {
                $error('waktu_dilayani', ImportErrorKind::DateOrder, 'Waktu dilayani ('.ImportDateTime::format($served).') lebih awal dari waktu daftar ('.ImportDateTime::format($registered).').');
            }
        }

        foreach (['kode_unit' => ['unit', 'Kode unit', 'tidak ada di Data Induk (poli/IGD)'], 'kode_penjamin' => ['payer', 'Kode penjamin', 'tidak ada di Data Induk'], 'kode_diagnosis' => ['diagnosis', 'Kode diagnosis', 'tidak ada di daftar kode referensi latihan']] as $key => [$lookup, $label, $reason]) {
            if ($value($key) !== '' && ! $context->has($lookup, $value($key))) {
                $error($key, ImportErrorKind::InvalidCode, "{$label} \"{$value($key)}\" {$reason}. Lihat Kamus Data › Kode referensi.");
            }
        }

        return $errors;
    }
}

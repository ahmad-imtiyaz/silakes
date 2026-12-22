<?php

namespace App\Simulation;

use App\Enums\VisitType;
use App\Models\Simulation\SimVisit;

/**
 * Formulir RME latihan dan daftar cek kelengkapannya (assembling / analisis kuantitatif).
 *
 * Isi klinis hanyalah TEKS LATIHAN fiktif. Aplikasi tidak menilai, menyarankan, atau
 * menghitung apa pun secara klinis (AGENT.md §2.3); yang dilatih adalah kelengkapan administrasi.
 */
final class MedicalRecordForm
{
    /**
     * Isian teks formulir. Ringkasan pulang hanya untuk kunjungan yang dirawat inap.
     */
    public const TEXT_FIELDS = [
        'complaint' => 'Anamnesis / keluhan utama',
        'examination' => 'Hasil pemeriksaan',
        'diagnosis_text' => 'Diagnosis (ditulis pengisi)',
        'procedure_text' => 'Tindakan',
        'plan' => 'Rencana / edukasi',
        'discharge_summary' => 'Ringkasan pulang',
        'provider_name' => 'Nama petugas pengisi',
    ];

    public const SIGNED_LABEL = 'Pengesahan (tanda tangan petugas, simulasi)';

    /**
     * Butir cek kelengkapan. Kuncinya dipakai juga oleh jebakan paket data (checklist_item).
     */
    public const CHECKLIST = [
        'identity' => 'Identitas pasien (nama, No. RM, tanggal lahir) tercantum',
        'service_time' => 'Tanggal dan jam pelayanan tercantum',
        'complaint' => 'Anamnesis / keluhan diisi',
        'examination' => 'Hasil pemeriksaan diisi',
        'diagnosis' => 'Diagnosis ditulis',
        'provider' => 'Nama petugas pengisi tercantum',
        'signature' => 'Pengesahan (tanda tangan) petugas ada',
        'discharge_summary' => 'Ringkasan pulang diisi (rawat inap)',
    ];

    /**
     * @return array<string, string>
     */
    public static function textFields(SimVisit $visit): array
    {
        $fields = self::TEXT_FIELDS;

        if (! self::isInpatient($visit)) {
            unset($fields['discharge_summary']);
        }

        return $fields;
    }

    /**
     * @return array<string, string>
     */
    public static function checklist(SimVisit $visit): array
    {
        $items = self::CHECKLIST;

        if (! self::isInpatient($visit)) {
            unset($items['discharge_summary']);
        }

        return $items;
    }

    /**
     * Rapikan isian: hanya kunci yang dikenal, teks dipangkas, pengesahan jadi boolean.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string|bool|null>
     */
    public static function normalize(array $input, SimVisit $visit): array
    {
        $form = [];

        foreach (array_keys(self::textFields($visit)) as $key) {
            $value = trim((string) ($input[$key] ?? ''));
            $form[$key] = $value === '' ? null : $value;
        }

        $form['signed'] = (bool) ($input['signed'] ?? false);

        return $form;
    }

    public static function label(string $key): string
    {
        return $key === 'signed' ? self::SIGNED_LABEL : (self::TEXT_FIELDS[$key] ?? $key);
    }

    public static function isInpatient(SimVisit $visit): bool
    {
        return $visit->visit_type === VisitType::Inpatient;
    }
}

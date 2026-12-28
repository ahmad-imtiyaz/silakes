<?php

namespace App\Simulation\Exchange;

use App\Enums\ExchangeStatus;
use App\Simulation\CurrentWorkspace;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Penerima tiruan (dokumen Bu Arum: "Gunakan respons tiruan"). Hidup di dalam aplikasi, tidak
 * pernah membuka sambungan ke luar, dan aturannya tetap sehingga hasilnya sama setiap kali.
 *
 * Aturan paket kunjungan (docs/erd/10-u03-pertukaran-data.md):
 * P-1 NIK 16 angka · P-2 identitas lengkap · K-1 dokter · K-2 waktu selesai valid ·
 * D-1 ada diagnosis utama · D-2 semua kode diagnosis sudah diverifikasi.
 * Semua pelanggaran dilaporkan sekaligus; satu pelanggaran saja membuat seluruh paket ditolak.
 */
final class MockExchangeReceiver implements ExchangeReceiver
{
    public const NOTE = 'Respons tiruan – tidak ada data yang dikirim keluar aplikasi.';

    public const PARTS = ['patient', 'encounter', 'conditions'];

    public function __construct(private CurrentWorkspace $current) {}

    public function receiveVisitBundle(array $message): ExchangeResult
    {
        /** @var Collection<int, array<string, mixed>> $resources */
        $resources = collect((array) ($message['entry'] ?? []))->map(fn ($entry) => (array) (is_array($entry) ? ($entry['resource'] ?? []) : []));
        $patient = (array) $resources->firstWhere('resourceType', 'Patient');
        $encounter = (array) $resources->firstWhere('resourceType', 'Encounter');
        $conditions = $resources->where('resourceType', 'Condition')->values();

        $errors = ['patient' => [], 'encounter' => [], 'conditions' => []];

        // Pasien
        $nik = (string) (collect((array) ($patient['identifier'] ?? []))->firstWhere('system', VisitMessageMapper::SYSTEM_NIK)['value'] ?? '');
        if (preg_match('/^\d{16}$/', $nik) !== 1) {
            $errors['patient'][] = ['code' => 'P-1', 'message' => 'NIK pasien wajib diisi (16 angka).'];
        }
        $missing = array_keys(array_filter([
            'nama' => data_get($patient, 'name.0.text'),
            'jenis kelamin' => $patient['gender'] ?? null,
            'tanggal lahir' => $patient['birthDate'] ?? null,
        ], fn ($v) => blank($v)));
        if ($missing !== []) {
            $errors['patient'][] = ['code' => 'P-2', 'message' => 'Identitas pasien belum lengkap: '.implode(', ', $missing).'.'];
        }

        // Kunjungan
        if (blank(data_get($encounter, 'participant.0.individual.display'))) {
            $errors['encounter'][] = ['code' => 'K-1', 'message' => 'Dokter penanggung jawab kunjungan belum tercatat.'];
        }
        $start = data_get($encounter, 'period.start');
        $end = data_get($encounter, 'period.end');
        if (blank($end) || (filled($start) && strtotime((string) $end) < strtotime((string) $start))) {
            $errors['encounter'][] = ['code' => 'K-2', 'message' => 'Waktu selesai kunjungan kosong atau sebelum waktu daftar.'];
        }

        // Diagnosis
        $ranks = collect((array) ($encounter['diagnosis'] ?? []))->pluck('rank')->map(fn ($r) => (int) $r);
        if ($conditions->isEmpty() || ! $ranks->contains(1)) {
            $errors['conditions'][] = ['code' => 'D-1', 'message' => 'Diagnosis utama belum dikode.'];
        }
        $unverified = $conditions
            ->filter(fn (array $c) => ($c['verificationStatus'] ?? null) !== 'confirmed')
            ->map(fn (array $c) => (string) data_get($c, 'code.coding.0.code'))
            ->values();
        if ($unverified->isNotEmpty()) {
            $errors['conditions'][] = ['code' => 'D-2', 'message' => 'Kode diagnosis belum diverifikasi: '.$unverified->implode(', ').'.'];
        }

        $failed = array_merge(...array_values($errors));
        $success = $failed === [];
        $encounterId = $success ? $this->id('KJN', $this->workspaceKey().'|'.data_get($encounter, 'identifier.0.value')) : null;

        $parts = [];
        foreach (self::PARTS as $part) {
            $parts[$part] = ['ok' => $errors[$part] === [], 'errors' => $errors[$part]];
        }
        if ($success) {
            $parts['patient']['id'] = $this->id('PSN', $nik);
            $parts['encounter']['id'] = $encounterId;
            $parts['conditions']['ids'] = $conditions
                ->map(fn (array $c) => $this->id('DX', $encounterId.'|'.data_get($c, 'code.coding.0.code')))
                ->values()->all();
        }

        return new ExchangeResult(
            $success ? ExchangeStatus::Success : ExchangeStatus::Failed,
            $success
                ? 'Terkirim: pasien, kunjungan, dan '.$conditions->count().' diagnosis diterima.'
                : Str::limit('Ditolak: '.implode(' ', array_column($failed, 'message')), 250),
            [
                'receiver' => 'tiruan',
                'note' => self::NOTE,
                'status' => $success ? 'accepted' : 'rejected',
                'received_at' => now()->toIso8601String(),
                'parts' => $parts,
            ],
        );
    }

    public function checkEligibility(string $cardNumber): ExchangeResult
    {
        $card = trim($cardNumber);
        $base = ['receiver' => 'tiruan', 'note' => self::NOTE, 'card_number' => $card, 'checked_at' => now()->toIso8601String()];

        if (preg_match('/^9999\d{9}$/', $card) !== 1) {
            return new ExchangeResult(ExchangeStatus::Failed, 'Nomor kartu tidak ditemukan', [
                ...$base, 'found' => false, 'active' => null,
                'message' => 'Nomor kartu tidak ditemukan. No. kartu JKN (tiruan) terdiri dari 13 angka berawalan 9999.',
            ]);
        }

        $reason = $this->inactiveCards()[$card] ?? null;

        return $reason !== null
            ? new ExchangeResult(ExchangeStatus::Success, Str::limit("Peserta tidak aktif: {$reason}", 250), [...$base, 'found' => true, 'active' => false, 'reason' => $reason, 'message' => "Peserta tidak aktif. Keterangan: {$reason}"])
            : new ExchangeResult(ExchangeStatus::Success, 'Peserta aktif', [...$base, 'found' => true, 'active' => true, 'message' => 'Peserta aktif.']);
    }

    /**
     * Daftar kartu tidak aktif dari paket data workspace (payload.mock_services.jkn_inactive),
     * karena status kepesertaan adalah data milik penerima, bukan milik rumah sakit.
     *
     * @return array<string, string>
     */
    private function inactiveCards(): array
    {
        $payload = $this->current->get()?->session?->scenario?->dataset->payload ?? [];
        $cards = [];

        foreach ((array) ($payload['mock_services']['jkn_inactive'] ?? []) as $card) {
            if (is_array($card) && isset($card['card_number'])) {
                $cards[(string) $card['card_number']] = (string) ($card['reason'] ?? 'Tidak aktif (tiruan)');
            }
        }

        return $cards;
    }

    private function workspaceKey(): string
    {
        return (string) ($this->current->id() ?? 0);
    }

    /** ID tiruan yang selalu sama untuk data yang sama, mis. TIRUAN-KJN-3F9A21C0. */
    private function id(string $kind, string $seed): string
    {
        return 'TIRUAN-'.$kind.'-'.strtoupper(hash('crc32b', $kind.'|'.$seed));
    }
}

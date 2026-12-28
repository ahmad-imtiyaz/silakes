<?php

namespace App\Simulation\Puskesmas;

use App\Models\SimWorkspace;

/**
 * Aturan latihan Puskesmas dari paket data (payload `puskesmas_settings`): daftar kelompok sasaran dan
 * daftar klaster. Daftar klaster sengaja disimpan sebagai data paket, bukan di kode, karena istilahnya
 * mengikuti Permenkes 19/2024 yang lampirannya belum diperiksa langsung (rancangan 14).
 * Paket tanpa data ini memakai kelompok sasaran bawaan dan klaster bebas diketik.
 */
final readonly class PuskesmasSettings
{
    /** Kelompok sasaran bawaan bila paket tidak menyebutkannya. */
    public const DEFAULT_TARGET_GROUPS = [
        ['code' => 'balita', 'name' => 'Balita', 'note' => 'umur 0–59 bulan'],
        ['code' => 'bayi', 'name' => 'Bayi', 'note' => 'umur 0–11 bulan'],
        ['code' => 'ibu_hamil', 'name' => 'Ibu hamil', 'note' => null],
        ['code' => 'lansia', 'name' => 'Lansia', 'note' => 'umur 60 tahun ke atas'],
    ];

    /**
     * @param  array<string, array{name: string, note: ?string}>  $targetGroups  kode => nama & keterangan
     * @param  list<string>  $clusters
     */
    public function __construct(
        public array $targetGroups,
        public array $clusters,
    ) {}

    public static function for(SimWorkspace $workspace): self
    {
        $settings = (array) ($workspace->datasetPayload()['puskesmas_settings'] ?? []);

        $groups = [];
        foreach ((array) ($settings['target_groups'] ?? self::DEFAULT_TARGET_GROUPS) as $row) {
            $code = trim((string) ($row['code'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));

            if ($code !== '' && $name !== '') {
                $note = trim((string) ($row['note'] ?? ''));
                $groups[$code] = ['name' => $name, 'note' => $note === '' ? null : $note];
            }
        }

        $clusters = [];
        foreach ((array) ($settings['clusters'] ?? []) as $cluster) {
            $cluster = trim((string) $cluster);
            if ($cluster !== '') {
                $clusters[] = $cluster;
            }
        }

        return new self($groups, $clusters);
    }

    public function hasTargetGroup(string $code): bool
    {
        return isset($this->targetGroups[$code]);
    }

    /** Nama kelompok sasaran dari kodenya (kode tak dikenal ditampilkan apa adanya). */
    public function targetGroupName(string $code): string
    {
        return $this->targetGroups[$code]['name'] ?? $code;
    }

    /**
     * Pilihan kelompok sasaran untuk formulir: kode => "Nama (keterangan)".
     *
     * @return array<string, string>
     */
    public function targetGroupOptions(): array
    {
        $options = [];
        foreach ($this->targetGroups as $code => $group) {
            $options[$code] = $group['note'] !== null ? "{$group['name']} ({$group['note']})" : $group['name'];
        }

        return $options;
    }

    /** Klaster boleh dipilih dari daftar paket; bila paket tidak punya daftar, klaster bebas diketik. */
    public function acceptsCluster(string $cluster): bool
    {
        return $this->clusters === [] || in_array($cluster, $this->clusters, true);
    }
}

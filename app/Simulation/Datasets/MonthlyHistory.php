<?php

namespace App\Simulation\Datasets;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Riwayat pelayanan 30 hari untuk paket "Data Sebulan" (latihan U-03 rekap, dasbor, laporan).
 *
 * SEMUA FIKTIF. Dibangkitkan dengan benih tetap, jadi isinya selalu sama di setiap sesi dan
 * dosen bisa menyusun kunci jawaban. Pasien riwayat memakai No. RM SIM-000021 dst. dan tidak
 * menyentuh 20 pasien latihan, sehingga latihan U-01, U-02, dan U-05B tetap sama.
 *
 * Semua kunjungan riwayat sudah tuntas: selesai dilayani, RME final dan dikode, tagihan lunas.
 * Tanggal ditulis mundur dari saat workspace diisi (days_ago), sehingga selalu "30 hari terakhir".
 */
final class MonthlyHistory
{
    public const SEED = 20261223;

    public const DAYS = 30;

    public const FIRST_RM = 21;

    public const PATIENTS = 40;

    /** Tempat tidur per kelas. MLT-04 sengaja tidak ada: dipakai riwayat paket dasar, agar tidak bentrok. */
    private const BEDS = [
        'class_3' => ['MLT-01', 'MLT-02', 'MLT-03'],
        'class_2' => ['MLT-05', 'MLT-06'],
        'class_1' => ['MWR-01', 'MWR-02'],
        'vip' => ['MWR-03', 'MWR-04'],
    ];

    private const MALE = ['Agus', 'Bambang', 'Dedi', 'Fajar', 'Gilang', 'Hadi', 'Irfan', 'Joni', 'Krisna', 'Lutfi', 'Nanda', 'Rizky', 'Satria', 'Teguh', 'Yusuf', 'Arif', 'Bagus', 'Dimas', 'Rangga', 'Wawan'];

    private const FEMALE = ['Ani', 'Bunga', 'Dian', 'Eka', 'Galuh', 'Hesti', 'Intan', 'Juwita', 'Kurnia', 'Lina', 'Maya', 'Novi', 'Ratih', 'Sari', 'Tuti', 'Vina', 'Yuni', 'Ayu', 'Dwi', 'Laras'];

    private const MALE_LAST = ['Saputra', 'Wibowo', 'Setiawan', 'Nugraha', 'Gunawan', 'Kusumo', 'Prakoso', 'Firmansyah', 'Utomo', 'Syahputra'];

    private const FEMALE_LAST = ['Pertiwi', 'Rahayu', 'Susanti', 'Lestari', 'Maharani', 'Anjani', 'Wulandari', 'Hartati', 'Ramadhani', 'Kusumawati'];

    /** Diagnosis latihan per unit (kode harus ada di ReferenceCodeSeeder). */
    private const DIAGNOSES = [
        'POLI-UMUM' => ['J06.9' => 30, 'K29.7' => 20, 'M54.5' => 15, 'R50.9' => 10, 'Z00.0' => 15, 'A09' => 10],
        'POLI-PD' => ['I10' => 45, 'E11.9' => 35, 'K29.7' => 20],
        'POLI-ANAK' => ['J06.9' => 40, 'A09' => 30, 'R50.9' => 20, 'A91' => 10],
        'IGD' => ['A91' => 30, 'J18.9' => 20, 'A09' => 25, 'R50.9' => 25],
    ];

    private Randomizer $random;

    public function __construct(int $seed = self::SEED)
    {
        $this->random = new Randomizer(new Mt19937($seed));
    }

    /**
     * @return array{patients: list<array<string, mixed>>, visits: list<array<string, mixed>>}
     */
    public function generate(): array
    {
        $patients = $this->patients();

        return ['patients' => $patients, 'visits' => $this->visits($patients)];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function patients(): array
    {
        $patients = [];
        $names = [];

        for ($i = 0; $i < self::PATIENTS; $i++) {
            $child = $i % 5 === 4;
            $sex = $this->random->getInt(0, 1) === 0 ? 'male' : 'female';

            do {
                $name = $sex === 'male'
                    ? $this->pick(self::MALE).' '.$this->pick(self::MALE_LAST)
                    : $this->pick(self::FEMALE).' '.$this->pick(self::FEMALE_LAST);
            } while (in_array($name, $names, true));
            $names[] = $name;

            $year = $child ? $this->random->getInt(2012, 2024) : $this->random->getInt(1950, 2005);
            $payer = $this->weighted(['JKN' => 60, 'UMUM' => 25, 'ASR' => 15]);
            $seq = str_pad((string) (self::FIRST_RM + $i), 6, '0', STR_PAD_LEFT);

            $patients[] = [
                'rm_number' => 'SIM-'.$seq,
                'name' => $name,
                'nik' => '9999000000'.$seq,
                'birth_date' => sprintf('%04d-%02d-%02d', $year, $this->random->getInt(1, 12), $this->random->getInt(1, 28)),
                'sex' => $sex,
                'address' => 'Jl. Riwayat No. '.($i + 1).', Kel. Fiktif, Kota Simulasi',
                'phone' => '0800001'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'payer' => $payer,
                'jkn_number' => $payer === 'JKN' ? '9999000'.$seq : null,
                'is_child' => $child,
            ];
        }

        return $patients;
    }

    /**
     * @param  list<array<string, mixed>>  $patients
     * @return list<array<string, mixed>>
     */
    private function visits(array $patients): array
    {
        $children = array_values(array_filter($patients, fn (array $p) => $p['is_child']));
        $adults = array_values(array_filter($patients, fn (array $p) => ! $p['is_child']));
        $bedBusyUntil = [];
        $visits = [];

        // Dari hari paling lama (31 hari lalu) sampai 2 hari lalu: 30 hari penuh.
        for ($daysAgo = self::DAYS + 1; $daysAgo >= 2; $daysAgo--) {
            $day = self::DAYS + 1 - $daysAgo;
            $count = $this->random->getInt(4, 8);

            for ($n = 0; $n < $count; $n++) {
                $unit = $this->weighted(['POLI-UMUM' => 35, 'POLI-PD' => 20, 'POLI-ANAK' => 15, 'IGD' => 30]);
                $patient = $unit === 'POLI-ANAK' ? $this->pick($children) : $this->pick($unit === 'IGD' ? $patients : $adults);
                $emergency = $unit === 'IGD';

                $minuteOfDay = $emergency ? $this->random->getInt(0, 20 * 60) : 7 * 60 + 30 + $this->random->getInt(0, 270);

                $services = ['REG', match ($unit) {
                    'POLI-UMUM' => 'KONS-UMUM',
                    'IGD' => 'IGD-TRIASE',
                    default => 'KONS-SPES',
                }];
                if ($this->chance(30)) {
                    $services[] = $unit === 'POLI-PD' && $this->chance(70) ? 'LAB-GDS' : 'LAB-DL';
                }
                $xray = $emergency && $this->chance(15);
                if ($xray) {
                    $services[] = 'RAD-THX';
                }
                if ($this->chance(45)) {
                    $services[] = 'FARM-RESEP';
                }

                $admission = null;
                // Sebagian pasien IGD dan poli dilanjutkan rawat inap (dari kunjungan yang sama).
                if ($this->chance(match ($unit) {
                    'IGD' => 55,
                    'POLI-PD' => 20,
                    'POLI-UMUM' => 3,
                    default => 5,
                })) {
                    $stay = min($this->random->getInt(3, 7), $daysAgo - 1);
                    $bed = $this->freeBed($patient['payer'], $day, $bedBusyUntil);

                    if ($bed !== null) {
                        $bedBusyUntil[$bed] = $day + $stay;
                        $admission = [
                            'bed' => $bed,
                            'days' => $stay,
                            'discharge_minute' => 10 * 60 + $this->random->getInt(0, 120),
                            'discharge_status' => $this->weighted(['recovered' => 85, 'referred' => 6, 'own_request' => 6, 'other' => 3]),
                        ];
                        $services[] = 'ADM-RI';
                    }
                }

                $diagnosis = $this->weighted(self::DIAGNOSES[$unit]);
                $procedure = match (true) {
                    $xray => '87.44',
                    $emergency => $this->chance(30) ? '99.18' : null,
                    default => $this->chance(50) ? '89.7' : null,
                };

                $visits[] = [
                    'rm_number' => $patient['rm_number'],
                    'unit' => $unit,
                    'doctor' => match ($unit) {
                        'POLI-UMUM' => $this->chance(50) ? 'PGW-001' : 'PGW-002',
                        'POLI-PD' => 'PGW-004',
                        'POLI-ANAK' => 'PGW-003',
                        default => 'PGW-005',
                    },
                    'payer' => $patient['payer'],
                    'visit_type' => $admission !== null ? 'inpatient' : ($emergency ? 'emergency' : 'outpatient'),
                    'days_ago' => $daysAgo,
                    'registered_at' => sprintf('%02d:%02d', intdiv($minuteOfDay, 60), $minuteOfDay % 60),
                    // Menit dari daftar sampai dipanggil: poli lebih lama dari IGD, Poli Penyakit Dalam paling padat.
                    'wait_minutes' => $emergency ? $this->random->getInt(2, 15) : $this->random->getInt(8, 45) + ($unit === 'POLI-PD' ? $this->random->getInt(0, 20) : 0),
                    'start_after_call' => $this->random->getInt(1, 5),
                    'service_minutes' => $emergency ? $this->random->getInt(30, 120) : $this->random->getInt(10, 25),
                    'services' => $services,
                    'admission' => $admission,
                    'diagnosis' => $diagnosis,
                    'procedure' => $procedure,
                    // Sekitar 15% RME belum lengkap saat pertama kali diperiksa, lalu dilengkapi.
                    'missing_on_first_check' => $this->chance(15) ? $this->pick(['signature', 'examination', 'provider']) : null,
                    'payment_method' => $patient['payer'] === 'UMUM' ? ($this->chance(70) ? 'cash' : 'non_cash') : 'guarantor',
                ];
            }
        }

        return $visits;
    }

    /**
     * Tempat tidur kosong sesuai hak kelas penjamin; satu tempat tidur tidak dipakai dua episode sekaligus.
     *
     * @param  array<string, int>  $busyUntil
     */
    private function freeBed(string $payer, int $day, array $busyUntil): ?string
    {
        $preferred = $this->weighted(match ($payer) {
            'JKN' => ['class_3' => 70, 'class_2' => 30],
            'ASR' => ['class_1' => 60, 'vip' => 40],
            default => ['class_3' => 50, 'class_2' => 30, 'class_1' => 20],
        });

        $classes = array_unique([$preferred, ...array_keys(self::BEDS)]);

        foreach ($classes as $class) {
            foreach (self::BEDS[$class] as $bed) {
                if (($busyUntil[$bed] ?? -1) < $day) {
                    return $bed;
                }
            }
        }

        return null;
    }

    private function chance(int $percent): bool
    {
        return $this->random->getInt(1, 100) <= $percent;
    }

    /**
     * @template T
     *
     * @param  array<int, T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[$this->random->getInt(0, count($items) - 1)];
    }

    /**
     * @template K of array-key
     *
     * @param  array<K, int>  $weights
     * @return K
     */
    private function weighted(array $weights): int|string
    {
        $roll = $this->random->getInt(1, array_sum($weights));

        foreach ($weights as $key => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $key;
            }
        }

        return array_key_last($weights);
    }
}

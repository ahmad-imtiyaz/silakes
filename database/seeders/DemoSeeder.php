<?php

namespace Database\Seeders;

use App\Enums\AppRole;
use App\Enums\BookingPurpose;
use App\Enums\BookingStatus;
use App\Enums\ScenarioMode;
use App\Enums\ScenarioStatus;
use App\Enums\ScenarioType;
use App\Enums\SessionStatus;
use App\Enums\SimRole;
use App\Models\AcademicTerm;
use App\Models\Booking;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\Rubric;
use App\Models\Scenario;
use App\Models\SimDataset;
use App\Models\Unit;
use App\Models\User;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data DEMO untuk lingkungan lokal saja (bukan produksi).
 *
 * Semua akun fiktif, kata sandi "password":
 * - kepala.lab@silakes.test (Kepala Lab)
 * - dosen1..3@silakes.test, NIDN 9900000001..3 (Dosen)
 * - laboran@silakes.test (Laboran)
 * - 40 mahasiswa, NIM 9926010001..9926010040
 *
 * Aman dijalankan ulang: akun, kelas, dan skenario yang sudah ada tidak diubah, dan sesi
 * yang sudah berjalan tidak dikembalikan ke status terencana.
 */
class DemoSeeder extends Seeder
{
    private const OLD_BRIEFING = 'Gunakan hanya data simulasi. Kerjakan sesuai peran yang dibagikan dosen.';

    private string $password;

    public function run(): void
    {
        $this->password = Hash::make('password');
        fake('id_ID')->seed(2026); // nama mahasiswa demo selalu sama setiap seeding

        $head = $this->user('Kepala Lab Demo', 'kepala.lab@silakes.test', AppRole::KepalaLab);
        $lecturers = collect(range(1, 3))->map(fn (int $i) => $this->user(
            "Dosen Demo {$i}", "dosen{$i}@silakes.test", AppRole::Dosen, ['nidn' => '990000000'.$i],
        ));
        $this->user('Laboran Demo', 'laboran@silakes.test', AppRole::Laboran);

        // Kepala lab juga dosen (contoh satu akun dengan dua peran).
        $head->assignRole(AppRole::Dosen->value);

        $students = collect(range(1, 40))->map(fn (int $i) => $this->user(
            fake('id_ID')->firstName().' '.fake('id_ID')->lastName(),
            'mhs'.str_pad((string) $i, 2, '0', STR_PAD_LEFT).'@silakes.test',
            AppRole::Mahasiswa,
            ['nim' => '99260100'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)],
        ));

        $term = AcademicTerm::query()->where('is_active', true)->firstOrFail();
        $room = Room::query()->where('name', 'Ruang Praktik Terpadu')->firstOrFail();
        $dataset = SimDataset::query()->where('name', RsuSehatBersamaDataset::NAME)->firstOrFail();
        $monthDataset = SimDataset::query()->where('name', RsuSehatBersamaDataset::MONTH_NAME)->firstOrFail();
        $rubricTemplate = $this->rubricTemplate($head);

        $classes = [
            ['ADK-202', '4A', $lecturers[0], $students->slice(0, 20)],
            ['ADK-203', '4B', $lecturers[1], $students->slice(20, 20)],
            // Mahasiswa 4B juga mengambil Sistem Informasi Kesehatan (U-03) dengan Dosen 3.
            ['ADK-204', '4B', $lecturers[2], $students->slice(20, 20)],
        ];

        foreach ($classes as [$courseCode, $name, $lecturer, $members]) {
            $course = Course::query()->where('code', $courseCode)->firstOrFail();
            $class = PracticumClass::query()->updateOrCreate(
                ['course_id' => $course->id, 'academic_term_id' => $term->id, 'name' => $name],
                ['lecturer_id' => $lecturer->id],
            );
            $class->students()->sync($members->pluck('id'));

            foreach ($members->values()->chunk(5) as $index => $chunk) {
                $group = PracticumGroup::query()->updateOrCreate(['practicum_class_id' => $class->id, 'name' => 'Kelompok '.($index + 1)]);
                $group->members()->sync($chunk->pluck('id'));
            }
        }

        $scenarios = [
            [
                'course' => 'ADK-202', 'owner' => $lecturers[0], 'units' => ['U-01'],
                'title' => 'Pasien lama: rawat jalan, rawat inap, pindah tempat tidur, lalu pulang',
                'briefing' => "**Kasus.** Ibu Siti Rahmawati, pasien lama RSU Sehat Bersama, datang ke Poli Umum. Setelah diperiksa, dokter poli (fiktif) meminta pasien dirawat inap.\n\n**Yang perlu diperhatikan:**\n\n- Cari pasien lama lebih dulu. Jangan membuat No. RM baru.\n- Pilih kelas rawat sesuai penjamin pasien.\n- Catat alasan setiap pemindahan tempat tidur.",
                'objective' => 'Mendaftarkan pasien lama tanpa membuat No. RM baru, melanjutkan ke rawat inap, memindahkan tempat tidur, dan mencatat pasien pulang.',
                'roles' => [SimRole::FrontDesk, SimRole::Admission, SimRole::Cashier],
                'steps' => [
                    [SimRole::FrontDesk, 'Cari pasien "Siti Rahmawati" dan pastikan memakai No. RM lama (SIM-000007).'],
                    [SimRole::FrontDesk, 'Buat kunjungan baru ke Poli Umum dan terbitkan nomor antrean.'],
                    [SimRole::Admission, 'Buat admisi rawat inap dari kunjungan tersebut dan pilih tempat tidur kelas 3 yang kosong.'],
                    [SimRole::Admission, 'Pindahkan pasien ke tempat tidur lain dan catat alasannya.'],
                    [SimRole::Admission, 'Catat pasien pulang dan periksa status tempat tidur.'],
                    [null, 'Cocokkan riwayat kunjungan dengan status hunian tempat tidur.'],
                ],
            ],
            [
                'course' => 'ADK-203', 'owner' => $lecturers[1], 'units' => ['U-02'],
                'title' => 'Telusuri berkas, lengkapi RME, finalisasi, lalu adendum',
                'briefing' => "**Kasus.** Berkas rekam medis pasien SIM-000003 diminta untuk pemeriksaan kelengkapan. RME rawat inapnya belum lengkap.\n\n**Yang perlu diperhatikan:**\n\n- Catat setiap peminjaman berkas fisik (tracer).\n- RME yang sudah final hanya boleh dikoreksi lewat adendum, beserta alasannya.\n- Isi klinis bersifat rahasia: hanya peran yang berhak yang boleh membukanya.",
                'objective' => 'Menelusuri berkas fisik, melengkapi RME latihan, memfinalisasi, lalu mengoreksi melalui adendum.',
                'roles' => [SimRole::MedicalRecords, SimRole::Coder, SimRole::CareProvider, SimRole::FrontDesk],
                'steps' => [
                    [SimRole::MedicalRecords, 'Telusuri berkas fisik pasien SIM-000003 dan catat peminjaman (tracer).'],
                    [SimRole::CareProvider, 'Lengkapi formulir RME kunjungan dari catatan kasus fiktif.'],
                    [SimRole::Coder, 'Isi kode diagnosis latihan dan tandai diagnosis utama.'],
                    [SimRole::MedicalRecords, 'Periksa kelengkapan, lalu finalisasi RME.'],
                    [SimRole::CareProvider, 'Tambahkan adendum untuk mengoreksi satu isian beserta alasannya.'],
                    [SimRole::FrontDesk, 'Uji kerahasiaan: sebagai petugas loket, coba buka isi klinis (harus ditolak).'],
                ],
            ],
            [
                'course' => 'ADK-201', 'owner' => $lecturers[0], 'units' => ['U-01', 'U-02', 'U-03', 'U-05'],
                'title' => 'Satu pasien dari pendaftaran sampai tagihan lunas dan masuk laporan',
                'briefing' => "**Kasus.** Seorang pasien datang ke Poli Umum, diperiksa, diminta pemeriksaan darah lengkap, lalu membayar di kasir. Telusuri kunjungannya sampai masuk laporan.\n\n**Yang perlu diperhatikan:**\n\n- Satu pasien = satu No. RM. Satu kedatangan = satu No. kunjungan.\n- Tagihan dibuat dari layanan yang sudah selesai, dengan tarif yang berlaku.",
                'objective' => 'Menelusuri satu kunjungan lintas unit melalui No. RM dan No. kunjungan.',
                'roles' => [SimRole::FrontDesk, SimRole::CareProvider, SimRole::Cashier, SimRole::Analyst],
                'steps' => [
                    [SimRole::FrontDesk, 'Daftarkan pasien dan buat kunjungan Poli Umum.'],
                    [SimRole::CareProvider, 'Minta pemeriksaan darah lengkap dan lengkapi RME.'],
                    [SimRole::Cashier, 'Buat tagihan dari layanan yang selesai dan catat pembayaran.'],
                    [SimRole::Analyst, 'Pastikan kunjungan dan pendapatan muncul di dasbor dan laporan.'],
                ],
            ],
            [
                'course' => 'ADK-204', 'owner' => $lecturers[2], 'units' => ['U-03'], 'dataset' => $monthDataset,
                'title' => 'Membaca dasbor dan menyusun laporan bulanan rumah sakit',
                'briefing' => "**Kasus.** Direktur RSU Sehat Bersama meminta laporan operasional 30 hari terakhir untuk rapat bulanan.\n\n**Yang perlu diperhatikan:**\n\n- Baca definisi tiap indikator sebelum menafsirkan angka.\n- Pastikan angka di laporan sama dengan dasbor dan berkas ekspor.\n- Pimpinan cukup melihat angka agregat.",
                'objective' => 'Membaca indikator operasional (kunjungan, waktu tunggu, BOR/ALOS/BTO/TOI, pendapatan, kelengkapan RME), menelusuri angka ke data sumber, lalu menyusun laporan final.',
                'roles' => [SimRole::DataOperator, SimRole::Analyst, SimRole::Executive],
                'steps' => [
                    [SimRole::Analyst, 'Buka Dasbor dengan periode 30 hari terakhir. Catat jumlah kunjungan, median waktu tunggu, dan BOR.'],
                    [SimRole::Analyst, 'Klik ikon i pada BOR, lalu jelaskan rumusnya dengan kata-kata sendiri. Bandingkan dengan nilai acuan.'],
                    [SimRole::DataOperator, 'Saring unit IGD, lalu telusuri angka kunjungannya ke Data Sumber. Cocokkan jumlah barisnya.'],
                    [SimRole::Analyst, 'Susun rekap Indikator tempat tidur, simpan sebagai laporan, dan tulis catatan analisis.'],
                    [SimRole::DataOperator, 'Ekspor laporan ke Excel dan pastikan angkanya sama dengan di layar.'],
                    [SimRole::Analyst, 'Finalisasi laporan setelah diperiksa.'],
                    [SimRole::Executive, 'Sebagai pimpinan, baca laporan final. Pastikan menu Data Sumber tidak tersedia.'],
                ],
            ],
        ];

        $unitIds = Unit::query()->pluck('id', 'code');

        foreach ($scenarios as $data) {
            $course = Course::query()->where('code', $data['course'])->firstOrFail();

            $briefing = $data['briefing']."\n\nGunakan hanya data simulasi. Kerjakan sesuai peran yang dibagikan dosen.";

            $scenario = Scenario::query()->firstOrNew(['title' => $data['title']]);
            if ($scenario->exists) {
                // Sudah ada (mungkin dipakai sesi): hanya briefing bawaan lama yang diperbarui.
                if (in_array(trim((string) $scenario->briefing), [self::OLD_BRIEFING, '<p>'.self::OLD_BRIEFING.'</p>'], true)) {
                    $scenario->update(['briefing' => $briefing]);
                }

                continue;
            }

            $scenario->fill([
                'owner_id' => $data['owner']->id,
                'course_id' => $course->id,
                'sim_dataset_id' => ($data['dataset'] ?? $dataset)->id,
                'rubric_id' => $this->copyRubric($rubricTemplate, $data['owner'], $data['title'])->id,
                'objective' => $data['objective'],
                'briefing' => $briefing,
                'mode' => ScenarioMode::Group,
                'type' => ScenarioType::Practicum,
                'duration_minutes' => 100,
                'status' => ScenarioStatus::Published,
            ])->save();

            $scenario->units()->sync($unitIds->only($data['units'])->values());
            $scenario->cpmks()->sync($course->cpmks()->pluck('id'));

            foreach ($data['steps'] as $position => [$role, $instruction]) {
                $scenario->steps()->create(['position' => $position + 1, 'instruction' => $instruction, 'required_sim_role' => $role]);
            }

            foreach ($data['roles'] as $role) {
                $scenario->roleTemplates()->create(['sim_role' => $role]);
            }
        }

        // Satu sesi terencana per kelas (belum dibuka, jadi belum ada workspace).
        // Jamnya berurutan di ruang yang sama agar tidak bentrok: 08.00, 10.00, 13.00.
        $slots = [[8, 0], [10, 0], [13, 0]];
        foreach (PracticumClass::query()->with('course')->orderBy('id')->get()->values() as $index => $class) {
            $scenario = Scenario::query()->where('course_id', $class->course_id)->first();

            if ($scenario === null) {
                continue;
            }

            [$hour, $minute] = $slots[$index % count($slots)];
            $startsAt = $term->starts_on->addWeeks(2)->setTime($hour, $minute);

            PracticumSession::query()->firstOrCreate(
                ['scenario_id' => $scenario->id, 'practicum_class_id' => $class->id],
                [
                    'room_id' => $room->id,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addMinutes(100),
                    'status' => SessionStatus::Planned,
                ],
            );
        }

        $this->seedBookings($term);
    }

    /**
     * Contoh pemesanan ruang di minggu sesi demo (Langkah 11-1): disetujui, menunggu (dua yang beririsan), dan ditolak.
     */
    public function seedBookings(AcademicTerm $term): void
    {
        $lab = User::query()->where('email', 'laboran@silakes.test')->firstOrFail();
        $lecturer = fn (int $i) => User::query()->where('email', "dosen{$i}@silakes.test")->firstOrFail();
        $integrated = Room::query()->where('name', 'Ruang Praktik Terpadu')->firstOrFail();
        $computers = Room::query()->where('name', 'Area Komputer')->firstOrFail();
        $week = $term->starts_on->addWeeks(2)->startOfWeek();

        $bookings = [
            ['Pengolahan data penelitian dosen', BookingPurpose::Research, $computers, $lecturer(3), 2, [13, 0], [15, 0], 6, BookingStatus::Approved, null],
            ['Pelatihan aplikasi SIMRS untuk asisten lab', BookingPurpose::Training, $integrated, $lecturer(2), 3, [9, 0], [12, 0], 12, BookingStatus::Pending, null],
            ['Praktikum tambahan pendaftaran pasien', BookingPurpose::Practicum, $integrated, $lecturer(1), 3, [10, 0], [11, 40], 20, BookingStatus::Pending, null],
            ['Bakti kesehatan: simulasi pendaftaran posyandu', BookingPurpose::CommunityService, $computers, $lecturer(1), 4, [8, 0], [10, 0], 25, BookingStatus::Rejected,
                'Peserta 25 orang melebihi kapasitas Area Komputer (20 orang). Silakan bagi menjadi dua gelombang.'],
        ];

        foreach ($bookings as [$title, $purpose, $room, $requester, $day, $start, $end, $attendees, $status, $note]) {
            $date = $week->addDays($day);
            Booking::query()->firstOrCreate(['title' => $title], [
                'room_id' => $room->id,
                'requester_id' => $requester->id,
                'purpose' => $purpose,
                'starts_at' => $date->setTime(...$start),
                'ends_at' => $date->setTime(...$end),
                'attendees' => $attendees,
                'status' => $status,
                'approved_by' => $status === BookingStatus::Pending ? null : $lab->id,
                'decided_at' => $status === BookingStatus::Pending ? null : $week->subDays(3)->setTime(9, 0),
                'decision_note' => $note,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function user(string $name, string $email, AppRole $role, array $extra = []): User
    {
        // Akun yang sudah ada tidak diubah (kata sandi yang sudah diganti tetap berlaku).
        $user = User::query()->firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => $this->password,
            'is_active' => true,
            'email_verified_at' => now(),
            ...$extra,
        ]);

        $user->assignRole($role->value);

        return $user;
    }

    /**
     * Templat rubrik contoh dari aspek penilaian Panduan Bab 6.4 (bobot 30/30/20/20).
     */
    private function rubricTemplate(User $owner): Rubric
    {
        $rubric = Rubric::query()->updateOrCreate(
            ['name' => 'Rubrik Praktik Administrasi (templat contoh)', 'is_template' => true],
            ['owner_id' => $owner->id],
        );

        $criteria = [
            ['Ketepatan prosedur administrasi', 30],
            ['Akurasi data dan dokumen', 30],
            ['Komunikasi dan kerja tim', 20],
            ['Etika dan perlindungan data', 20],
        ];

        $levels = [
            1 => 'Belum memenuhi: banyak kesalahan, perlu bimbingan penuh.',
            2 => 'Cukup: beberapa kesalahan penting, sebagian langkah tepat.',
            3 => 'Baik: kesalahan kecil, sebagian besar langkah tepat.',
            4 => 'Sangat baik: tepat, lengkap, dan sesuai SOP.',
        ];

        $rubric->criteria()->delete();
        foreach ($criteria as $position => [$name, $weight]) {
            $criterion = $rubric->criteria()->create(['name' => $name, 'weight' => $weight, 'position' => $position + 1]);

            foreach ($levels as $score => $descriptor) {
                $criterion->levels()->create(['score' => $score, 'descriptor' => $descriptor]);
            }
        }

        return $rubric->load('criteria.levels');
    }

    /**
     * Skenario memakai SALINAN rubrik agar perubahan templat tidak mengubah nilai lama.
     */
    private function copyRubric(Rubric $template, User $owner, string $scenarioTitle): Rubric
    {
        $copy = Rubric::query()->updateOrCreate(
            ['name' => 'Rubrik: '.$scenarioTitle, 'is_template' => false],
            ['owner_id' => $owner->id],
        );

        $copy->criteria()->delete();
        foreach ($template->criteria as $criterion) {
            $newCriterion = $copy->criteria()->create($criterion->only(['name', 'weight', 'position']));

            foreach ($criterion->levels as $level) {
                $newCriterion->levels()->create($level->only(['score', 'descriptor']));
            }
        }

        return $copy;
    }
}

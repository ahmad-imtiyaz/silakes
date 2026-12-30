<?php

namespace Database\Seeders;

use App\Enums\AppRole;
use App\Enums\BookingPurpose;
use App\Enums\BookingStatus;
use App\Enums\ChecklistType;
use App\Enums\DamageSeverity;
use App\Enums\DamageStatus;
use App\Enums\FacilityType;
use App\Enums\ItemCondition;
use App\Enums\LoanStatus;
use App\Enums\MaintenanceFrequency;
use App\Enums\MaintenanceKind;
use App\Enums\ScenarioMode;
use App\Enums\ScenarioStatus;
use App\Enums\ScenarioType;
use App\Enums\SessionStatus;
use App\Enums\SimRole;
use App\Models\AcademicTerm;
use App\Models\Booking;
use App\Models\ChecklistRun;
use App\Models\ChecklistTemplate;
use App\Models\Course;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use App\Models\Loan;
use App\Models\LogbookEntry;
use App\Models\MaintenanceLog;
use App\Models\MaintenancePlan;
use App\Models\PracticumClass;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\Rubric;
use App\Models\Scenario;
use App\Models\SimDataset;
use App\Models\Unit;
use App\Models\User;
use App\Simulation\Datasets\PuskesmasSukamajuDataset;
use App\Simulation\Datasets\RsuSehatBersamaDataset;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Data DEMO: di lokal selalu, di server hanya bila SILAKES_DEMO=true (untuk pemeriksaan dosen).
 *
 * Semua akun fiktif. Kata sandi "password" di lokal; di server wajib DEMO_PASSWORD:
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
        $this->password = Hash::make(self::password());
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
        $puskesmasDataset = SimDataset::query()->where('name', PuskesmasSukamajuDataset::NAME)->firstOrFail();
        $rubricTemplate = $this->rubricTemplate($head);

        $classes = [
            ['ADK-202', '4A', $lecturers[0], $students->slice(0, 20)],
            ['ADK-203', '4B', $lecturers[1], $students->slice(20, 20)],
            // Mahasiswa 4B juga mengambil Sistem Informasi Kesehatan (U-03) dengan Dosen 3.
            ['ADK-204', '4B', $lecturers[2], $students->slice(20, 20)],
            // Tahap 2 (Modul Cara Pakai Tahap 2, Lampiran B): satu kelas per mata kuliah modul lanjutan.
            ['ADK-208', '4A', $lecturers[1], $students->slice(0, 20)],
            ['ADK-207', '4A', $lecturers[0], $students->slice(0, 20)],
            ['ADK-206', '4A', $lecturers[1], $students->slice(0, 20)],
            ['ADK-209', '4B', $lecturers[2], $students->slice(20, 20)],
            ['ADK-205', '4B', $lecturers[0], $students->slice(20, 20)],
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
            [
                'course' => 'ADK-208', 'owner' => $lecturers[1], 'units' => ['U-05'],
                'title' => 'Gudang RSU: dari pesanan sampai stok opname',
                'briefing' => '**Kasus.** Kasa steril (BHP-001) di IGD RSU Sehat Bersama menipis. Pesanan PO-0001 dari CV Alkes Nusantara Fiktif sudah tiba di Gudang Farmasi.

**Yang perlu diperhatikan:**

- Saldo hanya berubah lewat kartu stok: penerimaan, pengiriman, pemakaian, atau koreksi yang disetujui.
- Keluarkan barang menurut FEFO (kedaluwarsa terdekat dulu), lalu FIFO.
- Bets kedaluwarsa atau yang ditarik pemasok tidak boleh dipakai.',
                'objective' => 'Menerima barang dari pesanan, mendistribusikan ke unit sesuai FEFO, menahan bets bermasalah, dan mencocokkan saldo kartu stok.',
                'roles' => [SimRole::PharmacyWarehouse, SimRole::GeneralWarehouse, SimRole::RequestingUnit, SimRole::Procurement, SimRole::Approver],
                'steps' => [
                    [SimRole::PharmacyWarehouse, 'Terima pesanan PO-0001: 100 bungkus kasa steril lolos pemeriksaan. Isi nomor bets dan tanggal kedaluwarsa.'],
                    [SimRole::RequestingUnit, 'Sebagai IGD, ajukan permintaan 30 bungkus kasa steril ke Gudang Farmasi.'],
                    [SimRole::Approver, 'Setujui permintaan IGD.'],
                    [SimRole::PharmacyWarehouse, 'Kirim barang (bets dipilih otomatis menurut FEFO).'],
                    [SimRole::RequestingUnit, 'Terima kiriman di IGD, lalu cek saldo: Gudang Farmasi 90, IGD 35.'],
                    [SimRole::PharmacyWarehouse, 'Tahan bets kedaluwarsa dan bets yang ditarik pemasok ke Area Karantina.'],
                    [SimRole::Procurement, 'Susun rencana kebutuhan dari usulan unit untuk barang yang di bawah stok minimum.'],
                ],
            ],
            [
                'course' => 'ADK-207', 'owner' => $lecturers[0], 'units' => ['U-05'],
                'title' => 'Keuangan RSU: anggaran, tagihan pemasok, biaya layanan, dan rekonsiliasi',
                'briefing' => "**Kasus.** Bagian Keuangan RSU Sehat Bersama menutup bulan: barang pesanan baru tiba di gudang, tagihan pemasok perlu dicocokkan, biaya pemeriksaan laboratorium perlu dihitung, dan penerimaan kasir perlu direkonsiliasi.\n\n**Yang perlu diperhatikan:**\n\n- Bayar tagihan pemasok hanya bila cocok dengan pesanan dan penerimaan (pencocokan tiga arah).\n- Biaya per layanan = (biaya langsung + alokasi biaya bersama) ÷ volume.\n- Koreksi pembayaran harus beralasan dan disetujui.",
                'objective' => 'Mencocokkan tagihan pemasok dengan pesanan dan penerimaan logistik, membayar utang, menghitung biaya satuan layanan, dan menemukan selisih lewat rekonsiliasi.',
                'roles' => [SimRole::PharmacyWarehouse, SimRole::GeneralWarehouse, SimRole::FinanceOfficer, SimRole::Procurement, SimRole::Approver, SimRole::Cashier],
                'steps' => [
                    [SimRole::PharmacyWarehouse, 'Terima pesanan PO-0001 (kasa dan spuit) di Gudang Farmasi sesuai jumlah yang lolos pemeriksaan.'],
                    [SimRole::GeneralWarehouse, 'Terima pesanan PO-0002 (kertas HVS) di Gudang Umum.'],
                    [SimRole::FinanceOfficer, 'Catat kedua tagihan pemasok yang masuk dan periksa pencocokan tiga arah. Tagihan yang harganya tidak cocok dikembalikan ke pemasok.'],
                    [SimRole::FinanceOfficer, 'Ajukan pembayaran tagihan yang cocok.'],
                    [SimRole::Approver, 'Setujui pembayaran tagihan yang cocok.'],
                    [SimRole::FinanceOfficer, 'Bayar tagihan dan catat bukti kas keluar (BKK). Periksa realisasi di Rencana Anggaran.'],
                    [SimRole::FinanceOfficer, 'Susun lembar biaya pemeriksaan darah lengkap dari kasus latihan. Bandingkan biaya satuan dengan tarif.'],
                    [SimRole::FinanceOfficer, 'Jalankan rekonsiliasi bulan berjalan dan temukan pembayaran ganda pasien SIM-000014.'],
                    [SimRole::Approver, 'Koreksi salah satu kuitansi ganda (koreksi pembayaran berotorisasi).'],
                    [SimRole::FinanceOfficer, 'Periksa ulang rekonsiliasi sampai saldo kunjungan cocok, lalu finalisasi berita rekonsiliasi.'],
                ],
            ],
            [
                'course' => 'ADK-206', 'owner' => $lecturers[1], 'units' => ['U-05'],
                'title' => 'SDM RSU: beban kerja, jadwal dinas, cuti, dan lembur',
                'briefing' => '**Kasus.** Kepala Instalasi Rekam Medis merasa kekurangan petugas, dan jadwal dinas IGD bulan ini banyak berubah karena cuti.

**Yang perlu diperhatikan:**

- Kebutuhan tenaga dihitung dengan pola ABK Kes dari volume kegiatan dan norma waktu.
- Pegawai yang SIP/STR-nya kedaluwarsa tidak boleh dijadwalkan.
- Cuti yang disetujui membuat shift perlu pengganti.',
                'objective' => 'Menghitung kebutuhan tenaga, menyusun jadwal tanpa benturan, memproses cuti dan lembur, dan meneruskan rekap lembur ke keuangan.',
                'roles' => [SimRole::HrOfficer, SimRole::UnitHead, SimRole::Employee, SimRole::Executive],
                'steps' => [
                    [SimRole::HrOfficer, 'Susun analisis beban kerja perekam medis dari kasus latihan. Bandingkan kebutuhan dengan pegawai yang tersedia.'],
                    [SimRole::Executive, 'Setujui uraian jabatan yang diajukan Bagian SDM.'],
                    [SimRole::UnitHead, 'Setujui cuti CT-0003, lalu tunjuk pengganti untuk shift yang ditinggalkan.'],
                    [SimRole::HrOfficer, 'Isi kekosongan shift Malam IGD dan periksa benturan jadwal.'],
                    [SimRole::HrOfficer, 'Periksa dokumen kompetensi: siapa yang SIP-nya kedaluwarsa?'],
                    [SimRole::HrOfficer, 'Teruskan rekap lembur bulan lalu ke keuangan.'],
                ],
            ],
            [
                'course' => 'ADK-209', 'owner' => $lecturers[2], 'units' => ['U-06', 'U-03'], 'dataset' => $puskesmasDataset, 'facility' => FacilityType::Puskesmas,
                'title' => 'Program gizi balita Puskesmas Sukamaju: rencana sampai evaluasi',
                'briefing' => '**Kasus.** Cakupan penimbangan balita Puskesmas Sukamaju bulan lalu belum mencapai target 85%. Kepala Puskesmas meminta laporan bulanan dan rencana tindak lanjut.

**Yang perlu diperhatikan:**

- Cakupan = jumlah balita berbeda yang dilayani ÷ jumlah sasaran, dihitung per desa domisili.
- Satu balita yang datang dua kali tetap dihitung satu orang.
- Periksa sasaran ganda sebelum laporan difinalkan.',
                'objective' => 'Menelusuri kegiatan dari rencana sampai laporan, menghitung cakupan per desa, memeriksa data ganda, dan menyusun evaluasi serta rencana tindak lanjut.',
                'roles' => [SimRole::PuskesmasOfficer, SimRole::ProgramPic, SimRole::DataManager, SimRole::PuskesmasHead],
                'steps' => [
                    [SimRole::ProgramPic, 'Baca profil program gizi balita dan kamus indikator cakupan penimbangan.'],
                    [SimRole::PuskesmasOfficer, 'Daftarkan kunjungan balita dan catat ke program.'],
                    [SimRole::DataManager, 'Periksa register sasaran: temukan dan nonaktifkan sasaran ganda di Desa B.'],
                    [SimRole::DataManager, 'Susun laporan bulanan bulan lalu. Cocokkan cakupan Desa A, Desa B, dan gabungan.'],
                    [SimRole::ProgramPic, 'Susun evaluasi indikator, tulis kendala Desa B, dan rencana tindak lanjut.'],
                    [SimRole::PuskesmasHead, 'Periksa dan setujui rencana kegiatan (RPK) bulan berikutnya.'],
                ],
            ],
        ];

        // U-04 Mutu & Keselamatan Pasien (dibuka 30 Des 2026, Langkah 27).
        $scenarios[] = [
            'course' => 'ADK-205', 'owner' => $lecturers[0], 'units' => ['U-04'],
            'title' => 'Mutu RSU: indikator, insiden, audit, dan FMEA',
            'briefing' => '**Kasus.** Tim Mutu RSU Sehat Bersama menyiapkan rapat mutu bulanan. Data indikator bulan lalu belum divalidasi, ada laporan berkas rekam medis tertukar, dan rumah sakit akan mengganti alur pelabelan berkas.

**Yang perlu diperhatikan:**

- Perhatikan arah target: ada indikator yang tercapai bila angkanya **di bawah** batas.
- Penyebut nol berarti indikator tidak berlaku, bukan 0%.
- Insiden dengan grading kuning atau merah wajib dianalisis akar masalahnya.',
            'objective' => 'Memvalidasi capaian indikator mutu, melaporkan dan menganalisis insiden, menyusun FMEA sebelum perubahan proses, dan menutup tindak lanjut perbaikan.',
            'roles' => [SimRole::QualityTeam, SimRole::Auditor, SimRole::IncidentReporter, SimRole::UnitHead],
            'steps' => [
                [SimRole::QualityTeam, 'Ambil data otomatis dan validasi pengukuran indikator bulan lalu. Periksa INM-06 dan INM-08 dengan teliti.'],
                [SimRole::IncidentReporter, 'Laporkan insiden dari kartu kasus KASUS-U04-01.'],
                [SimRole::QualityTeam, 'Telaah dan grading insiden, lalu susun RCA beserta tindak lanjutnya.'],
                [SimRole::QualityTeam, 'Susun FMEA alur pelabelan berkas dan tetapkan tindakan untuk mode kegagalan prioritas.'],
                [SimRole::Auditor, 'Periksa temuan audit internal dan verifikasi tindakan korektifnya.'],
                [SimRole::UnitHead, 'Lengkapi bukti tindak lanjut TLP-0004 yang sudah lewat tenggat.'],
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
                'facility_type' => $data['facility'] ?? FacilityType::Hospital,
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
        // Jamnya berurutan di ruang yang sama agar tidak bentrok: hari pertama 08.00, 10.00, 13.00
        // (Tahap 1), hari berikutnya untuk kelas modul Tahap 2.
        $slots = [[0, 8, 0], [0, 10, 0], [0, 13, 0], [1, 8, 0], [1, 10, 0], [1, 13, 0], [1, 15, 0], [2, 8, 0]];
        foreach (PracticumClass::query()->with('course')->orderBy('id')->get()->values() as $index => $class) {
            $scenario = Scenario::query()->where('course_id', $class->course_id)->first();

            if ($scenario === null) {
                continue;
            }

            [$day, $hour, $minute] = $slots[$index % count($slots)];
            $startsAt = $term->starts_on->addWeeks(2)->addDays($day)->setTime($hour, $minute);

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
        $this->seedLabCare();
        $this->seedLoans();
        $this->seedLabRecords();
    }

    /**
     * Data demo diisi di lokal/testing, atau di server bila SILAKES_DEMO=true.
     */
    public static function shouldRun(): bool
    {
        return app()->environment(['local', 'testing']) || (bool) config('silakes.demo.enabled');
    }

    /**
     * Kata sandi akun demo. Di server wajib diisi lewat DEMO_PASSWORD karena web bisa dibuka publik.
     *
     * @throws RuntimeException bila di server DEMO_PASSWORD kosong, terlalu pendek, atau "password"
     */
    public static function password(): string
    {
        $password = trim((string) config('silakes.demo.password'));

        if (app()->environment(['local', 'testing'])) {
            return $password !== '' ? $password : 'password';
        }

        if (mb_strlen($password) < 10 || mb_strtolower($password) === 'password') {
            throw new RuntimeException('Isi DEMO_PASSWORD di file .env (minimal 10 karakter, bukan "password") sebelum mengisi data demo di server.');
        }

        return $password;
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

    /**
     * Contoh pemeliharaan berkala (Panduan Bab 7.2) dan laporan kerusakan (Langkah 11-2). Tanggal relatif hari ini
     * agar selalu ada yang terlambat, segera jatuh tempo, dan terjadwal.
     */
    public function seedLabCare(): void
    {
        $lab = User::query()->where('email', 'laboran@silakes.test')->firstOrFail();
        $item = fn (string $code) => InventoryItem::query()->where('code', $code)->first();
        $today = today();

        $plans = [
            ['Pemeliharaan perangkat komputer', 'U03-001', MaintenanceFrequency::Semiannual, 6, 'Bersihkan debu, pasang pembaruan dan antivirus, uji aplikasi simulasi di setiap komputer.'],
            ['Pemeriksaan jaringan, router, dan UPS', 'U03-003', MaintenanceFrequency::Semiannual, -4, 'Uji koneksi tiap meja, cek baterai UPS, rapikan kabel.'],
            ['Pemeriksaan inventaris (stok opname)', null, MaintenanceFrequency::Semiannual, 45, 'Cocokkan jumlah dan kondisi alat dengan daftar inventaris, buat berita acara.'],
            ['Pembersihan printer dan scanner', 'U02-002', MaintenanceFrequency::Quarterly, 30, null],
            ['Evaluasi kondisi dan kebutuhan penggantian alat', null, MaintenanceFrequency::Yearly, 120, 'Bahan usulan pengadaan tahun anggaran berikutnya.'],
        ];

        foreach ($plans as [$title, $code, $frequency, $dueInDays, $description]) {
            $planItem = $code !== null ? $item($code) : null;
            $plan = MaintenancePlan::query()->firstOrCreate(['title' => $title], [
                'inventory_item_id' => $planItem?->id,
                'description' => $description,
                'frequency' => $frequency,
                'next_due_on' => $today->addDays($dueInDays),
                'pic_id' => $lab->id,
            ]);

            if ($plan->wasRecentlyCreated && $dueInDays > 0) {
                MaintenanceLog::query()->create([
                    'maintenance_plan_id' => $plan->id,
                    'inventory_item_id' => $planItem?->id,
                    'kind' => MaintenanceKind::Routine,
                    'performed_on' => $plan->next_due_on->subMonthsNoOverflow($frequency->months()),
                    'title' => $title,
                    'description' => 'Terlaksana sesuai rencana, semua alat berfungsi.',
                    'performer' => $lab->name,
                    'condition_after' => $planItem !== null ? ItemCondition::Good : null,
                    'recorded_by' => $lab->id,
                ]);
            }
        }

        $student = User::query()->whereHas('roles', fn ($q) => $q->where('name', AppRole::Mahasiswa->value))->orderBy('nim')->first();
        $reports = [
            ['U03-001', $student, DamageSeverity::Minor, 1, 'Laptop nomor 7 sering mati sendiri saat membuka aplikasi simulasi.', DamageStatus::Reported, 1],
            ['U03-004', User::query()->where('email', 'dosen1@silakes.test')->first(), DamageSeverity::Major, 1, 'Proyektor tidak menampilkan gambar, lampu indikator berkedip merah.', DamageStatus::InProgress, 3],
            ['U01-003', User::query()->where('email', 'dosen2@silakes.test')->first(), DamageSeverity::Minor, 1, 'Kertas sering macet saat mencetak formulir pendaftaran.', DamageStatus::Resolved, 12],
        ];

        foreach ($reports as [$code, $reporter, $severity, $quantity, $description, $status, $daysAgo]) {
            $reportItem = $item($code);
            if ($reportItem === null || $reporter === null) {
                continue;
            }

            $report = DamageReport::query()->firstOrNew(['inventory_item_id' => $reportItem->id, 'description' => $description]);
            if ($report->exists) {
                continue;
            }

            $reportedAt = now()->subDays($daysAgo)->setTime(10, 15);
            $report->forceFill([
                'reporter_id' => $reporter->id,
                'quantity' => $quantity,
                'severity' => $severity,
                'status' => $status,
                'handled_by' => $status === DamageStatus::Reported ? null : $lab->id,
                'handled_at' => $status === DamageStatus::Reported ? null : $reportedAt->addHours(2),
                'resolution_note' => $status === DamageStatus::Resolved ? 'Roller penarik kertas diganti, uji cetak 20 lembar lancar.' : null,
                'resolved_at' => $status === DamageStatus::Resolved ? $reportedAt->addDays(2) : null,
                'created_at' => $reportedAt,
                'updated_at' => $reportedAt,
            ])->save();

            if ($status === DamageStatus::Resolved) {
                MaintenanceLog::query()->create([
                    'inventory_item_id' => $reportItem->id,
                    'damage_report_id' => $report->id,
                    'kind' => MaintenanceKind::Repair,
                    'performed_on' => $reportedAt->addDays(2)->startOfDay(),
                    'title' => "Perbaikan {$reportItem->name}",
                    'description' => $report->resolution_note,
                    'performer' => 'Teknisi kampus',
                    'condition_after' => ItemCondition::Good,
                    'cost' => 85000,
                    'recorded_by' => $lab->id,
                ]);
            }

            if ($status === DamageStatus::InProgress) {
                $reportItem->update(['condition' => ItemCondition::InService]);
            }
        }
    }

    /**
     * Contoh peminjaman alat (Langkah 11-3): menunggu, siap diambil, sedang dipinjam (satu terlambat),
     * dikembalikan, dan ditolak. Waktu relatif sekarang.
     */
    public function seedLoans(): void
    {
        $lab = User::query()->where('email', 'laboran@silakes.test')->firstOrFail();
        $user = fn (string $email) => User::query()->where('email', $email)->first();
        $today = today();

        $loans = [
            ['U03-001', 'mhs02@silakes.test', 2, 'Latihan pengolahan data kelompok 3 untuk tugas Sistem Informasi Kesehatan', $today->addDay()->setTime(9, 0), $today->addDay()->setTime(12, 0), LoanStatus::Requested, null],
            ['U01-004', 'dosen3@silakes.test', 1, 'Digitalisasi dokumen latihan rekam medis untuk paket kasus', $today->addDays(2)->setTime(10, 0), $today->addDays(4)->setTime(15, 0), LoanStatus::Approved, null],
            ['U04-002', 'mhs03@silakes.test', 1, 'Presentasi hasil diskusi kelompok di kelas B', $today->subDay()->setTime(13, 0), $today->subDay()->setTime(16, 0), LoanStatus::Borrowed, null],
            ['U05-006', 'dosen1@silakes.test', 4, 'Praktik perhitungan unit cost di kelas', $today->setTime(8, 0), $today->addDay()->setTime(15, 0), LoanStatus::Borrowed, null],
            ['U03-001', 'mhs01@silakes.test', 1, 'Mengerjakan laporan praktikum U-03', $today->subDays(5)->setTime(10, 0), $today->subDays(5)->setTime(14, 0), LoanStatus::Returned, null],
            ['U01-003', 'mhs04@silakes.test', 1, 'Cetak formulir latihan pendaftaran untuk kelompok', $today->addDays(3)->setTime(9, 0), $today->addDays(3)->setTime(11, 0), LoanStatus::Rejected, 'Printer dipakai untuk mencetak formulir ujian hari itu. Silakan ajukan hari Jumat.'],
        ];

        foreach ($loans as [$code, $email, $quantity, $purpose, $startsAt, $dueAt, $status, $note]) {
            $item = InventoryItem::query()->where('code', $code)->first();
            $borrower = $user($email);
            if ($item === null || $borrower === null) {
                continue;
            }

            $loan = Loan::query()->firstOrNew(['inventory_item_id' => $item->id, 'borrower_id' => $borrower->id, 'purpose' => $purpose]);
            if ($loan->exists) {
                continue;
            }

            $decided = $status !== LoanStatus::Requested;
            $handed = in_array($status, [LoanStatus::Borrowed, LoanStatus::Returned], true);
            $requestedAt = $startsAt->subDays(2)->min(now()->subHours(3));

            $loan->forceFill([
                'quantity' => $quantity,
                'starts_at' => $startsAt,
                'due_at' => $dueAt,
                'status' => $status,
                'decided_by' => $decided ? $lab->id : null,
                'decided_at' => $decided ? $requestedAt->addHour() : null,
                'decision_note' => $note,
                'handed_over_by' => $handed ? $lab->id : null,
                'handed_over_at' => $handed ? $startsAt : null,
                'received_by' => $status === LoanStatus::Returned ? $lab->id : null,
                'returned_at' => $status === LoanStatus::Returned ? $dueAt->subMinutes(20) : null,
                'return_condition' => $status === LoanStatus::Returned ? ItemCondition::Good : null,
                'return_note' => $status === LoanStatus::Returned ? 'Lengkap dengan charger.' : null,
                'created_at' => $requestedAt,
                'updated_at' => $requestedAt,
            ])->save();
        }
    }

    /**
     * Contoh checklist K3 & kesiapan serta logbook manual (Langkah 11-4).
     */
    public function seedLabRecords(): void
    {
        $lab = User::query()->where('email', 'laboran@silakes.test')->firstOrFail();
        $k3 = ChecklistTemplate::query()->where('type', ChecklistType::K3)->first();
        $readiness = ChecklistTemplate::query()->where('type', ChecklistType::Readiness)->first();
        $answer = fn (ChecklistTemplate $template, array $notes = []) => collect($template->items)
            ->values()->map(fn (string $item, int $i) => ['item' => $item, 'ok' => ! isset($notes[$i]), 'note' => $notes[$i] ?? null])->all();

        if ($k3 !== null && ! ChecklistRun::query()->where('checklist_template_id', $k3->id)->exists()) {
            foreach ([['Ruang Praktik Terpadu', 10, []], ['Area Komputer', 40, [1 => 'Kotak P3K perlu diisi ulang (plester dan kasa habis)']]] as [$roomName, $daysAgo, $notes]) {
                $room = Room::query()->where('name', $roomName)->first();
                if ($room !== null) {
                    $results = $answer($k3, $notes);
                    ChecklistRun::query()->create([
                        'checklist_template_id' => $k3->id, 'runnable_type' => 'room', 'runnable_id' => $room->id, 'run_by' => $lab->id,
                        'results' => $results, 'all_ok' => $notes === [], 'run_at' => now()->subDays($daysAgo)->setTime(7, 30),
                    ]);
                }
            }
        }

        $session = PracticumSession::query()->orderBy('starts_at')->first();
        if ($readiness !== null && $session !== null && ! $session->checklistRuns()->exists()) {
            ChecklistRun::query()->create([
                'checklist_template_id' => $readiness->id, 'runnable_type' => 'practicum_session', 'runnable_id' => $session->id, 'run_by' => $lab->id,
                'results' => $answer($readiness), 'all_ok' => true, 'run_at' => $session->starts_at->subMinutes(30),
            ]);
        }

        $entries = [
            [7, 9, 12, 'Ruang Praktik Terpadu', 'Pelatihan aplikasi SIMRS untuk asisten lab', 'dosen2@silakes.test', 12, 'Komputer ×2, LCD proyektor ×1', true],
            [3, 13, 15, 'Area Komputer', 'Pengolahan data penelitian dosen', 'dosen3@silakes.test', 6, 'Komputer/laptop ×6', false],
        ];
        foreach ($entries as [$daysAgo, $from, $to, $roomName, $activity, $email, $count, $equipment, $signed]) {
            $day = today()->subDays($daysAgo);
            LogbookEntry::query()->firstOrCreate(['activity' => $activity, 'started_at' => $day->setTime($from, 0)], [
                'ended_at' => $day->setTime($to, 0),
                'room_id' => Room::query()->where('name', $roomName)->value('id'),
                'pic_id' => User::query()->where('email', $email)->value('id'),
                'student_count' => $count,
                'equipment_used' => $equipment,
                'condition_start' => 'Baik, semua perangkat menyala',
                'condition_end' => 'Baik, ruang dirapikan kembali',
                'signed_by' => $signed ? $lab->id : null,
                'signed_at' => $signed ? $day->setTime($to, 15) : null,
            ]);
        }
    }
}

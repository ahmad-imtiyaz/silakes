<?php

use App\Livewire\Admin\SemesterReportPage;
use App\Livewire\Lab\ActivityReportPage;
use App\Livewire\Lecturer\Classes\ClassShow;
use App\Livewire\Lecturer\Grading\GradingIndex;
use App\Livewire\Lecturer\Home as LecturerHome;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\User;
use Livewire\Livewire;

/*
 * Langkah 21-5 (rancangan 17 bagian C & D): kartu CPMK beranda dosen, tab Nilai & CPMK di halaman kelas
 * + cetak, tautan di Penilaian, dan tab Laporan semester Kepala Lab + cetak.
 */

beforeEach(function () {
    $this->term = AcademicTerm::query()->create(['name' => 'Genap Tampilan 2026/2027', 'starts_on' => '2027-02-01', 'ends_on' => '2027-07-31', 'is_active' => true]);
    $this->lecturer = User::factory()->dosen()->create();
    $this->course = Course::query()->create(['code' => 'TPL-201', 'name' => 'Mata Kuliah Tampilan', 'credits' => 2]);
    $this->cpmk1 = $this->course->cpmks()->create(['code' => 'CPMK-1', 'description' => 'Mendaftarkan pasien sesuai SOP']);
    $this->cpmk2 = $this->course->cpmks()->create(['code' => 'CPMK-2', 'description' => 'Menyusun rekap kunjungan']);
    $this->course->cpmks()->create(['code' => 'CPMK-3', 'description' => 'Menyajikan laporan bulanan']);
    $this->class = PracticumClass::query()->create(['course_id' => $this->course->id, 'academic_term_id' => $this->term->id, 'lecturer_id' => $this->lecturer->id, 'name' => '5C']);
    $this->a = User::factory()->mahasiswa()->create(['name' => 'Ayu Tampilan']);
    $this->b = User::factory()->mahasiswa()->create(['name' => 'Bima Tampilan']);
    $this->class->students()->sync([$this->a->id, $this->b->id]);

    $s1 = analyticsSession($this->class, [$this->cpmk1, $this->cpmk2], ['U-01'], '2027-03-01');
    $s2 = analyticsSession($this->class, [$this->cpmk2], ['U-03'], '2027-03-08');
    analyticsWork($s1, $this->a, 80);
    analyticsWork($s1, $this->b, 90);
    analyticsWork($s2, $this->a, 70);
});

it('beranda dosen menampilkan rata-rata per CPMK dengan tautan rekap kelas', function () {
    Livewire::actingAs($this->lecturer)->test(LecturerHome::class)
        ->assertSee('Rata-rata nilai per CPMK')
        ->assertSee('Mata Kuliah Tampilan')
        ->assertSee('CPMK-1: 85', false)
        ->assertSee('CPMK-2: 80', false)
        ->assertSee('Rekap kelas 5C')
        ->assertSee('Rata-rata paling rendah di antara CPMK mata kuliah ini');

    // Dosen tanpa kelas tidak melihat kartu.
    Livewire::actingAs(User::factory()->dosen()->create())->test(LecturerHome::class)
        ->assertDontSee('Rata-rata nilai per CPMK');
});

it('tab Nilai & CPMK memuat rekap kelas untuk dosen dan Kepala Lab, dengan cetak dan unduh', function () {
    // Tab lain tidak menghitung rekap nilai.
    Livewire::actingAs($this->lecturer)->test(ClassShow::class, ['practicumClass' => $this->class])
        ->assertDontSee('Rata-rata nilai per CPMK');

    Livewire::actingAs($this->lecturer)->withQueryParams(['tab' => 'nilai'])->test(ClassShow::class, ['practicumClass' => $this->class])
        ->assertSee('Nilai &amp; CPMK', false)
        ->assertSee('Rata-rata nilai per CPMK')
        ->assertSee('Mendaftarkan pasien sesuai SOP')
        ->assertSee('Ayu Tampilan')
        ->assertSee('82,5')
        ->assertSee('75')
        ->assertSee(route('lecturer.classes.grades.print', $this->class))
        ->assertSee(route('lecturer.classes.grades.export', [$this->class, 'xlsx']));

    $head = User::factory()->kepalaLab()->create();
    $this->actingAs($head)->get(route('admin.classes.show', ['practicumClass' => $this->class, 'tab' => 'nilai']))
        ->assertOk()
        ->assertSee(route('admin.classes.grades.print', $this->class))
        ->assertSee('Rata-rata nilai per CPMK');
});

it('mencetak rekap kelas & CPMK untuk dosen pengampu dan Kepala Lab saja', function () {
    $this->actingAs($this->lecturer)->get(route('lecturer.classes.grades.print', $this->class))
        ->assertOk()
        ->assertSee('Rekap Nilai Kelas &amp; CPMK', false)
        ->assertSee('rata-rata kelas 82,5')
        ->assertSee('Belum dilatih di kelas ini', false)
        ->assertDontSee('DATA SIMULASI');

    $this->actingAs(User::factory()->kepalaLab()->create())->get(route('admin.classes.grades.print', $this->class))->assertOk();
    $this->actingAs(User::factory()->dosen()->create())->get(route('lecturer.classes.grades.print', $this->class))->assertForbidden();
});

it('halaman Penilaian menautkan rekap kelas & CPMK', function () {
    Livewire::actingAs($this->lecturer)->test(GradingIndex::class)
        ->assertSee('Rekap kelas &amp; CPMK:', false)
        ->assertSee('TPL-201 · Kelas 5C')
        ->assertSee(route('lecturer.classes.show', ['practicumClass' => $this->class->id, 'tab' => 'nilai']), false);
});

it('Kepala Lab membuka laporan semester, memilih semester, dan mencetaknya', function () {
    $head = User::factory()->kepalaLab()->create();
    $old = AcademicTerm::query()->create(['name' => 'Ganjil Lama', 'starts_on' => '2026-08-01', 'ends_on' => '2027-01-31', 'is_active' => false]);

    Livewire::actingAs($head)->test(SemesterReportPage::class)
        ->assertSet('termId', (string) $this->term->id)
        ->assertSee('Laporan semester')
        ->assertSee('A. Ringkasan')
        ->assertSee('TPL-201')
        ->assertSee('Mendaftarkan pasien sesuai SOP')
        ->assertSee('Belum dilatih')
        ->assertSee('E. Kegiatan laboratorium')
        ->assertSee(route('admin.report.semester.print', ['semester' => $this->term->id]), false)
        ->set('termId', (string) $old->id)
        ->assertSee('Belum ada kelas praktikum di semester ini.');

    $this->actingAs($head)->get(route('admin.report.semester.print', ['semester' => $this->term->id]))
        ->assertOk()
        ->assertSee('Laporan Semester Praktikum Laboratorium')
        ->assertSee('Genap Tampilan 2026/2027')
        ->assertSee('Kepala Laboratorium');

    // Tab "Laporan semester" hanya di halaman Laporan Kepala Lab, bukan laboran.
    Livewire::actingAs($head)->test(ActivityReportPage::class)->assertDontSee('Laporan semester');
    $this->actingAs($head)->get(route('admin.report'))->assertOk()->assertSee('Laporan semester');
    $this->actingAs(User::factory()->laboran()->create())->get(route('lab.report'))->assertOk()->assertDontSee('Laporan semester');
    $this->actingAs(User::factory()->laboran()->create())->get(route('admin.report.semester'))->assertForbidden();
});

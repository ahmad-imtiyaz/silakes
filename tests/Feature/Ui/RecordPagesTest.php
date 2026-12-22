<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\MedicalRecordStatus;
use App\Enums\ReleaseRequestStatus;
use App\Enums\SimRole;
use App\Livewire\Simulation\Records\PatientIndex;
use App\Livewire\Simulation\Records\Privacy;
use App\Livewire\Simulation\Records\RecordShow;
use App\Livewire\Simulation\Records\Worklist;
use App\Models\ReferenceCode;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordAccessLog;
use App\Models\Simulation\SimReleaseRequest;
use App\Models\Simulation\SimVisit;
use App\Models\SimWorkspace;
use App\Models\User;
use Database\Seeders\ReferenceCodeSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(ReferenceCodeSeeder::class);

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::FrontDesk]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->session = $session->refresh();
    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();

    // Satu mahasiswa memegang semua peran U-01/U-02 agar bisa berganti "Bertugas sebagai".
    foreach ([SimRole::CareProvider, SimRole::MedicalRecords, SimRole::Coder] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function actAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function visitOf(SimWorkspace $ws, string $rm): SimVisit
{
    return inWorkspace($ws, fn () => SimVisit::query()->whereRelation('patient', 'rm_number', $rm)->sole());
}

it('menampilkan menu Rekam Medis sesuai peran', function () {
    $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::MedicalRecords->value])
        ->get(route('sim.home', $this->ws))
        ->assertOk()
        ->assertSee('Rekam Medis (U-02)')
        ->assertSee('Indeks &amp; Berkas', false)
        ->assertSee('Kerahasiaan');

    $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value])
        ->get(route('sim.home', $this->ws))
        ->assertOk()
        ->assertDontSee('Rekam Medis (U-02)');
});

it('mengunci isi klinis untuk petugas loket dan mencatat percobaannya', function () {
    actAs($this->ws, SimRole::FrontDesk);
    $visit = visitOf($this->ws, 'SIM-000004');

    Livewire::actingAs($this->student)->test(RecordShow::class, ['workspace' => $this->ws, 'visit' => $visit->id])
        ->assertSee('Isi klinis terkunci untuk peran Anda')
        ->assertDontSee('Kontrol tekanan darah rutin')
        ->assertDontSee('Hipertensi esensial');

    $log = inWorkspace($this->ws, fn () => SimRecordAccessLog::query()->sole());
    expect($log->was_allowed)->toBeFalse()
        ->and($log->user_id)->toBe($this->student->id)
        ->and($log->sim_role)->toBe(SimRole::FrontDesk->value);
});

it('menjalankan alur RME dari layar: lengkapi, cek, kode, verifikasi, finalisasi, adendum', function () {
    $visit = visitOf($this->ws, 'SIM-000013');

    actAs($this->ws, SimRole::CareProvider);
    Livewire::actingAs($this->student)->test(RecordShow::class, ['workspace' => $this->ws, 'visit' => $visit->id])
        ->assertSet('form.complaint', 'Diare sejak pagi (fiktif).') // isian draf dimuat ke formulir
        ->set('form.examination', 'Keadaan umum baik (teks latihan).')
        ->set('form.diagnosis_text', 'Diare (teks latihan).')
        ->set('form.procedure_text', 'Pemeriksaan fisik umum.')
        ->set('form.plan', 'Edukasi minum cukup (teks latihan).')
        ->set('form.signed', true)
        ->call('saveDraft')
        ->assertHasNoErrors();

    $this->travel(1)->minutes();

    actAs($this->ws, SimRole::MedicalRecords);
    $page = Livewire::actingAs($this->student)->test(RecordShow::class, ['workspace' => $this->ws, 'visit' => $visit->id])
        ->assertSee('Cek kelengkapan')
        ->call('openCheck');
    foreach (array_keys($page->get('marks')) as $key) {
        $page->set("marks.{$key}", true);
    }
    $page->call('submitCheck')->assertSee('Lengkap');

    actAs($this->ws, SimRole::Coder);
    $a09 = ReferenceCode::query()->where('code', 'A09')->value('id');
    Livewire::actingAs($this->student)->test(RecordShow::class, ['workspace' => $this->ws, 'visit' => $visit->id])
        ->set('codeId', (string) $a09)
        ->call('addCode')
        ->assertSee('Diare dan gastroenteritis')
        ->assertSee('Utama');

    actAs($this->ws, SimRole::MedicalRecords);
    $codeId = inWorkspace($this->ws, fn () => SimMedicalRecord::query()->where('sim_visit_id', $visit->id)->sole()->codes()->sole()->id);
    Livewire::actingAs($this->student)->test(RecordShow::class, ['workspace' => $this->ws, 'visit' => $visit->id])
        ->call('reviewCode', $codeId, true)
        ->call('verifyRecord')
        ->call('finalizeRecord')
        ->assertSee('Final');

    actAs($this->ws, SimRole::CareProvider);
    Livewire::actingAs($this->student)->test(RecordShow::class, ['workspace' => $this->ws, 'visit' => $visit->id])
        ->assertSee('Tambah adendum')
        ->call('openAddendum')
        ->set('form.plan', 'Edukasi minum cukup; kontrol 3 hari (teks latihan).')
        ->call('submitAddendum')
        ->assertHasErrors(['addendumReason'])
        ->set('addendumReason', 'Rencana kontrol belum tertulis')
        ->call('submitAddendum')
        ->assertHasNoErrors()
        ->assertSee('Riwayat adendum')
        ->assertSee('Versi 2');

    $record = inWorkspace($this->ws, fn () => SimMedicalRecord::query()->where('sim_visit_id', $visit->id)->sole());
    expect($record->status)->toBe(MedicalRecordStatus::Final)->and($record->version)->toBe(2);
});

it('mengembalikan RME tidak lengkap dengan catatan dari layar cek kelengkapan', function () {
    actAs($this->ws, SimRole::MedicalRecords);
    $visit = visitOf($this->ws, 'SIM-000003');

    $page = Livewire::actingAs($this->student)->test(RecordShow::class, ['workspace' => $this->ws, 'visit' => $visit->id])
        ->call('openCheck');
    foreach (array_keys($page->get('marks')) as $key) {
        $page->set("marks.{$key}", $key !== 'signature');
    }
    $page->call('submitCheck')
        ->set('checkNotes', 'Belum ada pengesahan petugas')
        ->call('submitCheck')
        ->assertSee('Dikembalikan')
        ->assertSee('Belum ada pengesahan petugas');
});

it('menampilkan daftar RME dan indeks berkas, lalu meminjamkan berkas', function () {
    actAs($this->ws, SimRole::MedicalRecords);

    Livewire::actingAs($this->student)->test(Worklist::class, ['workspace' => $this->ws])
        ->assertSee('SIM-000013')
        ->assertDontSee('SIM-000004') // sudah final, tidak di tab "Belum final"
        ->set('status', 'final')
        ->assertSee('SIM-000004');

    $patientId = inWorkspace($this->ws, fn () => simPatient('SIM-000007')->id);
    $unitId = inWorkspace($this->ws, fn () => simUnit('POLI-UMUM')->id);

    Livewire::actingAs($this->student)->test(PatientIndex::class, ['workspace' => $this->ws])
        ->set('search', 'Siti')
        ->assertSee('SIM-000007')
        ->call('selectPatient', $patientId)
        ->assertSee('Berkas ada di rak')
        ->call('openLend')
        ->set('lendUnitId', (string) $unitId)
        ->set('borrowerName', 'Sinta Maharani (fiktif)')
        ->call('lend')
        ->assertHasNoErrors()
        ->assertSee('Tracer')
        ->set('filter', 'out')
        ->assertSee('Dipinjam');
});

it('mencatat, menyetujui, lalu menyerahkan salinan RME dari halaman kerahasiaan', function () {
    actAs($this->ws, SimRole::MedicalRecords);
    $recordId = inWorkspace($this->ws, fn () => SimMedicalRecord::query()->where('status', MedicalRecordStatus::Final)->whereRelation('visit.patient', 'rm_number', 'SIM-000004')->sole()->id);

    $page = Livewire::actingAs($this->student)->test(Privacy::class, ['workspace' => $this->ws])
        ->call('openRequest')
        ->set('recordId', (string) $recordId)
        ->set('requesterName', 'Asuransi Sehat Sentosa (tiruan)')
        ->set('purpose', 'Klaim asuransi')
        ->call('submitRequest')
        ->assertSee('Menunggu');

    $requestId = inWorkspace($this->ws, fn () => SimReleaseRequest::query()->sole()->id);
    $page->call('approveRequest', $requestId)
        ->call('releaseCopy', $requestId)
        ->assertSee('Dirilis')
        ->assertSee('Cetak');

    expect(inWorkspace($this->ws, fn () => SimReleaseRequest::query()->sole()->status))->toBe(ReleaseRequestStatus::Released);
});

it('dosen pengampu membaca RME tanpa tombol ubah', function () {
    $lecturer = $this->session->practicumClass->lecturer;
    $visit = visitOf($this->ws, 'SIM-000001');

    $this->actingAs($lecturer)
        ->get(route('sim.records.show', [$this->ws, $visit->id]))
        ->assertOk()
        ->assertSee('Batuk dan pilek')
        ->assertDontSee('Simpan draf')
        ->assertDontSee('Verifikasi</button>', false);

    expect(inWorkspace($this->ws, fn () => SimRecordAccessLog::query()->sole()->sim_role))->toBe('supervisor');
});

it('menolak mahasiswa kelompok lain membuka RME', function () {
    $visit = visitOf($this->ws, 'SIM-000001');

    $this->actingAs(User::factory()->mahasiswa()->create())
        ->get(route('sim.records.show', [$this->ws, $visit->id]))
        ->assertForbidden();
});

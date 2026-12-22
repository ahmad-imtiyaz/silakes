<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\MedicalRecords\AssignRecordCode;
use App\Actions\Simulation\MedicalRecords\AttachRecordFile;
use App\Actions\Simulation\MedicalRecords\VerifyRecordCode;
use App\Enums\AncillaryOrderStatus;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Simulation\Records\CaseIndex;
use App\Livewire\Simulation\Records\RecordShow;
use App\Models\ReferenceCode;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimAncillaryOrder;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordAccessLog;
use App\Models\Simulation\SimRecordAttachment;
use App\Models\SimWorkspace;
use Database\Seeders\ReferenceCodeSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    // Sengaja tanpa travelTo: jam yang dimajukan membuat berkas unggahan sementara Livewire
    // dianggap kedaluwarsa sehingga lampiran terbaca sebagai berkas biner kosong.
    $this->seed(ReferenceCodeSeeder::class);
    Storage::fake(AttachRecordFile::DISK);

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::FrontDesk]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;
    foreach ([SimRole::MedicalRecords, SimRole::Coder, SimRole::CareProvider] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
    $this->actAs = fn (SimRole $role) => session(['sim_role.'.$this->ws->id => $role->value]);
});

function recordOf(SimWorkspace $ws, string $rm): SimMedicalRecord
{
    return inWorkspace($ws, fn () => SimMedicalRecord::query()->whereRelation('visit.patient', 'rm_number', $rm)->with('visit')->sole());
}

describe('indeks kasus', function () {
    it('menyusun indeks diagnosis, tindakan, dan dokter dari kode RME dalam periode', function () {
        ($this->actAs)(SimRole::Coder);

        // Paket data: SIM-000004 (I10 + 89.7, 10 hari lalu) dan SIM-000002 (J06.9).
        $page = Livewire::actingAs($this->student)->test(CaseIndex::class, ['workspace' => $this->ws])
            ->assertSee('I10')->assertSee('J06.9')->assertDontSee('89.7')
            ->set('search', 'I10')
            ->assertSee('I10')->assertDontSee('J06.9')
            ->set('search', '')
            ->set('tab', 'tindakan')
            ->assertSee('89.7')->assertDontSee('J06.9')
            ->set('tab', 'diagnosis')
            ->set('preset', '7')
            ->assertDontSee('I10');

        $doctor = recordOf($this->ws, 'SIM-000004')->visit->doctor()->first();
        $page->set('preset', '30')->set('tab', 'dokter')->assertSee($doctor->name)->assertSee('I10');
    });

    it('tidak menghitung kode yang ditolak verifikator', function () {
        $record = recordOf($this->ws, 'SIM-000013');
        $code = asSimRole($this->ws, SimRole::Coder, fn () => app(AssignRecordCode::class)->handle($record, ReferenceCode::query()->where('code', 'A09')->firstOrFail()));

        ($this->actAs)(SimRole::Coder);
        Livewire::actingAs($this->student)->test(CaseIndex::class, ['workspace' => $this->ws])->assertSee('A09')->assertSee('Menunggu');

        asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(VerifyRecordCode::class)->handle($code, false));
        Livewire::actingAs($this->student)->test(CaseIndex::class, ['workspace' => $this->ws])->assertDontSee('A09');
    });

    it('hanya untuk peran yang boleh melihat isi klinis', function () {
        $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value])
            ->get(route('sim.records.cases', $this->ws))->assertForbidden();

        $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::Coder->value])
            ->get(route('sim.home', $this->ws))->assertSee('Indeks Kasus');

        $this->actingAs($this->lecturer)->get(route('sim.records.cases', $this->ws))->assertOk()->assertSee('Indeks diagnosis');
    });
});

describe('hasil penunjang & lampiran di RME', function () {
    it('menampilkan hasil penunjang kunjungan di RME', function () {
        $record = recordOf($this->ws, 'SIM-000013');
        inWorkspace($this->ws, fn () => SimAncillaryOrder::query()->create([
            'sim_visit_id' => $record->sim_visit_id,
            'sim_service_unit_id' => simUnit('LAB')->id,
            'sim_service_type_id' => simServiceType('LAB-DL')->id,
            'status' => AncillaryOrderStatus::Done,
            'requested_at' => now()->subHour(),
            'completed_at' => now(),
            'result_text' => 'Hasil latihan: dalam batas normal.',
        ]));

        ($this->actAs)(SimRole::MedicalRecords);
        Livewire::actingAs($this->student)->test(RecordShow::class, ['workspace' => $this->ws, 'visit' => $record->sim_visit_id])
            ->assertSee('Hasil penunjang')
            ->assertSee('Hasil latihan: dalam batas normal.');
    });

    it('melampirkan berkas, membatasi pembukaannya, dan mencatat log akses', function () {
        $record = recordOf($this->ws, 'SIM-000013');
        ($this->actAs)(SimRole::CareProvider);

        $page = Livewire::actingAs($this->student)->test(RecordShow::class, ['workspace' => $this->ws, 'visit' => $record->sim_visit_id])
            ->assertSee('Lampiran simulasi')
            ->call('saveAttachment')
            ->assertHasErrors(['attachmentTitle' => 'required', 'attachmentFile' => 'required'])
            ->set('attachmentTitle', 'Hasil lab tiruan')
            ->set('attachmentFile', UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'))
            ->call('saveAttachment')
            ->assertHasErrors(['attachmentFile' => 'mimes'])
            ->set('attachmentFile', UploadedFile::fake()->createWithContent('hasil-lab.pdf', "%PDF-1.4\n% berkas latihan\n%%EOF\n"))
            ->call('saveAttachment')
            ->assertHasNoErrors()
            ->assertSee('Hasil lab tiruan');

        $attachment = inWorkspace($this->ws, fn () => SimRecordAttachment::query()->sole());
        Storage::disk(AttachRecordFile::DISK)->assertExists($attachment->path);
        expect($attachment->original_name)->toBe('hasil-lab.pdf')
            ->and($attachment->uploader_sim_role)->toBe('care_provider');

        $url = route('sim.records.attachment', [$this->ws, $attachment->id]);
        $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::FrontDesk->value])->get($url)->assertForbidden();
        $this->actingAs($this->student)->withSession(['sim_role.'.$this->ws->id => SimRole::MedicalRecords->value])->get($url)->assertOk();

        $logs = inWorkspace($this->ws, fn () => SimRecordAccessLog::query()->where('sim_medical_record_id', $record->id)->whereIn('sim_role', ['front_desk', 'medical_records'])->get());
        expect($logs->firstWhere('sim_role', 'front_desk')->was_allowed)->toBeFalse()
            ->and($logs->firstWhere('sim_role', 'medical_records')->was_allowed)->toBeTrue();

        $page->call('removeAttachment', $attachment->id)->assertDontSee('Hasil lab tiruan');
        Storage::disk(AttachRecordFile::DISK)->assertMissing($attachment->path);
    });

    it('menolak lampiran baru pada RME final dan pada peran tanpa hak', function () {
        $final = recordOf($this->ws, 'SIM-000004');
        $file = UploadedFile::fake()->createWithContent('rujukan.pdf', "%PDF-1.4\n%%EOF\n");

        expect(fn () => asSimRole($this->ws, SimRole::MedicalRecords, fn () => app(AttachRecordFile::class)->handle($final, 'Surat rujukan', $file)))
            ->toThrow(BusinessRuleException::class, 'RME sudah final');

        $draft = recordOf($this->ws, 'SIM-000013');
        expect(fn () => asSimRole($this->ws, SimRole::Coder, fn () => app(AttachRecordFile::class)->handle($draft, 'Surat rujukan', $file)))
            ->toThrow(AuthorizationException::class);
    });
});

<?php

use App\Enums\LabActionStatus;
use App\Livewire\Lab\Quality\ActionIndex;
use App\Livewire\Lab\Quality\DocumentIndex;
use App\Livewire\Lab\Quality\IndicatorIndex;
use App\Models\AcademicTerm;
use App\Models\ControlledDocument;
use App\Models\LabActionPlan;
use App\Models\LabIndicator;
use App\Models\LabIndicatorSnapshot;
use App\Models\User;
use Database\Seeders\DemoReadySeeder;
use Database\Seeders\LabQualitySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Tampilan mutu lab bagian 28-3a: Indikator Mutu Lab, Dokumen Terkendali, RTL Temuan (+ cetak, berkas, menu).
 */
beforeEach(function () {
    Storage::fake('local');
    $this->travelTo(now()->setDate(2027, 4, 15)->setTime(9, 0));
    $this->seed(LabQualitySeeder::class);
    $this->head = User::factory()->kepalaLab()->create();
    $this->laboran = User::factory()->laboran()->create();
    $this->term = AcademicTerm::query()->create(['name' => 'Genap 2026/2027', 'starts_on' => '2027-02-01', 'ends_on' => '2027-07-31', 'is_active' => true]);
});

test('Kepala Lab membuka Indikator Mutu Lab, menelusuri, mengubah target, menetapkan, dan membuat RTL', function () {
    $this->actingAs($this->head)->get(route('admin.quality.indicators'))->assertOk()
        ->assertSee(['Indikator Mutu Lab', 'RTL Temuan', 'Dokumen Terkendali', 'Ketersediaan dokumen pengelolaan wajib', 'Tindak lanjut temuan audit', 'Genap 2026/2027', '0 dari 8']);
    $this->actingAs($this->laboran)->get(route('admin.quality.indicators'))->assertForbidden();

    $page = Livewire::actingAs($this->head)->test(IndicatorIndex::class)
        ->call('toggleTrace', LabIndicator::query()->where('code', 'IML-1')->value('id'))
        ->assertSee(['Telusuri IML-1', 'DOK-LAB-001', 'Belum ada berkas']);

    $iml4 = LabIndicator::query()->where('code', 'IML-4')->firstOrFail();
    $page->call('openTarget', $iml4->id)->set('targetValue', '85')->call('saveTarget')->assertHasNoErrors();
    expect((float) $iml4->refresh()->target_value)->toBe(85.0);

    $iml1 = LabIndicator::query()->where('code', 'IML-1')->firstOrFail();
    $page->call('actionForIndicator', $iml1->id)->assertSet('aSource', 'indicator')
        ->set('aCorrectiveAction', 'Unggah dokumen wajib yang belum ada')->set('aPicId', (string) $this->laboran->id)->set('aDueOn', '2027-05-15')
        ->call('saveActionPlan')->assertHasNoErrors();
    expect(LabActionPlan::query()->where('source_type', 'indicator')->where('source_id', $iml1->id)->exists())->toBeTrue();

    $page->call('setSnapshots');
    expect(LabIndicatorSnapshot::query()->count())->toBe(7);
    $this->actingAs($this->head)->get(route('admin.quality.indicators'))->assertSee('Ditetapkan');
    $this->actingAs($this->head)->get(route('admin.quality.indicators.print', ['semester' => $this->term->id]))->assertOk()
        ->assertSee(['Indikator Monitoring Laboratorium', 'Angka ditetapkan', 'Kepala Laboratorium'])->assertDontSee('DATA SIMULASI');
});

test('dokumen terkendali: Kepala Lab mengunggah revisi, laboran hanya melihat dokumen berlaku dan mengunduhnya', function () {
    $this->travelBack(); // unggahan sementara Livewire kedaluwarsa bila waktu digeser
    $doc = ControlledDocument::query()->where('code', 'DOK-LAB-005')->firstOrFail();
    Livewire::actingAs($this->head)->test(DocumentIndex::class)
        ->assertSee(['0 / 8', 'Belum ada berkas'])
        ->call('openForm', $doc->id)
        ->set('dEffectiveOn', today()->toDateString())->set('dFile', UploadedFile::fake()->createWithContent('sop-peminjaman.pdf', DemoReadySeeder::samplePdf()))
        ->call('saveDocument')->assertHasNoErrors();
    expect($doc->refresh()->revision)->toBe(0)->and($doc->file_name)->toBe('sop-peminjaman.pdf');

    Livewire::actingAs($this->head)->test(DocumentIndex::class)->call('openWithdraw', $doc->id)->set('withdrawReason', '')->call('withdraw');
    expect($doc->refresh()->isWithdrawn())->toBeFalse();

    $this->actingAs($this->laboran)->get(route('lab.documents'))->assertOk()
        ->assertSee(['Dokumen Lab', 'SOP Peminjaman dan Pengembalian Alat'])->assertDontSee(['SK Pengelola Laboratorium', 'Tambah dokumen']);
    $this->actingAs($this->laboran)->get(route('lab-quality.document', $doc))->assertOk();
    $this->actingAs(User::factory()->mahasiswa()->create())->get(route('lab-quality.document', $doc))->assertForbidden();
    $this->actingAs($this->head)->get(route('admin.quality.documents.print'))->assertOk()->assertSee(['Daftar Kendali Dokumen Laboratorium', 'DOK-LAB-005']);
});

test('RTL: Kepala Lab menetapkan PIC, laboran mencatat bukti di RTL Saya, Kepala Lab memverifikasi', function () {
    $this->travelBack(); // unggahan sementara Livewire kedaluwarsa bila waktu digeser
    $plan = LabActionPlan::query()->create(['number' => 'RTL-0001', 'academic_term_id' => $this->term->id, 'source_type' => 'audit_item', 'source_label' => 'AKL-0001 · E1 Pedoman dan SOP tersedia',
        'finding' => 'SOP peminjaman belum disahkan', 'corrective_action' => 'Sahkan SOP', 'status' => LabActionStatus::Open]);

    $this->actingAs($this->head)->get(route('admin.quality.actions'))->assertOk()->assertSee(['RTL-0001', 'Tanpa PIC', 'Tetapkan PIC', 'Cetak Lampiran 4']);
    Livewire::actingAs($this->head)->test(ActionIndex::class)
        ->call('editActionPlan', $plan->id)->set('aPicId', (string) $this->laboran->id)->set('aDueOn', today()->addDays(20)->toDateString())->call('saveActionPlan')->assertHasNoErrors();
    expect($plan->refresh()->pic_id)->toBe($this->laboran->id);

    $this->actingAs($this->laboran)->get(route('lab.actions'))->assertOk()->assertSee(['RTL Saya', 'RTL-0001', 'Catat bukti'])->assertDontSee(['Tambah RTL', 'Verifikasi']);
    $other = LabActionPlan::query()->create(['number' => 'RTL-0002', 'source_type' => 'manual', 'finding' => 'Temuan lain milik orang lain', 'pic_id' => $this->head->id, 'due_on' => today()->addDays(30), 'status' => LabActionStatus::Open]);
    $this->actingAs($this->laboran)->get(route('lab.actions'))->assertDontSee('RTL-0002');

    Livewire::actingAs($this->laboran)->withQueryParams([])->test(ActionIndex::class)->assertSet('manage', false)
        ->call('openEvidence', $plan->id)->set('evidenceText', 'SOP disahkan 20 Apr 2027')->set('evidenceFile', UploadedFile::fake()->createWithContent('sop.pdf', DemoReadySeeder::samplePdf()))
        ->call('saveEvidence')->assertHasNoErrors();
    expect($plan->refresh()->status)->toBe(LabActionStatus::AwaitingVerification);
    $this->actingAs($this->laboran)->get(route('lab-quality.action-file', $plan))->assertOk();
    $this->actingAs(User::factory()->laboran()->create())->get(route('lab-quality.action-file', $plan))->assertForbidden();

    Livewire::actingAs($this->head)->test(ActionIndex::class)->call('openVerify', $plan->id)->call('verify', true);
    expect($plan->refresh()->status)->toBe(LabActionStatus::Done);
    $this->actingAs($this->head)->get(route('admin.quality.actions.print', ['status' => 'semua']))->assertOk()
        ->assertSee(['Rencana Tindak Lanjut Temuan', 'Temuan/Kesenjangan', 'RTL-0001', 'SOP disahkan 20 Apr 2027']);
    expect($other->exists)->toBeTrue();
});

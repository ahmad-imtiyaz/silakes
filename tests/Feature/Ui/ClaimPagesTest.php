<?php

use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Enums\ClaimFollowUp;
use App\Enums\ClaimResult;
use App\Enums\ClaimStatus;
use App\Enums\MedicalRecordStatus;
use App\Enums\SimRole;
use App\Grading\AnswerKey;
use App\Livewire\Simulation\Finance\ClaimIndex;
use App\Livewire\Simulation\Finance\ClaimShow;
use App\Livewire\Simulation\Finance\JournalIndex;
use App\Models\SimRoleAssignment;
use App\Models\Simulation\SimClaim;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimPayer;
use App\Models\SimWorkspace;
use Database\Seeders\ReferenceCodeSeeder;
use Livewire\Livewire;

/*
 * Halaman Klaim Penjamin U-05B (langkah 24-5b): siap diklaim, berkas KLM- dengan pratinjau VK-1–VK-5, ajukan ke
 * verifikator tiruan, pembayaran BKM-, berkas susulan, pengalihan ke pasien, cetak, status klaim di detail tagihan.
 * Tanggal uji 15 Feb 2027 → bulan pelayanan Januari 2027.
 */
beforeEach(function () {
    $this->travelTo(now()->setDate(2027, 2, 15)->setTime(9, 0));
    $this->seed(ReferenceCodeSeeder::class);

    $session = createPracticumSession(studentCount: 1, groupSize: 1, roles: [SimRole::FinanceOfficer]);
    $lecturer = $session->practicumClass->lecturer;
    app(PrepareSession::class)->handle($session, $lecturer);
    app(StartSession::class)->handle($session->refresh(), $lecturer);

    $this->ws = $session->workspaces()->firstOrFail();
    $this->student = $this->ws->members()->firstOrFail();
    $this->lecturer = $lecturer;

    foreach ([SimRole::Approver, SimRole::Cashier, SimRole::Executive, SimRole::HrOfficer] as $role) {
        SimRoleAssignment::query()->create(['sim_workspace_id' => $this->ws->id, 'user_id' => $this->student->id, 'sim_role' => $role]);
    }
});

function cpAs(SimWorkspace $ws, SimRole $role): void
{
    session(['sim_role.'.$ws->id => $role->value]);
}

function cpPayerId(SimWorkspace $ws, string $code): int
{
    return inWorkspace($ws, fn () => SimPayer::query()->where('code', $code)->value('id'));
}

/** Susun draf berkas reguler Januari untuk penjamin lewat tab Siap diklaim. */
function cpPrepared(SimWorkspace $ws, $student, string $payer = 'JKN', string $kind = 'regular'): SimClaim
{
    cpAs($ws, SimRole::FinanceOfficer);
    Livewire::actingAs($student)->test(ClaimIndex::class, ['workspace' => $ws])
        ->call('prepare', cpPayerId($ws, $payer), '2027-01', $kind)
        ->assertRedirect();

    return inWorkspace($ws, fn () => SimClaim::query()->latest('id')->firstOrFail());
}

it('menu Klaim Penjamin tampil setelah Penggajian; Pimpinan membaca; Kasir & Bagian SDM ditolak; dosen membaca', function () {
    cpAs($this->ws, SimRole::FinanceOfficer);
    $this->actingAs($this->student)->get(route('sim.finance.claims', $this->ws))
        ->assertOk()
        ->assertSee('DATA SIMULASI – BUKAN DATA PASIEN NYATA')
        ->assertSeeInOrder(['Penggajian', 'Klaim Penjamin'])
        ->assertSee(['JKN', 'Januari 2027', 'Susun berkas reguler', 'VK-1', 'VK-5', 'Rp1.380.000']);

    $this->actingAs($this->student)->get(route('sim.finance.claims', [$this->ws, 'tab' => 'tarif']))
        ->assertOk()->assertSee(['RJ-01', 'Infeksi saluran napas &amp; demam', 'RI-01', 'Rp120.000'], false);

    cpAs($this->ws, SimRole::Executive);
    $this->actingAs($this->student)->get(route('sim.finance.claims', $this->ws))->assertOk()->assertSee('Mode lihat')->assertDontSee('Susun berkas reguler');

    foreach ([SimRole::Cashier, SimRole::HrOfficer] as $role) {
        cpAs($this->ws, $role);
        $this->actingAs($this->student)->get(route('sim.finance.claims', $this->ws))->assertForbidden();
    }

    $this->actingAs($this->lecturer)->get(route('sim.finance.claims', $this->ws))->assertOk()->assertDontSee('Susun berkas reguler');
});

it('draf memuat pratinjau VK, bisa dikurangi; ajukan → 4 layak Rp1.330.000, SIM-000019 pending, SIM-000012 tidak layak; bayar BKM', function () {
    $claim = cpPrepared($this->ws, $this->student);

    $page = Livewire::actingAs($this->student)->test(ClaimShow::class, ['workspace' => $this->ws, 'claim' => $claim->id])
        ->assertSee([$claim->claim_number, 'Draf', 'SIM-000019', 'RME kunjungan belum final', 'SIM-000012', 'tidak aktif', '6 dari 6', 'Rp1.380.000']);

    // Kurangi satu kunjungan lalu simpan, kemudian kembalikan semuanya.
    $all = $page->get('selected');
    $page->set('selected', array_slice($all, 1))->call('saveDraft')->assertSee('5 dari 6');
    expect(inWorkspace($this->ws, fn () => $claim->items()->count()))->toBe(5);

    $page->set('selected', $all)
        ->call('submit')
        ->assertSee(['Terverifikasi', 'Rp1.330.000', '+Rp150.000', 'Catat pembayaran klaim', 'TIRUAN-VRF-']);

    $claim->refresh();
    expect($claim->status)->toBe(ClaimStatus::Verified)->and((float) $claim->approved_amount)->toBe(1330000.0);

    // Bagian Keuangan tidak bisa mengalihkan ke pasien (tombol hanya Pemberi Persetujuan).
    $page->assertDontSee('Alihkan ke pasien')->assertSee('Menunggu Pemberi Persetujuan mengalihkan ke tanggungan pasien');

    $page->call('openPayment')->set('paidOn', '2027-02-15')->call('recordPayment')->assertHasNoErrors()->assertSee('Bukti kas masuk');
    expect($claim->refresh()->status)->toBe(ClaimStatus::Paid);

    // Kunci jawaban: klaim JKN bulan lalu sesuai (4 layak, Rp1.330.000, dibayar).
    $rows = collect(inWorkspace($this->ws, fn () => (new AnswerKey($this->ws->refresh()))->checks()))->keyBy('key');
    expect($rows['u05b.claim_jkn']['status'])->toBe('match')
        ->and($rows['u05b.claim_jkn']['unit'])->toBe('U-05B');

    $this->actingAs($this->student)->get(route('sim.finance.claim.print', [$this->ws, $claim->id]))
        ->assertOk()->assertSee(['DATA SIMULASI – BUKAN DATA PASIEN NYATA', 'Hasil Verifikasi Klaim', 'SIM-000012', 'VK-1', 'Rp1.330.000']);
    $this->actingAs($this->student)->get(route('sim.finance.claim.receipt', [$this->ws, $claim->id]))
        ->assertOk()->assertSee(['Bukti Kas Masuk', $claim->receipt_number, 'Rp1.330.000', 'Rp1.180.000', '+Rp150.000']);

    // Jurnal pembayaran klaim menaut ke halaman berkas.
    Livewire::actingAs($this->student)->test(JournalIndex::class, ['workspace' => $this->ws])
        ->set('month', '2027-02')
        ->assertSee($claim->claim_number)
        ->assertSeeHtml(route('sim.finance.claim', [$this->ws, $claim->id]));

    // Pemberi Persetujuan mengalihkan SIM-000012 ke tanggungan pasien.
    $item = inWorkspace($this->ws, fn () => $claim->items()->where('result', ClaimResult::Rejected->value)->firstOrFail());
    cpAs($this->ws, SimRole::Approver);
    Livewire::actingAs($this->student)->test(ClaimShow::class, ['workspace' => $this->ws, 'claim' => $claim->id])
        ->assertDontSee('Catat pembayaran klaim')
        ->call('openTransfer', $item->id)
        ->set('transferNote', 'Kartu tidak aktif, ditagihkan ke pasien')
        ->call('transfer')
        ->assertHasNoErrors()
        ->assertSee('Dialihkan ke tanggungan pasien');
    expect($item->refresh()->follow_up)->toBe(ClaimFollowUp::TransferredToPatient);

    // Detail tagihan menampilkan status klaim kunjungan.
    cpAs($this->ws, SimRole::Cashier);
    $this->actingAs($this->student)->get(route('sim.billing.show', [$this->ws, $item->sim_bill_id]))
        ->assertOk()->assertSee(['Status klaim penjamin', $claim->claim_number, 'Tidak layak', 'Dialihkan ke tanggungan pasien']);
});

it('kunjungan pending diajukan di berkas susulan setelah RME final; draf bisa dihapus', function () {
    $claim = cpPrepared($this->ws, $this->student);
    Livewire::actingAs($this->student)->test(ClaimShow::class, ['workspace' => $this->ws, 'claim' => $claim->id])->call('submit');

    inWorkspace($this->ws, fn () => SimMedicalRecord::query()->whereHas('visit.patient', fn ($query) => $query->where('rm_number', 'SIM-000019'))
        ->update(['status' => MedicalRecordStatus::Final->value, 'finalized_at' => now()]));

    Livewire::actingAs($this->student)->test(ClaimIndex::class, ['workspace' => $this->ws])
        ->assertSee('Susun berkas susulan');

    $resubmission = cpPrepared($this->ws, $this->student, 'JKN', 'resubmission');
    Livewire::actingAs($this->student)->test(ClaimShow::class, ['workspace' => $this->ws, 'claim' => $resubmission->id])
        ->assertSee(['Susulan dari '.$claim->claim_number, 'RJ-01'])
        ->call('submit')
        ->assertSee(['Rp120.000', 'Layak']);

    Livewire::actingAs($this->student)->test(ClaimShow::class, ['workspace' => $this->ws, 'claim' => $claim->id])
        ->assertSee(['Diajukan di berkas susulan', $resubmission->claim_number]);

    // Draf asuransi dihapus → kunjungannya siap diklaim lagi.
    $draft = cpPrepared($this->ws, $this->student, 'ASR');
    Livewire::actingAs($this->student)->test(ClaimShow::class, ['workspace' => $this->ws, 'claim' => $draft->id])
        ->assertSee('SIM-000008')
        ->call('deleteDraft')
        ->assertRedirect();
    expect(inWorkspace($this->ws, fn () => SimClaim::query()->whereKey($draft->id)->exists()))->toBeFalse();
});

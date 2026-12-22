<?php

use App\Http\Controllers\SimPrintController;
use App\Http\Controllers\SimRoleController;
use App\Livewire\Simulation\Billing\BillIndex;
use App\Livewire\Simulation\Billing\BillShow;
use App\Livewire\Simulation\Billing\CashSummary;
use App\Livewire\Simulation\Home;
use App\Livewire\Simulation\Records\PatientIndex;
use App\Livewire\Simulation\Records\Privacy;
use App\Livewire\Simulation\Records\RecordShow;
use App\Livewire\Simulation\Records\Worklist;
use App\Livewire\Simulation\Service\Ancillary;
use App\Livewire\Simulation\Service\Inpatient;
use App\Livewire\Simulation\Service\Queue;
use App\Livewire\Simulation\Service\Registration;
use App\Livewire\Simulation\Service\VisitShow;
use Illuminate\Support\Facades\Route;

/*
 * Ruang simulasi (AGENT.md §6). Hak akses diperiksa di setiap halaman lewat
 * InteractsWithSimulation (Policy workspace + peran simulasi aktif).
 */
Route::prefix('simulasi/ws/{workspace}')->name('sim.')->group(function () {
    Route::livewire('/', Home::class)->name('home');
    Route::post('peran', SimRoleController::class)->name('role.switch');

    // U-01 Pelayanan
    Route::livewire('pelayanan/pendaftaran', Registration::class)->name('registration');
    Route::livewire('pelayanan/antrean', Queue::class)->name('queue');
    Route::livewire('pelayanan/kunjungan/{visit}', VisitShow::class)->name('visit')->whereNumber('visit');
    Route::livewire('pelayanan/penunjang', Ancillary::class)->name('ancillary');
    Route::livewire('pelayanan/rawat-inap', Inpatient::class)->name('inpatient');

    // U-02 Rekam Medis
    Route::livewire('rekam-medis/indeks', PatientIndex::class)->name('records.index');
    Route::livewire('rekam-medis/rme', Worklist::class)->name('records');
    Route::livewire('rekam-medis/rme/{visit}', RecordShow::class)->name('records.show')->whereNumber('visit');
    Route::livewire('rekam-medis/kerahasiaan', Privacy::class)->name('records.privacy');

    // U-05B Tagihan & Kasir
    Route::livewire('keuangan/tagihan', BillIndex::class)->name('billing');
    Route::livewire('keuangan/tagihan/{bill}', BillShow::class)->name('billing.show')->whereNumber('bill');
    Route::livewire('keuangan/rekap-kas', CashSummary::class)->name('billing.cash');
    Route::get('keuangan/kuitansi/{payment}', [SimPrintController::class, 'receipt'])->name('billing.receipt')->whereNumber('payment');
    Route::get('keuangan/rekap-kas/cetak', [SimPrintController::class, 'cashSummary'])->name('billing.cash.print');
});

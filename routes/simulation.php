<?php

use App\Http\Controllers\SimRoleController;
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
});

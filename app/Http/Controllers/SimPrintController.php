<?php

namespace App\Http\Controllers;

use App\Actions\Simulation\MedicalRecords\AccessClinicalContent;
use App\Actions\Simulation\MedicalRecords\AttachRecordFile;
use App\Enums\SimRole;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Livewire\Simulation\Billing\BillIndex;
use App\Livewire\Simulation\Billing\CashSummary;
use App\Livewire\Simulation\Service\Registration;
use App\Models\Simulation\SimFacility;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayment;
use App\Models\Simulation\SimQueueTicket;
use App\Models\Simulation\SimRecordAttachment;
use App\Models\SimWorkspace;
use App\Simulation\Billing\CashReport;
use App\Simulation\WorkspaceEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dokumen cetak dari ruang simulasi (kuitansi, rekap kas). Setiap dokumen memuat label
 * "DATA SIMULASI – BUKAN DATA PASIEN NYATA" (AGENT.md §2.2).
 */
class SimPrintController
{
    public function receipt(Request $request, SimWorkspace $workspace, int $payment): View
    {
        $this->enter($request, $workspace);

        $payment = SimPayment::query()
            ->with(['bill.visit.patient', 'bill.visit.serviceUnit', 'bill.payer', 'bill.items', 'receiver', 'approver', 'correctedPayment'])
            ->findOrFail($payment);

        return view('simulation.print.receipt', [
            'payment' => $payment,
            'bill' => $payment->bill,
            'facility' => SimFacility::query()->first(),
            'title' => 'Kuitansi '.$payment->receipt_number,
        ]);
    }

    public function cashSummary(Request $request, SimWorkspace $workspace, CashReport $report): View
    {
        $this->enter($request, $workspace);

        $date = CashSummary::parseDate((string) $request->query('tanggal', now()->toDateString()));

        return view('simulation.print.cash-summary', [
            'report' => $report->for($date),
            'facility' => SimFacility::query()->first(),
            'title' => 'Rekap kas '.$date->translatedFormat('d M Y'),
        ]);
    }

    /**
     * Kartu identitas berobat pasien (dokumen Bu Arum, U-01: "kartu registrasi").
     */
    public function patientCard(Request $request, SimWorkspace $workspace, int $patient): View
    {
        $this->enterAsRegistrar($request, $workspace);

        $patient = SimPatient::query()->with('defaultPayer')->findOrFail($patient);

        return view('simulation.print.patient-card', [
            'patient' => $patient,
            'facility' => SimFacility::query()->first(),
            'title' => 'Kartu pasien '.$patient->rm_number,
        ]);
    }

    /**
     * Tiket antrean (dokumen Bu Arum, U-01: "tiket antrean").
     */
    public function queueTicket(Request $request, SimWorkspace $workspace, int $ticket): View
    {
        $this->enterAsRegistrar($request, $workspace);

        $ticket = SimQueueTicket::query()->with(['visit.patient', 'visit.doctor', 'visit.payer', 'serviceUnit'])->findOrFail($ticket);

        return view('simulation.print.queue-ticket', [
            'ticket' => $ticket,
            'facility' => SimFacility::query()->first(),
            'title' => "Tiket antrean {$ticket->serviceUnit->name} nomor {$ticket->number}",
        ]);
    }

    /**
     * Membuka lampiran RME. Lampiran termasuk isi klinis: setiap percobaan dicatat di log akses.
     */
    public function recordAttachment(Request $request, SimWorkspace $workspace, int $attachment, AccessClinicalContent $access): StreamedResponse
    {
        $this->enterWorkspace($request, $workspace);

        $attachment = SimRecordAttachment::query()->with('medicalRecord')->findOrFail($attachment);
        abort_unless($access->attempt($attachment->medicalRecord), 403, 'Lampiran ini termasuk isi klinis dan hanya bisa dibuka peran yang berwenang.');

        $disk = Storage::disk(AttachRecordFile::DISK);
        abort_unless($disk->exists($attachment->path), 404);

        return $disk->response($attachment->path, $attachment->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function enter(Request $request, SimWorkspace $workspace): void
    {
        $this->enterWorkspace($request, $workspace);
        abort_unless(BillIndex::canOpen(), 403, 'Dokumen ini untuk Kasir dan Pimpinan.');
    }

    private function enterAsRegistrar(Request $request, SimWorkspace $workspace): void
    {
        $this->enterWorkspace($request, $workspace);
        abort_unless(Registration::canOpen(), 403, 'Dokumen ini untuk petugas pendaftaran.');
    }

    private function enterWorkspace(Request $request, SimWorkspace $workspace): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        app(WorkspaceEntry::class)->enter($user, $workspace, SimRole::tryFrom((string) $request->session()->get(InteractsWithSimulation::roleSessionKey($workspace))));
    }
}

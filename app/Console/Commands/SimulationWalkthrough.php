<?php

namespace App\Console\Commands;

use App\Actions\Practicum\ArchiveAndResetWorkspace;
use App\Actions\Practicum\PrepareSession;
use App\Actions\Practicum\StartSession;
use App\Actions\Simulation\Inpatient\AdmitPatient;
use App\Actions\Simulation\Inpatient\DischargePatient;
use App\Actions\Simulation\Inpatient\MarkBedReady;
use App\Actions\Simulation\Inpatient\TransferBed;
use App\Actions\Simulation\Registration\AddVisitService;
use App\Actions\Simulation\Registration\RegisterPatient;
use App\Actions\Simulation\Registration\RegisterVisit;
use App\Actions\Simulation\Registration\StartService;
use App\Enums\BedClass;
use App\Enums\BedStatus;
use App\Enums\DischargeStatus;
use App\Enums\SessionStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\PracticumSession;
use App\Models\Simulation\SimBed;
use App\Models\Simulation\SimPatient;
use App\Models\Simulation\SimPayer;
use App\Models\Simulation\SimServiceType;
use App\Models\Simulation\SimServiceUnit;
use App\Models\Simulation\SimVisit;
use App\Models\Simulation\SimVisitService;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\CurrentWorkspace;
use App\Simulation\SimGate;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

/**
 * Alat bantu LOKAL untuk mencoba logika simulasi sebelum tampilannya dibuat.
 * Menjalankan skenario bukti praktik U-01 pada data demo, langkah demi langkah.
 */
class SimulationWalkthrough extends Command
{
    protected $signature = 'sim:walkthrough {--reset : Arsipkan hasil lalu kembalikan workspace ke data awal}';

    protected $description = 'Coba alur U-01 di data demo (lokal saja): pasien lama → IGD → rawat inap → pindah tempat tidur → pulang';

    private SimWorkspace $workspace;

    public function handle(CurrentWorkspace $current): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->components->error('Perintah ini hanya untuk komputer lokal (APP_ENV=local).');

            return self::FAILURE;
        }

        $session = PracticumSession::query()
            ->whereHas('practicumClass', fn ($q) => $q->where('name', '4A'))
            ->with('practicumClass.lecturer')
            ->first();

        if ($session === null) {
            $this->components->error('Data demo belum ada. Jalankan dulu: php artisan migrate:fresh --seed');

            return self::FAILURE;
        }

        $lecturer = $session->practicumClass->lecturer;

        $this->newLine();
        $this->line('  <bg=yellow;fg=black> DATA SIMULASI – BUKAN DATA PASIEN NYATA </>');
        $this->newLine();

        $this->prepareSession($session, $lecturer);

        $this->workspace = $session->workspaces()->with(['owner', 'roleAssignments.user'])->orderBy('id')->firstOrFail();

        if ($this->option('reset')) {
            return $this->reset($lecturer);
        }

        try {
            $this->runScenario($current);
        } finally {
            Date::setTestNow();
            Auth::logout();
        }

        $this->newLine();
        $this->components->info("Selesai. Data tersimpan di workspace #{$this->workspace->id}.");
        $this->components->bulletList([
            "Buka phpMyAdmin → database silakes → tabel sim_visits, sim_visit_services, sim_admissions, sim_bed_occupancies (kolom sim_workspace_id = {$this->workspace->id})",
            'Jejak aktivitas ada di tabel activity_log (log_name = sim)',
            'Jalankan lagi perintah ini untuk mengulang alurnya, atau tambahkan --reset untuk mencoba arsip & reset',
        ]);

        return self::SUCCESS;
    }

    private function prepareSession(PracticumSession $session, User $lecturer): void
    {
        $this->title('1. Dosen membuka sesi praktikum', $lecturer->name);

        if ($session->status === SessionStatus::Planned) {
            $count = app(PrepareSession::class)->handle($session, $lecturer)->count();
            $this->ok("Sesi disiapkan: {$count} workspace dibuat (satu per kelompok), masing-masing berisi salinan RSU Sehat Bersama.");
        }

        if ($session->refresh()->status === SessionStatus::Ready) {
            app(StartSession::class)->handle($session, $lecturer);
            $this->ok('Sesi dibuka.');
        }

        $this->ok("Status sesi: {$session->status->label()} · kode presensi: <options=bold>{$session->attendance_code}</>");
    }

    private function runScenario(CurrentWorkspace $current): void
    {
        $group = $this->workspace->owner;
        $this->title('2. Anggota kelompok dan perannya', $group->getAttribute('name'));

        foreach ($this->workspace->members() as $member) {
            $roles = collect($this->workspace->rolesFor($member))->map(fn (SimRole $role) => $role->label())->implode(', ');
            $this->ok("{$member->name}: ".($roles ?: '-'));
        }

        // Waktu disimulasikan mulai 3 hari lalu supaya ada hari rawat inap.
        $start = now()->subDays(3)->subHour();
        Date::setTestNow($start);

        $this->title('3. Pendaftaran di loket');

        $this->as($current, SimRole::FrontDesk, function () {
            $this->step('Mencoba mendaftarkan "Siti Rahmawati" (lahir 21 Apr 1988) sebagai pasien BARU...');
            $this->attempt(fn () => app(RegisterPatient::class)->handle(['name' => 'Siti Rahmawati', 'birth_date' => '1988-04-21', 'sex' => 'female']));

            $this->step('Mencoba memakai NIK yang tampak asli (3374...)...');
            $this->attempt(fn () => app(RegisterPatient::class)->handle(['name' => 'Pasien Uji', 'birth_date' => '2000-01-01', 'sex' => 'male', 'nik' => '3374010101000001']));
        });

        $patient = $this->as($current, SimRole::FrontDesk, fn () => SimPatient::query()->where('rm_number', 'SIM-000007')->firstOrFail());
        $this->ok("Memakai pasien lama: {$patient->name} · No. RM <options=bold>{$patient->rm_number}</> (tidak membuat No. RM baru)");

        $visit = $this->as($current, SimRole::FrontDesk, function () use ($patient) {
            $visit = app(RegisterVisit::class)->handle(
                $patient,
                SimServiceUnit::query()->where('code', 'IGD')->firstOrFail(),
                SimPayer::query()->where('code', 'UMUM')->firstOrFail(),
            );
            Date::setTestNow(now()->addMinutes(5));

            return app(StartService::class)->handle($visit);
        });
        $this->ok("Kunjungan baru ke IGD: <options=bold>{$visit->visit_number}</> · status: {$visit->status->label()}");

        $this->title('4. Pelayanan di IGD');
        Date::setTestNow(now()->addMinutes(15));
        $this->as($current, SimRole::CareProvider, function () use ($visit) {
            app(AddVisitService::class)->handle($visit, SimServiceType::query()->where('code', 'IGD-TRIASE')->firstOrFail());
            $this->ok('Layanan IGD dicatat; harganya dibekukan dari tarif hari itu.');
        });

        $this->as($current, SimRole::FrontDesk, function () {
            $this->step('Petugas loket mencoba membuka isi klinis rekam medis...');
            $this->attempt(fn () => app(SimGate::class)->authorize(SimAbility::ViewClinicalContent));
        });

        $this->title('5. Rawat inap');
        Date::setTestNow(now()->addMinutes(40));

        [$firstBed, $secondBed] = $this->as($current, SimRole::Admission, fn () => SimBed::query()
            ->where('bed_class', BedClass::Class3->value)
            ->where('status', BedStatus::Available->value)
            ->whereDoesntHave('activeOccupancy')
            ->orderBy('code')->limit(2)->get()->all());

        $admission = $this->as($current, SimRole::Admission, fn () => app(AdmitPatient::class)->fromVisit($visit, $firstBed));
        $this->ok("Admisi: pasien menempati tempat tidur <options=bold>{$firstBed->code}</> (Kelas 3), No. kunjungan tetap {$visit->visit_number}.");

        $this->as($current, SimRole::Admission, function () use ($firstBed) {
            $this->step("Mencoba memasukkan pasien lain (SIM-000001) ke {$firstBed->code}...");
            $this->attempt(fn () => app(AdmitPatient::class)->direct(
                SimPatient::query()->where('rm_number', 'SIM-000001')->firstOrFail(),
                SimPayer::query()->where('code', 'UMUM')->firstOrFail(),
                $firstBed->refresh(),
            ));
        });

        Date::setTestNow(now()->addDay());
        $this->as($current, SimRole::Admission, fn () => app(TransferBed::class)->handle($admission, $secondBed, 'Dekat ruang perawat (simulasi)'));
        $this->ok("Hari ke-2: pindah dari {$firstBed->code} ke <options=bold>{$secondBed->code}</> (alasan dicatat di jejak aktivitas).");

        Date::setTestNow($start->addDays(3));
        $this->as($current, SimRole::Admission, fn () => app(DischargePatient::class)->handle($admission, DischargeStatus::Recovered));
        $this->ok('Hari ke-4: pasien pulang (sembuh). Biaya kamar dihitung otomatis.');

        $this->title('6. Rincian layanan (bahan tagihan untuk kasir)', $visit->visit_number);
        $this->as($current, SimRole::Admission, function () use ($visit) {
            $services = SimVisitService::query()->where('sim_visit_id', $visit->id)->with('serviceType')->orderBy('id')->get();

            $rows = $services->map(fn (SimVisitService $s): array => [
                $s->serviceType->name, (string) (float) $s->qty, $this->rupiah((float) $s->unit_price), $this->rupiah((float) $s->amount),
            ])->all();
            $rows[] = ['<options=bold>Total</>', '', '', '<options=bold>'.$this->rupiah((float) $services->sum('amount')).'</>'];

            $this->table(['Layanan', 'Jumlah', 'Harga', 'Subtotal'], $rows);

            $this->line('  Kunci jawaban paket data: '.$this->rupiah(650000));
        });

        $this->title('7. Tempat tidur setelah pasien pulang');
        Date::setTestNow();
        $this->as($current, SimRole::Admission, function () use ($firstBed, $secondBed) {
            foreach ([$firstBed, $secondBed] as $bed) {
                $this->ok("{$bed->code}: {$bed->refresh()->status->label()} → ditandai siap: ".app(MarkBedReady::class)->handle($bed)->status->label());
            }
        });

        $visits = $this->as($current, SimRole::FrontDesk, fn () => SimVisit::query()->where('sim_patient_id', $patient->id)->count());
        $this->ok("Riwayat {$patient->rm_number}: {$visits} kunjungan, semuanya dengan No. RM yang sama.");
    }

    private function reset(User $lecturer): int
    {
        $this->title('Arsip lalu reset workspace', "workspace #{$this->workspace->id}");

        $archive = app(ArchiveAndResetWorkspace::class)->handle($this->workspace, $lecturer, 'Dicoba lewat perintah sim:walkthrough');
        $patients = SimPatient::query()->forWorkspace($this->workspace)->count();
        $visits = SimVisit::query()->forWorkspace($this->workspace)->count();

        $this->ok("Arsip disimpan: storage/app/private/{$archive->snapshot_path}");
        $this->ok("Data kembali ke awal: {$patients} pasien, {$visits} kunjungan. Reset ke-{$archive->reset_number}.");

        return self::SUCCESS;
    }

    /**
     * Jalankan langkah sebagai peran simulasi tertentu, atas nama anggota yang memegangnya.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function as(CurrentWorkspace $current, SimRole $role, Closure $callback): mixed
    {
        $assignment = $this->workspace->roleAssignments->firstWhere('sim_role', $role);
        $holder = $assignment !== null ? $assignment->user : $this->workspace->members()->first();

        Auth::setUser($holder);

        return $current->run($this->workspace, $callback, $role);
    }

    /**
     * Coba sebuah tindakan yang SEHARUSNYA ditolak, lalu tampilkan alasannya.
     */
    private function attempt(Closure $callback): void
    {
        try {
            $callback();
            $this->line('    <fg=red>✗ Tidak ditolak (seharusnya ditolak)</>');
        } catch (BusinessRuleException|AuthorizationException $e) {
            $this->line("    <fg=yellow>✓ Ditolak sistem:</> {$e->getMessage()}");
        } catch (ValidationException $e) {
            $this->line('    <fg=yellow>✓ Ditolak sistem:</> '.collect($e->errors())->flatten()->first());
        }
    }

    private function title(string $text, ?string $detail = null): void
    {
        $this->newLine();
        $this->line("  <fg=magenta;options=bold>{$text}</>".($detail ? " <fg=gray>· {$detail}</>" : ''));
    }

    private function step(string $text): void
    {
        $this->line("  ▸ {$text}");
    }

    private function ok(string $text): void
    {
        $this->line("    <fg=green>✓</> {$text}");
    }

    private function rupiah(float $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}

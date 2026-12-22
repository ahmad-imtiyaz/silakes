<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimRecordFile;
use App\Models\Simulation\SimRecordLoan;
use App\Models\Simulation\SimServiceUnit;
use App\Simulation\SimContext;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Peminjaman berkas fisik. Catatan peminjaman ini berfungsi sebagai TRACER: penanda di rak
 * yang menunjukkan berkas sedang dipinjam siapa, oleh unit mana, dan sampai kapan.
 */
class LendRecordFile
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimRecordFile $file, SimServiceUnit $unit, string $borrowerName, CarbonInterface|string $dueAt, ?string $purpose = null): SimRecordLoan
    {
        $this->sim->authorize(SimAbility::ManageRecordFiles);
        $this->sim->assertInWorkspace($file, $unit);

        $active = $file->activeLoan()->with('borrowerUnit')->first();
        if ($active !== null) {
            throw new BusinessRuleException("Berkas sedang dipinjam {$active->borrowerUnit->name} sejak {$active->out_at->translatedFormat('d M Y H:i')}. Catat pengembaliannya dulu.");
        }

        $borrowerName = trim($borrowerName);
        if ($borrowerName === '') {
            throw new BusinessRuleException('Nama peminjam wajib diisi.');
        }

        $due = Carbon::parse($dueAt)->startOfDay();
        if ($due->lt(today())) {
            throw new BusinessRuleException('Tanggal harus kembali tidak boleh sebelum hari ini.');
        }

        $loan = SimRecordLoan::query()->create([
            'sim_record_file_id' => $file->id,
            'sim_service_unit_id' => $unit->id,
            'borrower_name' => $borrowerName,
            'purpose' => filled($purpose) ? trim((string) $purpose) : null,
            'out_at' => now(),
            'due_at' => $due,
        ]);

        $file->update(['last_activity_at' => now()]);

        $this->sim->activity->log('record_file_lent', "Berkas {$file->patient->rm_number} dipinjam {$unit->name}", $file, [
            'borrower' => $borrowerName,
            'due_at' => $due->toDateString(),
        ]);

        return $loan;
    }
}

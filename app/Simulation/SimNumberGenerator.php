<?php

namespace App\Simulation;

use App\Models\SimWorkspace;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Pembuat nomor per workspace: No. RM, No. kunjungan, antrean, tagihan, kuitansi.
 *
 * Aman dari balapan: baris penghitung dikunci (SELECT ... FOR UPDATE) di dalam
 * transaksi, jadi dua petugas yang menekan "Simpan" bersamaan tetap mendapat nomor berbeda.
 * Nomor yang sudah terpakai tidak pernah dipakai ulang walau datanya dihapus.
 */
class SimNumberGenerator
{
    private const TABLE = 'sim_number_sequences';

    /**
     * No. RM: melekat pada pasien seumur hidup. Contoh: SIM-000021.
     */
    public function rmNumber(SimWorkspace $workspace): string
    {
        return 'SIM-'.$this->pad($this->next($workspace, 'rm'), 6);
    }

    /**
     * No. kunjungan: baru di setiap kunjungan, urut per hari. Contoh: KJ-20270215-0003.
     */
    public function visitNumber(SimWorkspace $workspace, CarbonInterface $at): string
    {
        $day = $at->format('Ymd');

        return "KJ-{$day}-".$this->pad($this->next($workspace, "visit:{$day}"), 4);
    }

    /**
     * Nomor antrean per unit layanan per hari, mulai dari 1.
     */
    public function queueNumber(SimWorkspace $workspace, string $serviceUnitCode, CarbonInterface $date): int
    {
        return $this->next($workspace, "queue:{$serviceUnitCode}:".$date->format('Ymd'));
    }

    /**
     * No. tagihan, urut per bulan. Contoh: TG-202702-0001.
     */
    public function billNumber(SimWorkspace $workspace, CarbonInterface $at): string
    {
        $month = $at->format('Ym');

        return "TG-{$month}-".$this->pad($this->next($workspace, "bill:{$month}"), 4);
    }

    /**
     * No. kuitansi, urut per bulan. Contoh: KW-202702-0001.
     */
    public function receiptNumber(SimWorkspace $workspace, CarbonInterface $at): string
    {
        $month = $at->format('Ym');

        return "KW-{$month}-".$this->pad($this->next($workspace, "receipt:{$month}"), 4);
    }

    /**
     * No. impor data U-03, urut per workspace. Contoh: IMP-0001.
     */
    public function importNumber(SimWorkspace $workspace): string
    {
        return 'IMP-'.$this->pad($this->next($workspace, 'import'), 4);
    }

    /**
     * Nomor dokumen logistik U-05C, urut per workspace per jenis.
     * Contoh: PO-0003 (pesanan), PNR-0001 (penerimaan), PMT-0001 (permintaan), PKI-0001 (pemakaian).
     */
    public function logisticsNumber(SimWorkspace $workspace, string $prefix): string
    {
        return $prefix.'-'.$this->pad($this->next($workspace, 'logistics:'.$prefix), 4);
    }

    /**
     * Nomor dokumen keuangan U-05B lanjutan, urut per workspace per jenis.
     * Contoh: ANG-0001 (usulan anggaran), TPM-0001 (register tagihan pemasok), BKK-0001 (bukti kas keluar).
     */
    public function financeNumber(SimWorkspace $workspace, string $prefix): string
    {
        return $prefix.'-'.$this->pad($this->next($workspace, 'finance:'.$prefix), 4);
    }

    /**
     * Nomor dokumen SDM U-05A per workspace, mis. UJ-0001 (uraian jabatan), ABK-0001 (beban kerja).
     */
    public function hrNumber(SimWorkspace $workspace, string $prefix): string
    {
        return $prefix.'-'.$this->pad($this->next($workspace, 'hr:'.$prefix), 4);
    }

    /**
     * Nomor dokumen Puskesmas U-06 per workspace, mis. SAS-0001 (pengenal sasaran), RUK-0001, RPK-0001,
     * KGT-0001 (kegiatan).
     */
    public function puskesmasNumber(SimWorkspace $workspace, string $prefix): string
    {
        return $prefix.'-'.$this->pad($this->next($workspace, 'pkm:'.$prefix), 4);
    }

    /**
     * Ambil nomor berikutnya untuk sebuah penghitung.
     */
    /**
     * Nomor dokumen Mutu U-04 per workspace: INS- (insiden), RCA-, AUD- (audit), TMU- (temuan audit),
     * RSK- (risiko), FMEA-, TLP- (tindak lanjut perbaikan).
     */
    public function qualityNumber(SimWorkspace $workspace, string $prefix): string
    {
        return $prefix.'-'.$this->pad($this->next($workspace, 'mutu:'.$prefix), 4);
    }

    public function next(SimWorkspace $workspace, string $key): int
    {
        return DB::transaction(function () use ($workspace, $key): int {
            $this->ensureRow($workspace, $key, 0);

            $row = DB::table(self::TABLE)
                ->where('sim_workspace_id', $workspace->id)
                ->where('key', $key)
                ->lockForUpdate()
                ->first(['id', 'last_value']);

            $next = (int) $row->last_value + 1;

            DB::table(self::TABLE)->where('id', $row->id)->update(['last_value' => $next, 'updated_at' => now()]);

            return $next;
        });
    }

    /**
     * Pastikan penghitung minimal bernilai $value (dipakai setelah paket data disalin,
     * mis. 20 pasien bawaan sehingga pasien baru mulai dari SIM-000021).
     */
    public function bumpTo(SimWorkspace $workspace, string $key, int $value): void
    {
        DB::transaction(function () use ($workspace, $key, $value): void {
            $this->ensureRow($workspace, $key, $value);

            DB::table(self::TABLE)
                ->where('sim_workspace_id', $workspace->id)
                ->where('key', $key)
                ->where('last_value', '<', $value)
                ->update(['last_value' => $value, 'updated_at' => now()]);
        });
    }

    public function current(SimWorkspace $workspace, string $key): int
    {
        return (int) DB::table(self::TABLE)
            ->where('sim_workspace_id', $workspace->id)
            ->where('key', $key)
            ->value('last_value');
    }

    private function ensureRow(SimWorkspace $workspace, string $key, int $initial): void
    {
        DB::table(self::TABLE)->insertOrIgnore([
            'sim_workspace_id' => $workspace->id,
            'key' => $key,
            'last_value' => $initial,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function pad(int $number, int $length): string
    {
        return str_pad((string) $number, $length, '0', STR_PAD_LEFT);
    }
}

<?php

namespace App\Actions\Lab;

use App\Enums\LoanStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\InventoryItem;
use App\Models\Loan;
use App\Models\User;
use App\Support\LoanAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Mengajukan peminjaman alat (mahasiswa/dosen), atau laboran mencatat peminjaman langsung di meja
 * (langsung berstatus dipinjam). Stok dicek terhadap peminjaman lain di rentang waktu yang sama.
 */
class RequestLoan
{
    public const MAX_DAYS = 14;

    public const MAX_DAYS_AHEAD = 60;

    /**
     * @param  array<string, mixed>  $input  quantity, purpose, startsAt (Y-m-d\TH:i, bukan untuk langsung), dueAt (Y-m-d\TH:i)
     */
    public function handle(InventoryItem $item, array $input, User $borrower, User $by, bool $direct = false): Loan
    {
        if ($direct) {
            Gate::forUser($by)->authorize('manage', Loan::class);
        } else {
            Gate::forUser($by)->authorize('request', Loan::class);
            abort_unless($borrower->is($by), 403);
        }

        /** @var array{quantity: int|string, purpose: string, startsAt?: string, dueAt: string} $data */
        $data = Validator::make($input, [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.max(1, $item->quantity)],
            'purpose' => ['required', 'string', 'min:5', 'max:255'],
            'startsAt' => [$direct ? 'nullable' : 'required', 'date_format:Y-m-d\TH:i'],
            'dueAt' => ['required', 'date_format:Y-m-d\TH:i'],
        ], [
            'quantity.max' => 'Jumlah alat ini hanya :max unit.',
            'purpose.min' => 'Tulis keperluannya (minimal 5 huruf), mis. "Praktik pengolahan data kelompok 2".',
        ], [
            'quantity' => 'jumlah',
            'purpose' => 'keperluan',
            'startsAt' => 'waktu ambil',
            'dueAt' => 'batas kembali',
        ])->validate();

        if (! $item->is_loanable) {
            throw new BusinessRuleException('Alat ini tidak untuk dipinjamkan. Tanyakan ke laboran bila memang diperlukan.');
        }
        if (! $item->canBeLent()) {
            throw new BusinessRuleException("Alat ini sedang {$item->condition->label()} sehingga belum bisa dipinjam.");
        }

        $now = CarbonImmutable::now();
        $startsAt = $direct ? $now : (CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['startsAt'] ?? '') ?: $now);
        $dueAt = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['dueAt']) ?: $now;

        if (! $direct && $startsAt->lt($now->subHour())) {
            throw new BusinessRuleException('Waktu ambil sudah lewat. Pilih waktu mulai sekarang atau nanti.');
        }
        if ($startsAt->gt($now->addDays(self::MAX_DAYS_AHEAD))) {
            throw new BusinessRuleException('Peminjaman paling cepat diajukan '.self::MAX_DAYS_AHEAD.' hari sebelumnya.');
        }
        if ($dueAt->lte($startsAt)) {
            throw new BusinessRuleException('Batas kembali harus setelah waktu ambil.');
        }
        if ($startsAt->diffInDays($dueAt) > self::MAX_DAYS) {
            throw new BusinessRuleException('Lama peminjaman paling lama '.self::MAX_DAYS.' hari.');
        }

        return DB::transaction(function () use ($item, $data, $borrower, $by, $direct, $startsAt, $dueAt, $now) {
            InventoryItem::query()->whereKey($item->id)->lockForUpdate()->first();

            $quantity = (int) $data['quantity'];
            $available = LoanAvailability::for($item, $startsAt, $dueAt);
            if ($quantity > $available) {
                throw new BusinessRuleException($available === 0
                    ? 'Alat ini sudah habis dipinjam pada waktu itu. Coba waktu lain.'
                    : "Hanya tersisa {$available} unit pada waktu itu.");
            }

            $loan = Loan::query()->create([
                'inventory_item_id' => $item->id,
                'borrower_id' => $borrower->id,
                'quantity' => $quantity,
                'purpose' => trim($data['purpose']),
                'starts_at' => $startsAt,
                'due_at' => $dueAt,
                'status' => $direct ? LoanStatus::Borrowed : LoanStatus::Requested,
                'decided_by' => $direct ? $by->id : null,
                'decided_at' => $direct ? $now : null,
                'handed_over_by' => $direct ? $by->id : null,
                'handed_over_at' => $direct ? $now : null,
            ]);

            activity('app')->event($direct ? 'loan_handed_over' : 'loan_requested')->causedBy($by)->performedOn($item)
                ->withProperties(['loan_id' => $loan->id, 'borrower_id' => $borrower->id, 'quantity' => $quantity])
                ->log($direct
                    ? "Alat dipinjamkan langsung ke {$borrower->name}: {$item->code} {$item->name} ({$quantity} unit)"
                    : "Peminjaman diajukan {$borrower->name}: {$item->code} {$item->name} ({$quantity} unit)");

            return $loan;
        });
    }
}

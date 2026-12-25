<?php

namespace App\Actions\Lab;

use App\Enums\DamageSeverity;
use App\Enums\DamageStatus;
use App\Enums\ItemCondition;
use App\Enums\LoanStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use App\Models\Loan;
use App\Models\User;
use App\Support\LoanAvailability;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Laboran melayani peminjaman: setujui, tolak, serahkan alat, terima kembali. Peminjam boleh membatalkan
 * sebelum alat diambil. Alat yang kembali dalam keadaan rusak otomatis menjadi laporan kerusakan.
 */
class ProcessLoan
{
    public function approve(Loan $loan, User $by): Loan
    {
        Gate::forUser($by)->authorize('manage', Loan::class);
        $this->ensureStatus($loan, [LoanStatus::Requested]);
        $this->ensureNotExpired($loan);

        DB::transaction(function () use ($loan, $by) {
            $this->ensureStock($loan);
            $loan->update(['status' => LoanStatus::Approved, 'decided_by' => $by->id, 'decided_at' => now()]);
        });

        $this->log($loan, $by, 'loan_approved', 'Peminjaman disetujui');

        return $loan;
    }

    public function reject(Loan $loan, string $reason, User $by): Loan
    {
        Gate::forUser($by)->authorize('manage', Loan::class);
        $this->ensureStatus($loan, [LoanStatus::Requested, LoanStatus::Approved]);

        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['reason' => 'Tulis alasan penolakan (minimal 5 huruf) agar peminjam tahu harus bagaimana.']);
        }

        $loan->update(['status' => LoanStatus::Rejected, 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $reason]);
        $this->log($loan, $by, 'loan_rejected', 'Peminjaman ditolak');

        return $loan;
    }

    /**
     * Alat diserahkan ke peminjam. Permintaan yang belum disetujui sekaligus disetujui.
     */
    public function handOver(Loan $loan, User $by): Loan
    {
        Gate::forUser($by)->authorize('manage', Loan::class);
        $this->ensureStatus($loan, [LoanStatus::Requested, LoanStatus::Approved]);
        $this->ensureNotExpired($loan);

        DB::transaction(function () use ($loan, $by) {
            $this->ensureStock($loan);
            $now = now();
            $loan->update([
                'status' => LoanStatus::Borrowed,
                'decided_by' => $loan->decided_by ?? $by->id,
                'decided_at' => $loan->decided_at ?? $now,
                'handed_over_by' => $by->id,
                'handed_over_at' => $now,
                'starts_at' => $loan->starts_at->gt($now) ? $now : $loan->starts_at,
            ]);
        });

        $this->log($loan, $by, 'loan_handed_over', "Alat diserahkan ke {$loan->borrower->name}");

        return $loan;
    }

    /**
     * @param  array<string, mixed>  $input  condition (good|minor_damage|major_damage), note?
     */
    public function receive(Loan $loan, array $input, User $by): Loan
    {
        Gate::forUser($by)->authorize('manage', Loan::class);
        $this->ensureStatus($loan, [LoanStatus::Borrowed]);

        $damaged = in_array($input['condition'] ?? null, [ItemCondition::MinorDamage->value, ItemCondition::MajorDamage->value], true);

        /** @var array{condition: string, note?: string|null} $data */
        $data = Validator::make($input, [
            'condition' => ['required', Rule::in([ItemCondition::Good->value, ItemCondition::MinorDamage->value, ItemCondition::MajorDamage->value])],
            'note' => [$damaged ? 'required' : 'nullable', 'string', $damaged ? 'min:10' : 'min:0', 'max:1000'],
        ], [
            'note.required' => 'Jelaskan kerusakannya (minimal 10 huruf). Catatan ini otomatis menjadi laporan kerusakan.',
            'note.min' => 'Jelaskan kerusakannya (minimal 10 huruf). Catatan ini otomatis menjadi laporan kerusakan.',
        ], [
            'condition' => 'kondisi saat kembali',
            'note' => 'catatan',
        ])->validate();

        $condition = ItemCondition::from($data['condition']);
        $note = filled($data['note'] ?? null) ? trim((string) $data['note']) : null;

        DB::transaction(function () use ($loan, $by, $condition, $note) {
            $report = null;
            if ($condition !== ItemCondition::Good) {
                $report = DamageReport::query()->create([
                    'inventory_item_id' => $loan->inventory_item_id,
                    'reporter_id' => $by->id,
                    'quantity' => $loan->quantity,
                    'severity' => $condition === ItemCondition::MajorDamage ? DamageSeverity::Major : DamageSeverity::Minor,
                    'description' => "Dikembalikan rusak oleh {$loan->borrower->name} (peminjaman #{$loan->id}): {$note}",
                    'status' => DamageStatus::Reported,
                ]);
            }

            $loan->update([
                'status' => LoanStatus::Returned,
                'received_by' => $by->id,
                'returned_at' => now(),
                'return_condition' => $condition,
                'return_note' => $note,
                'damage_report_id' => $report?->id,
            ]);
        });

        $late = $loan->returned_at !== null && $loan->returned_at->gt($loan->due_at) ? ' (terlambat)' : '';
        $this->log($loan, $by, 'loan_returned', "Alat dikembalikan {$loan->borrower->name}{$late}, kondisi {$condition->label()}");

        return $loan;
    }

    public function cancel(Loan $loan, User $by): Loan
    {
        Gate::forUser($by)->authorize('cancel', $loan);

        $loan->update(['status' => LoanStatus::Cancelled]);
        $this->log($loan, $by, 'loan_cancelled', 'Peminjaman dibatalkan');

        return $loan;
    }

    /**
     * @param  list<LoanStatus>  $allowed
     */
    private function ensureStatus(Loan $loan, array $allowed): void
    {
        if (! in_array($loan->status, $allowed, true)) {
            throw new BusinessRuleException("Peminjaman ini sudah berstatus {$loan->status->label()}.");
        }
    }

    private function ensureNotExpired(Loan $loan): void
    {
        if ($loan->due_at->isPast()) {
            throw new BusinessRuleException('Batas kembali peminjaman ini sudah lewat. Tolak, lalu minta peminjam mengajukan ulang.');
        }
    }

    private function ensureStock(Loan $loan): void
    {
        $item = InventoryItem::query()->whereKey($loan->inventory_item_id)->lockForUpdate()->firstOrFail();
        $available = LoanAvailability::for($item, $loan->starts_at->gt(now()) ? $loan->starts_at : now(), $loan->due_at, $loan->id);

        if ($loan->quantity > $available) {
            throw new BusinessRuleException($available === 0
                ? 'Stok alat untuk waktu itu sudah habis (dipinjam, rusak berat, atau sedang diperbaiki).'
                : "Hanya tersisa {$available} unit untuk waktu itu, sedangkan permintaan {$loan->quantity} unit.");
        }
    }

    private function log(Loan $loan, User $by, string $event, string $message): void
    {
        $item = $loan->item;
        activity('app')->event($event)->causedBy($by)->performedOn($item)
            ->withProperties(['loan_id' => $loan->id, 'borrower_id' => $loan->borrower_id, 'quantity' => $loan->quantity])
            ->log("{$message}: {$item->code} {$item->name} ({$loan->quantity} unit)");
    }
}

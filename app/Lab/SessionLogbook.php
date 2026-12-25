<?php

namespace App\Lab;

use App\Enums\ChecklistType;
use App\Models\ChecklistRun;
use App\Models\LogbookEntry;
use App\Models\PracticumSession;
use Illuminate\Support\Facades\DB;

/**
 * Logbook otomatis untuk sesi praktikum (Lampiran 3): tanggal/jam, mata kuliah, dosen/PIC, jumlah mahasiswa,
 * ruang, alat, kondisi awal (dari checklist kesiapan) dan akhir (dari checklist penutupan).
 * Isian yang sudah diparaf tidak diubah lagi.
 */
final class SessionLogbook
{
    public static function write(PracticumSession $session): LogbookEntry
    {
        $session->loadMissing(['practicumClass.course', 'scenario', 'room']);

        $entry = LogbookEntry::query()->firstOrNew(['practicum_session_id' => $session->id]);
        if ($entry->exists && $entry->isSigned()) {
            return $entry;
        }

        $class = $session->practicumClass;
        $entry->fill([
            'room_id' => $session->room_id ?? $entry->room_id,
            'pic_id' => $class->lecturer_id,
            'started_at' => $session->starts_at,
            'ended_at' => $session->ends_at,
            'activity' => "Praktikum {$class->course->name}: {$session->scenario->title} (Kelas {$class->name})",
            'student_count' => $session->attendances()->count(),
            'equipment_used' => $entry->equipment_used ?? self::equipment($session),
        ]);
        self::fillConditions($entry, $session);
        $entry->save();

        return $entry;
    }

    /**
     * Memperbarui kondisi awal/akhir dari checklist terbaru bila logbook sesi sudah ada dan belum diparaf.
     */
    public static function syncConditions(PracticumSession $session): void
    {
        $entry = LogbookEntry::query()->where('practicum_session_id', $session->id)->first();
        if ($entry === null || $entry->isSigned()) {
            return;
        }

        self::fillConditions($entry, $session);
        $entry->save();
    }

    public static function summarize(?ChecklistRun $run): ?string
    {
        if ($run === null) {
            return null;
        }

        /** @var list<array{item: string, ok: bool, note?: string|null}> $results */
        $results = $run->results;
        $issues = collect($results)->reject(fn (array $row) => $row['ok'])
            ->map(fn (array $row) => $row['item'].(filled($row['note'] ?? null) ? ': '.$row['note'] : ''));

        return $issues->isEmpty()
            ? 'Baik (semua butir checklist terpenuhi)'
            : 'Ada catatan: '.$issues->implode('; ');
    }

    private static function fillConditions(LogbookEntry $entry, PracticumSession $session): void
    {
        $latest = fn (ChecklistType $type) => $session->checklistRuns()
            ->whereHas('template', fn ($q) => $q->where('type', $type))
            ->latest('run_at')->latest('id')->first();

        $entry->condition_start = self::summarize($latest(ChecklistType::Readiness)) ?? $entry->condition_start;
        $entry->condition_end = self::summarize($latest(ChecklistType::Closing)) ?? $entry->condition_end;
    }

    private static function equipment(PracticumSession $session): ?string
    {
        $items = DB::table('inventory_item_scenario')
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_item_scenario.inventory_item_id')
            ->where('inventory_item_scenario.scenario_id', $session->scenario_id)
            ->orderBy('inventory_items.code')
            ->get(['inventory_items.name', 'inventory_item_scenario.quantity_needed']);

        return $items->isEmpty() ? null : $items->map(fn (object $row) => $row->name.' ×'.$row->quantity_needed)->implode(', ');
    }
}

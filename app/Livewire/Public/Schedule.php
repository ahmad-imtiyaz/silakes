<?php

namespace App\Livewire\Public;

use App\Lab\PublicSchedule;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Jadwal pemakaian lab untuk umum (deck hal. 7): sesi praktikum dan pemesanan ruang yang disetujui, per minggu.
 */
#[Layout('layouts::public')]
#[Title('Jadwal Lab')]
class Schedule extends Component
{
    #[Url(as: 'minggu')]
    public string $week = '';

    public function shiftWeek(int $weeks): void
    {
        $this->week = $this->weekStart()->addWeeks($weeks)->toDateString();
    }

    public function thisWeek(): void
    {
        $this->week = '';
    }

    public function render(): View
    {
        $start = $this->weekStart();
        $end = $start->addDays(6)->endOfDay();
        $events = PublicSchedule::between($start, $end);

        return view('livewire.public.schedule', [
            'days' => collect(range(0, 6))->map(fn (int $i) => $start->addDays($i)),
            'rooms' => Room::query()->orderBy('name')->get(['id', 'name', 'capacity']),
            'cells' => $events->groupBy(fn (array $e) => $e['room_id'].'|'.$e['starts_at']->toDateString()),
            'total' => $events->count(),
            'weekLabel' => $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y'),
            'isThisWeek' => $start->isSameDay(CarbonImmutable::now()->startOfWeek()),
        ]);
    }

    private function weekStart(): CarbonImmutable
    {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->week) === 1
            ? (CarbonImmutable::createFromFormat('Y-m-d', $this->week) ?: CarbonImmutable::now())
            : CarbonImmutable::now();

        return $date->startOfWeek();
    }
}

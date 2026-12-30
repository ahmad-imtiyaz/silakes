<?php

namespace App\Actions\Simulation\Quality;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\SimAbility;
use App\Models\Simulation\SimQualityIndicator;
use App\Models\Simulation\SimQualityTrendNote;
use App\Simulation\Quality\QualityPeriod;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Tim Mutu menulis catatan analisis tren / evaluasi satu indikator untuk satu periode ("catat analisis
 * tren", keluaran "grafik capaian dan catatan evaluasi"). Catatan kosong menghapus catatan periode itu.
 */
class SaveQualityTrendNote
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimQualityIndicator $indicator, mixed $periodStart, mixed $note): ?SimQualityTrendNote
    {
        $this->sim->authorize(SimAbility::ManageQualityIndicators);
        QualityRules::facility();
        $this->sim->assertInWorkspace($indicator);

        $period = QualityPeriod::fromStart($indicator->period_type, HrRules::date($periodStart, 'Periode'));
        $text = HrRules::text($note, 3000);

        return DB::transaction(function () use ($indicator, $period, $text): ?SimQualityTrendNote {
            $existing = SimQualityTrendNote::query()
                ->where('sim_quality_indicator_id', $indicator->id)
                ->whereDate('period_start', $period->start->toDateString())
                ->first();

            if ($text === null) {
                if ($existing !== null) {
                    $this->sim->activity->log('quality_trend_note_deleted', "Menghapus catatan analisis tren {$indicator->code} {$period->label()}", $indicator);
                    $existing->delete();
                }

                return null;
            }

            $existing ??= new SimQualityTrendNote(['sim_quality_indicator_id' => $indicator->id, 'period_start' => $period->start->toDateString()]);
            $existing->fill([
                'note' => $text,
                'author_id' => auth()->id(),
                'author_sim_role' => $this->sim->current->role()?->value,
            ])->save();

            $this->sim->activity->log('quality_trend_note_saved', "Menulis catatan analisis tren {$indicator->code} {$period->label()}", $existing);

            return $existing;
        });
    }
}

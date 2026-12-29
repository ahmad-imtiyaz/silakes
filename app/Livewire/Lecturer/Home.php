<?php

namespace App\Livewire\Lecturer;

use App\Enums\ScenarioStatus;
use App\Enums\SessionStatus;
use App\Grading\CpmkAnalytics;
use App\Models\AcademicTerm;
use App\Models\PracticumClass;
use App\Models\Scenario;
use App\Support\PracticumSessions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Beranda Dosen')]
class Home extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        $classIds = PracticumClass::query()->where('lecturer_id', $user->id)->pluck('id');
        $term = AcademicTerm::query()->active()->first();

        return view('livewire.lecturer.home', [
            'upcoming' => PracticumSessions::forLecturer($user)
                ->whereIn('status', [SessionStatus::Planned->value, SessionStatus::Ready->value, SessionStatus::Running->value])
                ->orderBy('starts_at')->limit(6)->get(),
            'stats' => [
                'classes' => $classIds->count(),
                'students' => DB::table('practicum_class_student')->whereIn('practicum_class_id', $classIds)->distinct()->count('user_id'),
                'scenarios' => Scenario::query()->where('owner_id', $user->id)->where('status', ScenarioStatus::Published->value)->count(),
                'running' => PracticumSessions::forLecturer($user)->where('status', SessionStatus::Running->value)->count(),
            ],
            // Rata-rata nilai per CPMK (deck hal. 7, rancangan 17 bagian C): kelas milik dosen di semester aktif.
            'cpmk' => CpmkAnalytics::forLecturer($user, $term),
            'term' => $term,
        ]);
    }
}

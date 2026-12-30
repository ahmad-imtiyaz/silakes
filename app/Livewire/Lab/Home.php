<?php

namespace App\Livewire\Lab;

use App\Enums\BookingStatus;
use App\Enums\ChecklistType;
use App\Enums\ItemCondition;
use App\Enums\LabActionStatus;
use App\Enums\LoanStatus;
use App\Enums\SessionStatus;
use App\Models\Booking;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use App\Models\LabActionPlan;
use App\Models\Loan;
use App\Models\LogbookEntry;
use App\Models\MaintenancePlan;
use App\Models\PracticumSession;
use App\Models\Room;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Beranda Laboran')]
class Home extends Component
{
    public function render(): View
    {
        return view('livewire.lab.home', [
            'stats' => [
                'rooms' => Room::query()->count(),
                'items' => InventoryItem::query()->count(),
                'attention' => InventoryItem::query()->where('condition', '!=', ItemCondition::Good->value)->count(),
                'week' => PracticumSession::query()->whereBetween('starts_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            ],
            'pendingBookings' => Booking::query()->where('status', BookingStatus::Pending->value)->where('starts_at', '>', now())->count(),
            'uncheckedToday' => PracticumSession::query()->whereDate('starts_at', today())
                ->whereDoesntHave('checklistRuns', fn ($q) => $q->whereHas('template', fn ($t) => $t->where('type', ChecklistType::Readiness)))->count(),
            'unsignedLogbook' => LogbookEntry::query()->whereNull('signed_by')->where('started_at', '<', now())->count(),
            'pendingLoans' => Loan::query()->where('status', LoanStatus::Requested)->count(),
            'overdueLoans' => Loan::query()->where('status', LoanStatus::Borrowed)->where('due_at', '<', now())->count(),
            'openDamages' => DamageReport::query()->open()->count(),
            'myActions' => LabActionPlan::query()->where('pic_id', auth()->id())->where('status', LabActionStatus::Open->value)->count(),
            'dueMaintenance' => MaintenancePlan::query()->where('is_active', true)->where('next_due_on', '<=', today()->addDays(MaintenancePlan::DUE_SOON_DAYS))->count(),
            'upcoming' => PracticumSession::query()
                ->with(['scenario', 'practicumClass.course', 'room'])
                ->whereIn('status', [SessionStatus::Planned->value, SessionStatus::Ready->value, SessionStatus::Running->value])
                ->orderBy('starts_at')->limit(6)->get(),
        ]);
    }
}

<?php

namespace App\Livewire\Admin;

use App\Enums\AppRole;
use App\Enums\ItemCondition;
use App\Enums\ScenarioStatus;
use App\Lab\Quality\LabQualitySummary;
use App\Models\Course;
use App\Models\InventoryItem;
use App\Models\PracticumSession;
use App\Models\Scenario;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Beranda Kepala Lab')]
class Home extends Component
{
    public function render(): View
    {
        return view('livewire.admin.home', [
            'quality' => LabQualitySummary::get(),
            'roles' => collect(AppRole::cases())->mapWithKeys(fn (AppRole $role) => [$role->label() => User::query()->whereHas('roles', fn ($q) => $q->where('name', $role->value))->where('is_active', true)->count()]),
            'stats' => [
                'courses' => Course::query()->count(),
                'scenarios' => Scenario::query()->where('status', ScenarioStatus::Published->value)->count(),
                'sessions' => PracticumSession::query()->count(),
                'items' => InventoryItem::query()->count(),
            ],
            'conditions' => collect(ItemCondition::cases())->map(fn (ItemCondition $condition) => [
                'condition' => $condition,
                'count' => InventoryItem::query()->where('condition', $condition->value)->count(),
            ]),
        ]);
    }
}

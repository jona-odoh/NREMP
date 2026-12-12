<?php

namespace App\Livewire\SuperAdmin;

use App\Services\SuperAdminService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class SuperAdminDashboard extends Component
{
    public function render(SuperAdminService $superAdminService): View
    {
        return view('livewire.super-admin.super-admin-dashboard', [
            'stats' => $superAdminService->getDashboardStats(),
        ]);
    }
}

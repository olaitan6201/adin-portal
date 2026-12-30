<?php

namespace App\Livewire\Admin;

use App\Services\Admin\AdminManagementService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Admin Command Dashboard')]
class Dashboard extends Component
{
    public function render(AdminManagementService $service)
    {
        return view(
            'livewire.admin.dashboard',
            $service->getCommandDashboardData()
        );
    }
}

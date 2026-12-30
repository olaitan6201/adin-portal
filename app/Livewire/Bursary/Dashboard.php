<?php

namespace App\Livewire\Bursary;

use App\Services\Bursary\BursaryReportService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.bursary')]
#[Title('Bursary & Finance Dashboard')]
class Dashboard extends Component
{
    public ?int $sessionId = null;

    public function render(BursaryReportService $bursaryService)
    {
        return view('livewire.bursary.dashboard', $bursaryService->getDashboardMetrics($this->sessionId));
    }
}

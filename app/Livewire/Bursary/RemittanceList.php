<?php

namespace App\Livewire\Bursary;

use App\Enums\PaymentType;
use App\Models\AcademicSession;
use App\Services\Bursary\BursaryReportService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.bursary')]
#[Title('Real-Time Remittances')]
class RemittanceList extends Component
{
    use WithPagination;

    public bool $showSearchModal = false;

    public string $date_from = '';
    public string $date_to = '';
    public string $application_no = '';
    public string $matric_no = '';
    public string $surname = '';
    public string $rrr = '';
    public string $session_id = '';
    public string $payment_type = '';

    public function mount(): void
    {
        $this->date_from = now()->toDateString();
        $this->date_to = now()->toDateString();
    }

    public function applySearch(): void
    {
        $this->resetPage();
        $this->showSearchModal = false;
    }

    public function resetFilters(): void
    {
        $this->reset(['application_no', 'matric_no', 'surname', 'rrr', 'session_id', 'payment_type']);
        $this->date_from = now()->toDateString();
        $this->date_to = now()->toDateString();
        $this->resetPage();
        $this->showSearchModal = false;
    }

    public function getActiveFiltersProperty(): array
    {
        return [
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'application_no' => $this->application_no,
            'matric_no' => $this->matric_no,
            'surname' => $this->surname,
            'rrr' => $this->rrr,
            'session_id' => $this->session_id,
            'payment_type' => $this->payment_type,
        ];
    }

    public function getRangeHeadingProperty(): string
    {
        $from = $this->date_from ? Carbon::parse($this->date_from)->format('jS F, Y') : 'Beginning';
        $to = $this->date_to ? Carbon::parse($this->date_to)->format('jS F, Y') : 'Today';

        return "Showing Payment from {$from} to {$to}";
    }

    public function render(BursaryReportService $bursaryService)
    {
        return view('livewire.bursary.remittance-list', [
            'payments' => $bursaryService->queryPayments($this->activeFilters)->paginate(20),
            'sessions' => AcademicSession::orderByDesc('id')->get(),
            'feeTypes' => PaymentType::cases(),
        ]);
    }
}

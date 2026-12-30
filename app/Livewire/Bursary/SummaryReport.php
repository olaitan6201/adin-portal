<?php

namespace App\Livewire\Bursary;

use App\Enums\PaymentType;
use App\Models\AcademicSession;
use App\Models\Programme;
use App\Services\Bursary\BursaryReportService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.bursary')]
#[Title('Fee Summary & Drilldown Reports')]
class SummaryReport extends Component
{
    public bool $showSearchModal = false;

    #[Url]
    public ?string $drilldown = null;

    public string $date_from = '';
    public string $date_to = '';
    public string $session_id = '';
    public string $programme_id = '';
    public string $application_no = '';
    public string $surname = '';
    public string $rrr = '';

    public function applySearch(): void
    {
        $this->showSearchModal = false;
    }

    public function selectFeeType(string $feeType): void
    {
        $this->drilldown = $feeType;
    }

    public function backToSummary(): void
    {
        $this->drilldown = null;
    }

    public function getFiltersProperty(): array
    {
        return [
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'session_id' => $this->session_id,
            'programme_id' => $this->programme_id,
            'application_no' => $this->application_no,
            'surname' => $this->surname,
            'rrr' => $this->rrr,
            'payment_type' => $this->drilldown,
        ];
    }

    public function render(BursaryReportService $bursaryService)
    {
        $drilldownEnum = $this->drilldown ? PaymentType::tryFrom($this->drilldown) : null;
        $drilldownRows = $drilldownEnum
            ? $bursaryService->queryPayments($this->filters)->get()
            : collect();

        $summaryRows = !$drilldownEnum
            ? $bursaryService->getSummaryByFeeType($this->filters)
            : collect();

        $rangeText = ($this->date_from && $this->date_to)
            ? 'Showing Payment from ' . Carbon::parse($this->date_from)->format('M, Y') . ' to ' . Carbon::parse($this->date_to)->format('M, Y')
            : 'Showing All Recorded Payments';

        return view('livewire.bursary.summary-report', [
            'drilldownEnum' => $drilldownEnum,
            'drilldownRows' => $drilldownRows,
            'summaryRows' => $summaryRows,
            'rangeText' => $rangeText,
            'sessions' => AcademicSession::orderByDesc('id')->get(),
            'programmes' => Programme::orderBy('name')->get(),
        ]);
    }
}

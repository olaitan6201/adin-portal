<?php

namespace App\Http\Controllers;

use App\Enums\PaymentType;
use App\Models\AcademicSession;
use App\Services\Bursary\BursaryReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BursaryExportController extends Controller
{
    public function __construct(
        protected BursaryReportService $reports
    )
    {
    }

    public function exportExcel(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'application_no', 'matric_no', 'surname', 'rrr', 'session_id', 'payment_type', 'programme_id']);
        $payments = $this->reports->queryPayments($filters)->get();
        $heading = $this->buildReportHeading($filters);
        $filename = 'ADIN_Bursary_Report_' . now()->format('Ymd_His') . '.xls';

        $html = view('bursary.exports.report-table', [
            'payments' => $payments,
            'heading' => $heading,
            'isExcel' => true,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportPdf(Request $request): View
    {
        $filters = $request->only(['date_from', 'date_to', 'application_no', 'matric_no', 'surname', 'rrr', 'session_id', 'payment_type', 'programme_id']);
        $payments = $this->reports->queryPayments($filters)->get();
        $heading = $this->buildReportHeading($filters);

        return view('bursary.exports.report-table', [
            'payments' => $payments,
            'heading' => $heading,
            'isExcel' => false,
        ]);
    }

    protected function buildReportHeading(array $filters): string
    {
        $feeLabel = !empty($filters['payment_type'])
            ? PaymentType::tryFrom($filters['payment_type'])?->label()
            : 'All Fee Types';

        $sessionName = !empty($filters['session_id'])
            ? AcademicSession::find($filters['session_id'])?->name . ' Session'
            : 'All Sessions';

        $range = (!empty($filters['date_from']) && !empty($filters['date_to']))
            ? "From {$filters['date_from']} to {$filters['date_to']}"
            : (!empty($filters['date_from']) ? "From {$filters['date_from']}" : 'All Dates');

        return "Remittance Report — {$feeLabel} ({$sessionName} | {$range})";
    }
}

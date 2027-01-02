<?php

use App\Enums\UserRole;
use App\Http\Controllers\BursaryExportController;
use App\Http\Controllers\DocumentPreviewController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Middleware\RedirectAuthenticatedUnlessOidc;
use App\Livewire\Admin\AuditLogViewer;
use App\Livewire\Admin\CourseAdviserManager;
use App\Livewire\Admin\CourseManager;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\FeeScheduleManager;
use App\Livewire\Admin\ProgrammeManager;
use App\Livewire\Admin\RolePermissionManager;
use App\Livewire\Admin\SessionManager;
use App\Livewire\Admin\SubjectManager;
use App\Livewire\Admin\UserDirectory;
use App\Livewire\Applicant\AdmissionOffer;
use App\Livewire\Applicant\ApplicationWizard;
use App\Livewire\Applicant\ClearanceChecklist;
use App\Livewire\Applicant\Dashboard as ApplicantDashboard;
use App\Livewire\Applicant\PaymentCheckout;
use App\Livewire\Auth\ApplicantRegister;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\StaffLogin;
use App\Livewire\Bursary\Dashboard;
use App\Livewire\Bursary\RemittanceList;
use App\Livewire\Bursary\SummaryReport;
use App\Livewire\Staff\ApplicationShow;
use App\Livewire\Staff\ApplicationsIndex;
use App\Livewire\Student\PayBalance;
use App\Livewire\Student\StudentDashboard;
use App\Models\AcademicSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $currentSessionName = AcademicSession::where('is_current', true)->value('name') ?? '2026/2027';

    return view('welcome', [
        'currentSessionName' => $currentSessionName,
    ]);
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', ApplicantRegister::class)->name('register');
});

Route::get('/login', Login::class)
    ->middleware(RedirectAuthenticatedUnlessOidc::class)
    ->name('login');

Route::middleware(['auth', UserRole::middleware(UserRole::APPLICANT, UserRole::STUDENT)])->prefix('applicant')->name('applicant.')->group(function () {
    Route::get('/dashboard', ApplicantDashboard::class)->name('dashboard');
    Route::get('/apply', ApplicationWizard::class)->name('wizard');
    Route::get('/pay/{type}', PaymentCheckout::class)->name('payment');
    Route::get('/payments/remita/redirect/{rrr}', function (string $rrr) {
        return view('payments.remita-redirect', ['rrr' => $rrr]);
    })->name('payments.remita.redirect');
    Route::get('/offer', AdmissionOffer::class)->name('offer');
    Route::get('/clearance', ClearanceChecklist::class)->name('clearance');
});

Route::middleware('auth')->group(function () {
    Route::get('/documents/{document}/preview', [DocumentPreviewController::class, 'show'])
        ->name('documents.preview');
});

Route::get('/payments/callback/{gateway}', [PaymentController::class, 'callback'])->name('payments.callback');
Route::middleware('auth')->get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');

Route::post('/webhooks/paystack', [PaymentController::class, 'paystackWebhook'])->name('webhooks.paystack');
Route::post('/webhooks/remita', [PaymentController::class, 'remitaWebhook'])->name('webhooks.remita');

Route::middleware(['auth', UserRole::middleware(UserRole::SUPER_ADMIN, UserRole::ADMISSION_SUPPORT, UserRole::REGISTRY)])
    ->group(function () {
        Route::get('/admin/dashboard', fn () => redirect()->route('staff.applications.index'))
            ->name('admin.dashboard');

        Route::prefix('staff')->name('staff.')->group(function () {
            Route::get('/applications', ApplicationsIndex::class)->name('applications.index');
            Route::get('/applications/{application}', ApplicationShow::class)->name('applications.show');
        });
    });

Route::middleware(['auth', UserRole::middleware(UserRole::APPLICANT, UserRole::STUDENT)])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/print/admission-letter', [StudentDocumentController::class, 'admissionLetter'])
            ->name('print.admission-letter');
        Route::get('/print/biodata', [StudentDocumentController::class, 'biodata'])
            ->name('print.biodata');
    });

Route::middleware(['auth', UserRole::middleware(UserRole::STUDENT)])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/dashboard', StudentDashboard::class)->name('dashboard');
        Route::get('/print/course-form', [StudentDocumentController::class, 'courseForm'])->name('print.course-form');
        Route::get('/pay-balance', PayBalance::class)->name('pay-balance');
    });

Route::middleware('guest')->get('/staff/login', StaffLogin::class)->name('staff.login');

Route::middleware(['auth', UserRole::middleware(UserRole::BURSARY, UserRole::ADMIN, UserRole::SUPER_ADMIN)])
    ->prefix('bursary')
    ->name('bursary.')
    ->group(function () {
        Route::get('/dashboard', Dashboard::class)
            ->middleware('permission:bursary.view_dashboard')
            ->name('dashboard');

        Route::get('/remittances', RemittanceList::class)
            ->middleware('permission:bursary.search_remittance')
            ->name('remittances');

        Route::get('/reports', SummaryReport::class)
            ->middleware('permission:bursary.view_reports')
            ->name('reports');

        Route::get('/export/excel', [BursaryExportController::class, 'exportExcel'])
            ->middleware('permission:bursary.export_reports')
            ->name('export.excel');

        Route::get('/export/pdf', [BursaryExportController::class, 'exportPdf'])
            ->middleware('permission:bursary.export_reports')
            ->name('export.pdf');
    });

Route::middleware(['auth', UserRole::middleware(UserRole::SUPER_ADMIN, UserRole::ADMIN)])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
        Route::get('/sessions', SessionManager::class)
            ->middleware('permission:admin.manage_sessions')->name('sessions');
        Route::get('/programmes', ProgrammeManager::class)
            ->middleware('permission:admin.manage_programmes')->name('programmes');
        Route::get('/courses', CourseManager::class)
            ->middleware('permission:admin.manage_courses')->name('courses');
        Route::get('/fees', FeeScheduleManager::class)
            ->middleware('permission:admin.manage_fees')->name('fees');
        Route::get('/advisers', CourseAdviserManager::class)
            ->middleware('permission:admin.assign_advisers')->name('advisers');
        Route::get('/directory', UserDirectory::class)
            ->middleware('permission:admin.manage_users')->name('directory');
        Route::get('/permissions', RolePermissionManager::class)
            ->middleware('permission:admin.manage_permissions')->name('permissions');
        Route::get('/subjects', SubjectManager::class)
            ->middleware('permission:admin.manage_programmes')->name('subjects');
        Route::get('/audit-logs', AuditLogViewer::class)->middleware('permission:admin.manage_permissions')->name('audit-logs');
    });

Route::post('/logout', function () {
    $wasStaff = auth()->user()?->role?->isStaff();
    Auth::logout();
    session()->invalidate();
    session()->regenerateToken();

    return redirect()->route($wasStaff ? 'staff.login' : 'login');
})->middleware('auth')->name('logout');

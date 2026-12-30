<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\UserRole;
use App\Models\PaymentTransaction as Payment;
use App\Models\StudentRecord;
use App\Services\Payments\PaymentEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentController extends Controller
{
    public function callback(Request $request, string $gateway, PaymentEngineService $engine): RedirectResponse
    {
        $reference = $request->query('reference')
            ?? $request->query('trxref')
            ?? $request->query('RRR')
            ?? $request->query('orderID');

        $fallbackRoute = $request->user()?->hasRole(UserRole::STUDENT)
            ? 'student.dashboard'
            : 'applicant.dashboard';

        if (!$reference) {
            return redirect()->route($fallbackRoute)
                ->with('status', 'Payment reference missing from callback.');
        }

        try {
            $payment = $engine->verifyAndProcess((string)$reference);

            if ($payment->status === PaymentStatus::SUCCESS) {
                if ($payment->payment_type === PaymentType::APPLICATION_FEE) {
                    return redirect()->route('applicant.dashboard')
                        ->with('status', "Application fee confirmed (Receipt #{$payment->receipt_number})! Complete your Programme choices, Qualifications, and Document uploads.");
                }

                return redirect()->route($fallbackRoute)
                    ->with('status', "Payment successful! Receipt #{$payment->receipt_number} generated.");
            }

            return redirect()->route($fallbackRoute)
                ->with('status', 'Payment is still pending confirmation. If debited, click "Verify / Retry" on your dashboard.');
        } catch (Throwable $e) {
            Log::error('Payment callback error', ['ref' => $reference, 'error' => $e->getMessage()]);

            return redirect()->route($fallbackRoute)
                ->with('status', 'Unable to verify payment right now: ' . $e->getMessage());
        }
    }

    public function retry(Request $request, Payment $payment, PaymentEngineService $engine): RedirectResponse
    {
        $user = $request->user();
        $isOwner = $payment->user_id === $user->id;
        $isFinanceStaff = $user->hasRole(UserRole::SUPER_ADMIN, UserRole::BURSARY);

        abort_unless($isOwner || $isFinanceStaff, 403);

        $fallbackRoute = $user->hasRole(UserRole::STUDENT)
            ? 'student.dashboard'
            : 'applicant.dashboard';

        try {
            $result = $engine->resolveRetryCheckoutUrl($payment);

            if ($result['settled']) {
                if ($result['payment']->payment_type === PaymentType::APPLICATION_FEE) {
                    return redirect()->route('applicant.application')
                        ->with('status', "Application fee confirmed (Receipt #{$result['payment']->receipt_number})! Complete your Programme choices, Qualifications, and Document uploads.");
                }

                return redirect()->route($fallbackRoute)
                    ->with('status', "Payment confirmed! Receipt #{$result['payment']->receipt_number} generated.");
            }

            return redirect()->away($result['url']);
        } catch (Throwable $e) {
            Log::error('Payment retry failed', ['payment_id' => $payment->id, 'error' => $e->getMessage()]);

            return redirect()->route($fallbackRoute)
                ->with('status', 'Unable to initiate payment retry: ' . $e->getMessage());
        }
    }

    public function paystackWebhook(Request $request, PaymentEngineService $engine): Response
    {
        $secret = (string)config('services.paystack.secret_key');
        $signature = $request->header('x-paystack-signature');

        if (!$signature || !hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature)) {
            return response('Invalid signature', 401);
        }

        $payload = $request->json()->all();

        if (($payload['event'] ?? '') === 'charge.success') {
            $reference = $payload['data']['reference'] ?? null;
            if ($reference) {
                $engine->verifyAndProcess($reference);
            }
        }

        return response('Webhook processed', 200);
    }

    public function remitaWebhook(Request $request, PaymentEngineService $engine): Response
    {
        $items = $request->json()->all();
        $list = isset($items[0]) ? $items : [$items];

        foreach ($list as $item) {
            $rrr = $item['rrr'] ?? $item['RRR'] ?? null;
            if ($rrr) {
                try {
                    $engine->verifyAndProcess((string)$rrr);
                } catch (Throwable $e) {
                    Log::warning('Remita webhook skip', ['rrr' => $rrr, 'error' => $e->getMessage()]);
                }
            }
        }

        return response('Ok', 200);
    }

    public function receipt(Request $request, Payment $payment)
    {
        $user = $request->user();
        $isOwner = $payment->user_id === $user->id;
        $isStaff = $user->hasRole(UserRole::SUPER_ADMIN, UserRole::BURSARY, UserRole::REGISTRY, UserRole::ADMISSION_SUPPORT);

        abort_unless($isOwner || $isStaff, 403);
        abort_unless($payment->status === PaymentStatus::SUCCESS, 404, 'Receipt only available for completed payments.');

        $payment->load([
            'user',
            'application.session',
            'application.documents',
            'application.approvedProgramme.department.faculty',
            'application.firstChoiceProgramme.department.faculty',
        ]);

        $passport = $payment->application?->documents
            ->firstWhere('document_type', DocumentType::PASSPORT);

        $studentRecord = StudentRecord::where('user_id', $payment->user_id)->first();

        return view('payments.receipt', compact('payment', 'passport', 'studentRecord'));
    }
}

<?php

namespace App\Livewire\Applicant;

use App\Enums\MessageAlertEnum;
use App\Enums\PaymentGateway;
use App\Enums\PaymentPlan;
use App\Enums\PaymentType;
use App\Models\Application;
use App\Repositories\ApplicationRepository;
use App\Repositories\FeeRepository;
use App\Services\Payments\PaymentEngineService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.applicant')]
#[Title('Fee Checkout')]
class PaymentCheckout extends Component
{
    public PaymentType $paymentType;
    public string $selectedGateway = 'paystack';
    public string $selectedPlan = 'full_100';
    public ?string $errorMessage = null;
    public ?string $generatedRrr = null;
    public ?string $remitaCheckoutUrl = null;

    protected Application $application;

    public function boot(ApplicationRepository $applications): void
    {
        $app = $applications->findActiveByUserId(Auth::id());

        if (! $app) {
            abort(404, 'Application not found.');
        }

        $this->application = $app;
    }

    public function mount(string $type): void
    {
        $this->paymentType = PaymentType::from($type);
    }

    public function payNow(PaymentEngineService $engine): void
    {
        $this->errorMessage = null;

        try {
            $gateway = PaymentGateway::from($this->selectedGateway);
            $plan    = $this->paymentType === PaymentType::SCHOOL_FEES
                ? PaymentPlan::from($this->selectedPlan)
                : PaymentPlan::FULL_100;

            $result = $engine->initiatePayment($this->application, $this->paymentType, $gateway, $plan);

            // For Paystack, redirect immediately to hosted checkout
            if ($gateway === PaymentGateway::PAYSTACK) {
                $this->redirect($result['checkout_url']);
                return;
            }

            // For Remita, display the generated RRR slip + Pay Online button
            $this->generatedRrr      = $result['payment']->gateway_reference;
            $this->remitaCheckoutUrl = $result['checkout_url'];
        } catch (DomainException | Throwable $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
            $this->errorMessage = $e->getMessage();
        }
    }

    public function verifyRrrNow(PaymentEngineService $engine): void
    {
        if (! $this->generatedRrr) {
            return;
        }

        try {
            $payment = $engine->verifyAndProcess($this->generatedRrr);

            if ($payment->status->value === 'success') {
                session()->flash('status', "Remita RRR {$this->generatedRrr} confirmed! Receipt #{$payment->receipt_number}");
                $this->redirect(route('applicant.dashboard'), navigate: true);
                return;
            }

            $this->errorMessage = "RRR {$this->generatedRrr} is still awaiting payment confirmation from Remita.";
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function render(FeeRepository $fees)
    {
        $programmeId = $this->application->approved_programme_id ?? $this->application->first_choice_programme_id;
        $plan        = $this->paymentType === PaymentType::SCHOOL_FEES
            ? PaymentPlan::from($this->selectedPlan)
            : PaymentPlan::FULL_100;

        $feeSchedule = $fees->findActiveFee(
            $this->application->academic_session_id,
            $this->paymentType,
            $programmeId,
            $plan
        );

        return view('livewire.applicant.payment-checkout', [
            'application' => $this->application,
            'feeSchedule' => $feeSchedule,
        ]);
    }
}

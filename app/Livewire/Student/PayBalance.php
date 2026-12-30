<?php

namespace App\Livewire\Student;

use App\Enums\MessageAlertEnum;
use App\Enums\PaymentGateway;
use App\Models\StudentRecord;
use App\Services\Payments\PaymentEngineService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.student')]
#[Title('Pay Outstanding Tuition Balance')]
class PayBalance extends Component
{
    public ?StudentRecord $student = null;
    public string $gateway = 'paystack';
    public ?string $remitaRrr = null;
    public ?string $paymentReference = null;

    public function mount(): void
    {
        $this->student = StudentRecord::with(['user', 'programme', 'entrySession'])
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if ($this->outstandingBalance <= 0) {
            session()->flash('status', 'Your session tuition is already paid in full.');
            $this->redirect(route('student.dashboard'), navigate: true);
        }
    }

    public function getOutstandingBalanceProperty(): float
    {
        return round(max(0, (float)$this->student->total_tuition_billed - (float)$this->student->total_tuition_paid), 2);
    }

    public function proceedToPayment(PaymentEngineService $paymentEngine)
    {
        try {
            $selectedGateway = PaymentGateway::from($this->gateway);
            $result = $paymentEngine->initiateStudentBalancePayment($this->student, $selectedGateway);

            if (!empty($result['checkout_url'])) {
                return redirect()->away($result['checkout_url']);
            }

            $this->paymentReference = $result['payment']->reference;
            $this->remitaRrr = $result['payment']->gateway_reference;

            showMessageAlert('Remita RRR generated! Complete payment and click Verify.', 4000, MessageAlertEnum::SUCCESS);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function verifyRemita(PaymentEngineService $paymentEngine): void
    {
        if (!$this->paymentReference) {
            return;
        }

        try {
            $payment = $paymentEngine->verifyAndProcess($this->paymentReference);

            if ($payment->status === \App\Enums\PaymentStatus::SUCCESS) {
                $this->redirect(route('payments.receipt', $payment));
                return;
            }

            showMessageAlert('Payment not yet confirmed by Remita. Please try again shortly.', 4000, MessageAlertEnum::WARNING);
        } catch (DomainException $e) {
            showMessageAlert($e->getMessage(), 4500, MessageAlertEnum::ERROR);
        }
    }

    public function render()
    {
        return view('livewire.student.pay-balance');
    }
}

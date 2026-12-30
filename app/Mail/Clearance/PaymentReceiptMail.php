<?php

namespace App\Mail\Clearance;

use App\Models\Application;
use App\Models\PaymentTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceiptMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Application        $application,
        public PaymentTransaction $payment,
        public string             $paymentLabel
    )
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Payment Receipt: {$this->paymentLabel} ({$this->payment->reference})"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.clearance.payment-receipt');
    }
}

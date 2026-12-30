<?php

namespace App\Mail\Student;

use App\Models\PaymentTransaction as Payment;
use App\Models\StudentRecord as Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SchoolFeeReceiptMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Student $student,
        public Payment $payment,
        public string $sessionName,
        public ?string $semesterName = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "School Fees Receipt – {$this->student->matric_number} ({$this->payment->reference})"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.student.school-fee-receipt');
    }
}

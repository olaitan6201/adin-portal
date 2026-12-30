<?php

namespace App\Mail\Clearance;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClearanceApproved extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Application $application
    )
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Clearance Approved Issued – {$this->application->application_number}"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.clearance.clearance-approved');
    }
}

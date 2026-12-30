<?php

namespace App\Mail\Clearance;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MatriculatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Application $application,
        public string      $matricNumber
    )
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Matriculation Number Issued – {$this->matricNumber}"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.clearance.matriculation');
    }
}

<?php

namespace App\Mail\Admissions;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationStartedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Welcome to {$this->portalName()} – Application #{$this->application->application_number}"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.admissions.application-started');
    }

    private function portalName(): string
    {
        return config('app.name', 'University E-Portal');
    }
}

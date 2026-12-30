<?php

namespace App\Mail\Clearance;

use App\Models\Application;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CourseAdviserAssignedToStudentMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Application $application,
        public User $adviser,
        public array $whatsappNumbers = []
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your Course Adviser & Video KYC Instructions – {$this->application->application_number}"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.clearance.adviser-assigned-student');
    }
}

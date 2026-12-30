<?php

namespace App\Mail\Staff;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StaffOnboardingMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $staff,
        public string $roleLabel,
        public ?string $temporaryPassword = null,
        public ?string $departmentName = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Staff Portal Account Created – " . config('app.name', 'University E-Portal')
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.staff.onboarding');
    }
}

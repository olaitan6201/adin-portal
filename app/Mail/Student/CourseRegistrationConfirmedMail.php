<?php

namespace App\Mail\Student;

use App\Models\StudentRecord as Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CourseRegistrationConfirmedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param array<int, array{code: string, title: string, units: int|float}> $courses
     */
    public function __construct(
        public Student   $student,
        public string    $sessionName,
        public string    $semesterName,
        public array     $courses,
        public int|float $totalUnits
    )
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Course Registration Confirmed – {$this->sessionName} ({$this->semesterName})"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.student.course-registration-confirmed');
    }
}

@extends('emails.layouts.portal')

@section('content')
    <p style="margin-top:0;">Dear <strong>{{ $application->user?->name }}</strong>,</p>
    <p>We have received your completed application (<strong>{{ $application->application_number }}</strong>) for
        <strong>{{ $application->firstChoiceProgramme?->name ?? 'your selected programme' }}</strong>.</p>
    <p>Your biodata and uploaded credentials are now locked and queued for review by the Admissions Office. You will
        receive an email notification as soon as a decision is made or if any document requires clarification.</p>
@endsection

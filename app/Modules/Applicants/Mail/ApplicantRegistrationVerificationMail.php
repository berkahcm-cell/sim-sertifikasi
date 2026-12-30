<?php

namespace App\Modules\Applicants\Mail;

use App\Modules\Applicants\Models\ApplicantRegistrationRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicantRegistrationVerificationMail extends Mailable
{
    public function __construct(
        public readonly ApplicantRegistrationRequest $registration,
        public readonly string $verificationUrl,
        public readonly string $mailSubject,
        public readonly string $intro,
        public readonly string $footer,
        public readonly string $appName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'applicants.emails.verification',
            with: [
                'registration' => $this->registration,
                'verificationUrl' => $this->verificationUrl,
                'intro' => $this->intro,
                'footer' => $this->footer,
                'appName' => $this->appName,
            ],
        );
    }
}

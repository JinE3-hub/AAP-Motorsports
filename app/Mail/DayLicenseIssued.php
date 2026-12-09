<?php

namespace App\Mail;

use App\Models\MotorsportApplication;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The backup copy of the racer's Day License link; the QR itself lives on the license page. */
class DayLicenseIssued extends Mailable
{
    public function __construct(public MotorsportApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your AAP Motorsports Day License · '.$this->application->license_no);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.day-license', text: 'mail.day-license-text', with: [
            'licenseUrl' => route('licenses.show', $this->application->license_token),
        ]);
    }
}

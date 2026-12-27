<?php

namespace App\Mail;

use App\Models\DemoRequest;
use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The private sign-in link to the sample school prepared for a prospect.
 * Sent at once, so a failure shows to the platform admin who asked.
 */
class DemoSchoolReadyMail extends Mailable
{
    public function __construct(
        public DemoRequest $demo,
        public string $url,
        public CarbonInterface $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Your Campus demo school'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.demo-school-ready',
            with: ['expires' => $this->expiresAt->isoFormat('D MMMM YYYY')],
        );
    }
}

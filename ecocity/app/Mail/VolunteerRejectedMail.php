<?php

namespace App\Mail;

use App\Models\VolunteerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VolunteerRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly VolunteerApplication $application,
        public readonly string $reason,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Решение по заявке волонтёра EcoCity',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.volunteer-rejected',
        );
    }
}

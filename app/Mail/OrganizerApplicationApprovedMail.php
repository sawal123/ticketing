<?php

namespace App\Mail;

use App\Models\OrganizerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrganizerApplicationApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public OrganizerApplication $application,
        public ?string $temporaryPassword = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Akun Event Organizer GoTik Anda Aktif!',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.organizer-application-approved',
        );
    }
}

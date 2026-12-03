<?php

namespace App\Mail;

use App\Models\OrganizerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrganizerApplicationReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public OrganizerApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pengajuan Kerja Sama Event Diterima — GoTik',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.organizer-application-received',
        );
    }
}

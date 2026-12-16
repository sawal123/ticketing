<?php

namespace App\Mail;

use App\Models\OrganizerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Route;

class OrganizerApplicationAdminNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public OrganizerApplication $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [
                new Address($this->application->email, $this->application->pic_name),
            ],
            subject: 'Pengajuan Kerja Sama Baru: '.$this->application->event_name.' — GoTik',
        );
    }

    public function content(): Content
    {
        $adminUrl = Route::has('admin.organizer-applications')
            ? route('admin.organizer-applications')
            : url('/admin/pengajuan-event');

        return new Content(
            view: 'emails.organizer-application-admin-notification',
            with: [
                'adminUrl' => $adminUrl,
            ],
        );
    }
}

<?php

namespace App\Mail;

use App\Models\Cart;
use App\Models\Event;
use App\Services\Events\EventCalendarService;
use App\Services\Tickets\GateTokenService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class EventReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $ticketUrl;

    public ?string $googleCalendarUrl;

    public function __construct(
        public Event $event,
        public Cart $cart,
    ) {
        $gateTokens = app(GateTokenService::class);
        $this->ticketUrl = URL::temporarySignedRoute(
            'online.ticket.show',
            now()->addDays(7),
            [
                'uid' => $this->cart->uid,
                'gate_access' => $gateTokens->ticketAccessProof($this->cart),
            ],
        );
        $this->googleCalendarUrl = app(EventCalendarService::class)->googleCalendarUrl($this->event);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pengingat Acara Besok: '.$this->event->event.' — GoTik',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.event-reminder',
            with: [
                'buyerName' => $this->cart->buyerName(),
                'invoice' => $this->cart->invoice,
                'event' => $this->event,
                'ticketUrl' => $this->ticketUrl,
                'googleCalendarUrl' => $this->googleCalendarUrl,
                'manualCode' => $this->cart->gate_manual_code_hash
                    ? app(GateTokenService::class)->manualCodeForDisplay($this->cart)
                    : null,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn () => app(EventCalendarService::class)->buildIcsContent($this->event, $this->cart, $this->ticketUrl),
                'jadwal-event.ics'
            )->withMime('text/calendar; charset=UTF-8; method=PUBLISH'),
        ];
    }
}

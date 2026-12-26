<?php

namespace App\Services\Events;

use App\Models\Cart;
use App\Models\Event;
use Carbon\Carbon;
use Throwable;

class EventCalendarService
{
    /**
     * @return array{start: Carbon, end: Carbon}|null
     */
    public function resolveEventWindow(Event $event): ?array
    {
        if (! filled($event->tanggal)) {
            return null;
        }

        try {
            $rawStart = trim((string) $event->tanggal);
            $start = Carbon::parse($rawStart, 'Asia/Jakarta');

            // If event date only specifies a calendar date (no time component), default to 09:00 WIB.
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart) === 1) {
                $start->setTime(9, 0, 0);
            }

            if (filled($event->event_end ?? null)) {
                $rawEnd = trim((string) $event->event_end);
                $end = Carbon::parse($rawEnd, 'Asia/Jakarta');
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd) === 1) {
                    $end->setTime(17, 0, 0);
                }
                if ($end->lte($start)) {
                    $end = $start->copy()->addHours(3);
                }
            } else {
                $end = $start->copy()->addHours(3);
            }

            return ['start' => $start, 'end' => $end];
        } catch (Throwable) {
            return null;
        }
    }

    public function buildIcsContent(Event $event, ?Cart $cart = null, ?string $ticketUrl = null): string
    {
        $window = $this->resolveEventWindow($event);
        $start = $window ? $window['start']->copy()->utc() : now()->addDay()->utc();
        $end = $window ? $window['end']->copy()->utc() : $start->copy()->addHours(3);
        $stamp = now()->utc()->format('Ymd\THis\Z');

        $locationParts = array_filter([
            trim((string) ($event->venue_name ?? '')),
            trim((string) ($event->venue_address ?? '')),
            trim((string) ($event->alamat ?? '')),
        ], fn ($part) => $part !== '' && $part !== '-');
        $location = $locationParts !== [] ? implode(', ', array_unique($locationParts)) : 'Indonesia';

        $descriptionLines = [
            'Event: '.$event->event,
        ];

        if ($cart && filled($cart->invoice)) {
            $descriptionLines[] = 'Invoice: '.$cart->invoice;
        }

        if ($ticketUrl) {
            $descriptionLines[] = 'Buka E-Ticket: '.$ticketUrl;
        }

        $description = implode("\n", $descriptionLines);
        $uid = 'gotik-event-'.($event->uid ?? md5((string) $event->event)).'@go-tik.com';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//GoTik//Event Ticketing Platform//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$this->escapeIcsText($uid),
            'DTSTAMP:'.$stamp,
            'DTSTART:'.$start->format('Ymd\THis\Z'),
            'DTEND:'.$end->format('Ymd\THis\Z'),
            'SUMMARY:'.$this->escapeIcsText((string) $event->event),
            'LOCATION:'.$this->escapeIcsText($location),
            'DESCRIPTION:'.$this->escapeIcsText($description),
            'STATUS:CONFIRMED',
            'BEGIN:VALARM',
            'TRIGGER:-P1D',
            'ACTION:DISPLAY',
            'DESCRIPTION:'.$this->escapeIcsText('Pengingat acara besok: '.$event->event),
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines)."\r\n";
    }

    public function googleCalendarUrl(Event $event): ?string
    {
        $window = $this->resolveEventWindow($event);
        if (! $window) {
            return null;
        }

        $startUtc = $window['start']->copy()->utc()->format('Ymd\THis\Z');
        $endUtc = $window['end']->copy()->utc()->format('Ymd\THis\Z');
        $location = trim((string) ($event->venue_name ?? '')) ?: trim((string) ($event->alamat ?? ''));

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => (string) $event->event,
            'dates' => "{$startUtc}/{$endUtc}",
            'location' => $location,
            'details' => 'Tiket resmi GoTik — '.$event->event,
        ]);
    }

    private function escapeIcsText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace(["\n", ';', ','], ['\\n', '\\;', '\\,'], $text);

        return $text;
    }
}

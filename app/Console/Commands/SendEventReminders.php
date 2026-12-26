<?php

namespace App\Console\Commands;

use App\Mail\EventReminderMail;
use App\Models\Cart;
use App\Models\Event;
use App\Services\Events\EventCalendarService;
use App\Services\Tickets\GateTokenService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders {--hours=28 : Lookahead hours from now for upcoming event reminders}';

    protected $description = 'Send automated H-1 schedule reminder emails and calendar attachments to paid ticket holders';

    public function handle(EventCalendarService $calendarService, GateTokenService $gateTokens): int
    {
        if (! Schema::hasColumn('carts', 'reminder_sent_at')) {
            $this->warn('Kolom carts.reminder_sent_at belum tersedia.');

            return self::SUCCESS;
        }

        $lookaheadHours = max(1, min(168, (int) $this->option('hours')));
        $windowStart = now('Asia/Jakarta');
        $windowEnd = $windowStart->copy()->addHours($lookaheadHours);

        $upcomingEvents = Event::query()
            ->where('konfirmasi', '1')
            ->where('status', '!=', 'close')
            ->get()
            ->filter(function (Event $event) use ($calendarService, $windowStart, $windowEnd) {
                $window = $calendarService->resolveEventWindow($event);

                return $window !== null
                    && $window['start']->greaterThan($windowStart)
                    && $window['start']->lessThanOrEqualTo($windowEnd);
            });

        $sentCount = 0;

        foreach ($upcomingEvents as $event) {
            $cartIds = Cart::query()
                ->where('event_uid', $event->uid)
                ->where('status', Cart::STATUS_SUCCESS)
                ->whereNull('reminder_sent_at')
                ->whereNull('scanned_at')
                ->where(function ($query) {
                    $query->whereNull('payment_type')
                        ->orWhereRaw("LOWER(payment_type) != 'cash'");
                })
                ->pluck('id');

            foreach ($cartIds as $cartId) {
                $claimedCart = DB::transaction(function () use ($cartId, $gateTokens) {
                    $cart = Cart::with('users')->whereKey($cartId)->lockForUpdate()->first();

                    if (! $cart || $cart->reminder_sent_at !== null || $cart->scanned_at !== null) {
                        return null;
                    }

                    $recipientEmail = $cart->buyerEmail();
                    if (! filled($recipientEmail) || filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) === false) {
                        return null;
                    }

                    $gateTokens->ensureTicketAccessReady($cart);
                    $cart->refresh();

                    if (! $cart->gate_token_hash) {
                        return null;
                    }

                    $cart->reminder_sent_at = now();
                    $cart->save();

                    return $cart;
                }, 3);

                if ($claimedCart) {
                    Mail::to($claimedCart->buyerEmail(), $claimedCart->buyerName())
                        ->send(new EventReminderMail($event, $claimedCart));
                    $sentCount++;
                }
            }
        }

        $this->info("Pengingat acara terkirim: {$sentCount}");

        return self::SUCCESS;
    }
}

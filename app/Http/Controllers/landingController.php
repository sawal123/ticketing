<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\Landing;
use App\Models\Slider;
use App\Models\Term;
use App\Models\TermAcceptance;
use App\Services\Partners\PartnerReferralService;
use App\Services\Tickets\CartOwnershipService;
use App\Services\Tickets\EventSeatMapService;
use App\Services\Tickets\GateTokenService;
use App\Services\Tickets\TicketReservationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class landingController extends Controller
{
    public function home(Request $request)
    {
        $activeCategory = trim((string) $request->query('kategori', ''));
        $activeFilter = trim((string) $request->query('filter', 'all'));

        $categories = Category::orderBy('name')->get();

        $eventsQuery = Event::with(['harga' => function ($query) {
            $query->where('status', 'active')->orderByRaw('CAST(harga AS UNSIGNED) ASC');
        }, 'hargas' => function ($query) {
            $query->where('status', 'active');
        }, 'user', 'category'])
            ->where('konfirmasi', '1')
            ->visibleOnLanding();

        if ($activeCategory !== '') {
            $eventsQuery->whereHas('category', function ($q) use ($activeCategory) {
                $q->where('slug', $activeCategory);
            });
        }

        if ($activeFilter === 'promo') {
            $eventsQuery->whereHas('hargas', function ($q) {
                $q->where('status', 'active')
                    ->where('is_promo', true)
                    ->where('promo_value', '>', 0);
            });
        } elseif ($activeFilter === 'upcoming') {
            $eventsQuery->where('status', '!=', 'close')
                ->whereDate('tanggal', '>=', now()->toDateString());
        }

        $events = $eventsQuery
            ->orderByRaw("CASE WHEN status = 'close' THEN 1 ELSE 0 END ASC")
            ->orderBy('created_at', 'desc')
            ->take(9)
            ->get();

        if ($request->boolean('ajax_events')) {
            return response()->json([
                'html' => view('frontend.page.home.partials.event-cards', [
                    'events' => $events,
                ])->render(),
                'activeCategory' => $activeCategory,
                'activeFilter' => $activeFilter,
            ]);
        }

        $slide = Slider::all();

        $ownershipService = app(CartOwnershipService::class);
        $pendingCart = null;
        if (Auth::check()) {
            $pendingCart = Cart::with('event')
                ->where('user_uid', Auth::user()->uid)
                ->whereIn('status', [Cart::STATUS_UNPAID, 'unpaid', Cart::STATUS_RESERVED, Cart::STATUS_PENDING, 'pending'])
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->latest('id')
                ->first();
        } else {
            $pendingCart = $ownershipService->activeGuestCart($request);
            if ($pendingCart) {
                $pendingCart->loadMissing('event');
            }
        }
        $pendingCartUrl = $pendingCart ? $ownershipService->detailUrl($pendingCart) : null;

        return view('frontend.page.home', [
            'title' => 'Tiket',
            'events' => $events,
            'slide' => $slide,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'activeFilter' => $activeFilter,
            'pendingCart' => $pendingCart,
            'pendingCartUrl' => $pendingCartUrl,
        ]);
    }

    public function ticket(Request $request, $slug)
    {
        // 1. Hapus filter query 'active' agar tiket inactive tetap dikirim ke view
        $ticket = Event::with(['talents', 'hargas', 'fasilitas'])->where('slug', $slug)->firstOrFail();
        $activePartner = app(PartnerReferralService::class)->captureFromRequest($request, $ticket);

        $hargas = $ticket->hargas
            ->sortBy(fn ($harga) => $harga->effectivePrice())
            ->values();

        $lowestTicketPrice = $hargas
            ->where('status', 'active')
            ->min(fn ($harga) => $harga->effectivePrice()) ?? $hargas->min(fn ($harga) => $harga->effectivePrice());

        $reservedAndSoldTickets = $hargas
            ->mapWithKeys(fn ($harga) => [
                $harga->kategori => (int) $harga->sold_qty + (int) $harga->reserved_qty,
            ])
            ->toArray();

        $unpaidTx = null;
        $unpaidUrl = null;
        if (Auth::check()) {
            $unpaidTx = Cart::where('user_uid', Auth::user()->uid)
                ->where('event_uid', $ticket->uid)
                ->whereIn('status', [Cart::STATUS_UNPAID, 'unpaid', Cart::STATUS_RESERVED, Cart::STATUS_PENDING, 'pending'])
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->latest('id')
                ->first();
            $unpaidUrl = $unpaidTx ? url('/detail-ticket/'.$unpaidTx->uid.'/'.Auth::user()->uid) : null;
        } else {
            $ownershipService = app(CartOwnershipService::class);
            $unpaidTx = $ownershipService->activeGuestCart(request(), $ticket->uid);
            $unpaidUrl = $unpaidTx ? $ownershipService->detailUrl($unpaidTx) : null;
        }

        $seatMapService = app(EventSeatMapService::class);
        $seatMapEnabled = $seatMapService->isEnabledForEvent($ticket);
        $seatSections = $seatMapEnabled
            ? $ticket->seats()->with('harga')->get()->groupBy('section')
            : collect();
        $seatedHargaIds = $seatMapEnabled ? $seatMapService->seatedHargaIds($ticket) : [];
        $nonSeatedList = $seatMapEnabled
            ? $hargas->reject(fn ($harga) => in_array((int) $harga->id, $seatedHargaIds, true))->values()
            : $hargas;

        return view('frontend.page.ticket-new', [
            'title' => $ticket->event,
            'ticket' => $ticket,
            'tickets' => $ticket->talents,
            'list' => $hargas,
            'lists' => $hargas,
            'nonSeatedList' => $nonSeatedList,
            'jmlhQty' => $reservedAndSoldTickets,
            'lowestTicketPrice' => $lowestTicketPrice,
            'hasUnpaid' => $unpaidTx ? true : false,
            'unpaidUid' => $unpaidTx->uid ?? null,
            'unpaidUrl' => $unpaidUrl,
            'activePartner' => $activePartner,
            'seatMapEnabled' => $seatMapEnabled,
            'seatSections' => $seatSections,
            'seatedHargaIds' => $seatedHargaIds,
        ]);
    }

    private function applyUserAndGuestEmailScope($query, $user)
    {
        $normalizedEmail = strtolower(trim((string) ($user->email ?? '')));
        $hasGuestColumn = Schema::hasColumn('carts', 'is_guest');
        $hasRecipientEmail = Schema::hasColumn('carts', 'ticket_recipient_email');
        $hasCashesTable = Schema::hasTable('cashes');

        return $query->where(function ($outer) use ($user, $normalizedEmail, $hasGuestColumn, $hasRecipientEmail, $hasCashesTable) {
            $outer->where('user_uid', $user->uid);

            if ($user->hasVerifiedEmail() && $normalizedEmail !== '' && ($hasRecipientEmail || $hasCashesTable)) {
                $outer->orWhere(function ($guestQuery) use ($normalizedEmail, $hasGuestColumn, $hasRecipientEmail, $hasCashesTable) {
                    $guestQuery->where(function ($g) use ($hasGuestColumn) {
                        $g->whereNull('user_uid')
                            ->orWhere('user_uid', '');
                        if ($hasGuestColumn) {
                            $g->orWhere('is_guest', true);
                        }
                    })->where(function ($emailQuery) use ($normalizedEmail, $hasRecipientEmail, $hasCashesTable) {
                        $hasEmailCondition = false;
                        if ($hasRecipientEmail) {
                            $emailQuery->whereRaw('LOWER(TRIM(ticket_recipient_email)) = ?', [$normalizedEmail]);
                            $hasEmailCondition = true;
                        }
                        if ($hasCashesTable) {
                            $method = $hasEmailCondition ? 'orWhereHas' : 'whereHas';
                            $emailQuery->{$method}('cashBuyer', function ($cashQuery) use ($normalizedEmail) {
                                $cashQuery->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail]);
                            });
                        }
                    });
                });
            }
        });
    }

    public function listTransaksi(TicketReservationService $reservationService)
    {
        $user = Auth::user();
        $ownershipService = app(CartOwnershipService::class);
        $hasTransactionsTable = Schema::hasTable('transactions');
        $relations = ['event', 'hargaCarts'];
        if (Schema::hasTable('cashes')) {
            $relations[] = 'cashBuyer';
        }
        if ($hasTransactionsTable) {
            $relations[] = 'transaction';
        }

        $expiredCandidateIds = $this->applyUserAndGuestEmailScope(Cart::query(), $user)
            ->where(function ($q) {
                $q->where('status', Cart::STATUS_EXPIRED)
                    ->orWhere(function ($activeExpired) {
                        $activeExpired->whereIn('status', Cart::ACTIVE_RESERVATION_STATUSES)
                            ->whereNotNull('expires_at')
                            ->where('expires_at', '<=', now());
                    });
            })
            ->whereNull('payment_type')
            ->whereNull('payment_gateway_id')
            ->whereNull('link')
            ->whereNull('gross_amount')
            ->pluck('id');

        if ($expiredCandidateIds->isNotEmpty()) {
            $reservationService->releaseAndPruneExpiredUnpaidCarts($expiredCandidateIds);
        }

        // Mengambil transaksi akun dan transaksi guest dengan email yang sama
        $transaksi = $this->applyUserAndGuestEmailScope(
            Cart::with($relations),
            $user
        )
            ->orderBy('created_at', 'desc')
            ->get()
            ->reject(function (Cart $cart) {
                $isExpired = strtoupper((string) $cart->status) === Cart::STATUS_EXPIRED
                    || (in_array($cart->status, Cart::ACTIVE_RESERVATION_STATUSES, true) && $cart->isReservationExpired());

                return $isExpired && ! $cart->hasEnteredPaymentProcess();
            })
            ->values()
            ->map(function ($cart) use ($ownershipService) {
                // Menghitung total quantity dan nominal transaksi secara konsisten
                $cart->total_quantity = $cart->hargaCarts->sum('quantity');
                $cart->total_harga = $cart->gross_amount !== null
                    ? (int) $cart->gross_amount
                    : $cart->hargaCarts->sum(function ($hc) {
                        return $hc->quantity * $hc->harga_ticket;
                    });
                $cart->detail_url = $ownershipService->detailUrl($cart);

                // Memastikan data event tersedia untuk view
                $cart->event_name = $cart->event->event ?? 'Event Tidak Diketahui';
                $cart->cover = $cart->event->cover ?? '';

                return $cart;
            });

        return view('frontend.page.transaksi.list-transaksi-new', [
            'title' => 'Transaksi',
            'transaksi' => $transaksi,
        ]);
    }

    public function search(Request $request, $search = null)
    {
        $rawSearch = $search ?? $request->query('q', $request->query('cari'));
        $search = is_string($rawSearch) ? trim($rawSearch) : null;

        // Siapkan query dasar
        $query = Event::with(['harga' => function ($q) {
            $q->where('status', 'active')->orderByRaw('CAST(harga AS UNSIGNED) ASC');
        }, 'hargas' => function ($q) {
            $q->where('status', 'active');
        }, 'user', 'category'])->where('konfirmasi', '1')->visibleOnLanding();

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('event', 'LIKE', "%$search%")
                    ->orWhere('alamat', 'LIKE', "%$search%")
                    ->orWhere('slug', 'LIKE', "%$search%")
                    ->orWhereHas('talents', function ($q2) use ($search) {
                        $q2->where('talent', 'LIKE', "%$search%");
                    })
                    ->orWhereHas('category', function ($q3) use ($search) {
                        $q3->where('name', 'LIKE', "%$search%")
                            ->orWhere('slug', 'LIKE', "%$search%");
                    });
            });
        }

        $events = $query->orderBy('created_at', 'desc')->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();

        $recommendedEvents = Event::with(['harga' => function ($q) {
            $q->where('status', 'active')->orderByRaw('CAST(harga AS UNSIGNED) ASC');
        }, 'hargas' => function ($q) {
            $q->where('status', 'active');
        }, 'user', 'category'])
            ->where('status', 'active')
            ->where('konfirmasi', '1')
            ->visibleOnLanding()
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get();

        $setting = Landing::first();

        return view('frontend.page.post.post', [
            'title' => $search ? "Cari: {$search}" : 'Semua Event',
            'event' => $events,
            'search' => $search,
            'categories' => $categories,
            'recommendedEvents' => $recommendedEvents,
            'setting' => $setting,
        ]);
    }

    public function cari(Request $request)
    {
        $cari = trim((string) $request->input('cari'));

        if ($cari === '') {
            return redirect()->route('events.search');
        }

        return redirect()->route('events.search', ['q' => $cari]);
    }

    public function term()
    {
        $term = Term::all();
        $termAcceptance = Auth::check()
            ? TermAcceptance::where('user_uid', Auth::user()->uid)->first()
            : null;

        return view('frontend.page.term', [
            'title' => 'Term and Condition',
            'term' => $term,
            'termAcceptance' => $termAcceptance,
        ]);
    }

    public function acceptTerm(Request $request)
    {
        $user = Auth::user();

        TermAcceptance::updateOrCreate(
            ['user_uid' => $user->uid],
            [
                'accepted_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
            ]
        );

        return redirect('/term')->with('term_success', 'Terima kasih! Persetujuan Syarat & Ketentuan Anda telah tersimpan.');
    }

    public function contact()
    {
        return view('frontend.page.contact', ['title' => 'Contact']);
    }

    public function myTickets()
    {
        $user = Auth::user();
        $gateTokens = app(GateTokenService::class);
        $relations = Schema::hasTable('cashes') ? ['event', 'hargaCarts', 'cashBuyer'] : ['event', 'hargaCarts'];

        $tickets = $this->applyUserAndGuestEmailScope(
            Cart::with($relations),
            $user
        )
            ->where('status', Cart::STATUS_SUCCESS)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Cart $cart) use ($gateTokens) {
                $cart->total_quantity = $cart->hargaCarts->sum('quantity');
                $cart->signed_ticket_url = null;

                if ($cart->payment_type !== 'cash') {
                    try {
                        if ($gateTokens->ensureTicketAccessReady($cart)) {
                            $cart->refresh();
                        }
                        if ($cart->gate_token_hash) {
                            $cart->signed_ticket_url = URL::signedRoute('online.ticket.show', [
                                'uid' => $cart->uid,
                                'gate_access' => $gateTokens->ticketAccessProof($cart),
                            ]);
                        }
                    } catch (\Throwable) {
                        $cart->signed_ticket_url = null;
                    }
                }

                return $cart;
            });

        $today = now()->startOfDay();
        [$upcomingTickets, $pastTickets] = $tickets->partition(function (Cart $cart) use ($today) {
            $isUsed = (bool) $cart->scanned_at || (string) $cart->konfirmasi === '1';
            $eventDate = $cart->event?->tanggal ? Carbon::parse($cart->event->tanggal) : null;
            $isExpiredEvent = $eventDate && $eventDate->lt($today);

            return ! $isUsed && ! $isExpiredEvent;
        });

        return view('frontend.page.transaksi.my-tickets', [
            'title' => 'Tiket Saya',
            'upcomingTickets' => $upcomingTickets->values(),
            'pastTickets' => $pastTickets->values(),
        ]);
    }
}

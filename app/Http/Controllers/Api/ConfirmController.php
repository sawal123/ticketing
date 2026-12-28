<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\GateTokenException;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Event;
use App\Services\Tickets\GateCheckInService;
use App\Services\Tickets\GateTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ConfirmController extends Controller
{
    public function __construct(private GateCheckInService $gateCheckIn) {}

    protected function ownerId(Request $request): ?string
    {
        $user = $request->user();

        return $user?->role === 'staff' ? $user->parent_uid : $user?->uid;
    }

    protected function userCanAccessEvent(Request $request, string $eventUid): bool
    {
        $ownerId = $this->ownerId($request);

        return $ownerId && Event::where('uid', $eventUid)
            ->where('user_uid', $ownerId)
            ->exists();
    }

    public function cekData(Request $request, $data = null)
    {
        return response()->json([
            'success' => false,
            'message' => 'Endpoint berbasis invoice sudah dinonaktifkan. Perbarui aplikasi scanner.',
        ], 410);
    }

    public function upKonfirmasi(Request $request, $data)
    {
        return response()->json([
            'success' => false,
            'message' => 'Endpoint berbasis invoice sudah dinonaktifkan. Perbarui aplikasi scanner.',
        ], 410);
    }

    public function verfikasi(Request $request, $data = null)
    {
        if (! $data) {
            return response()->json([
                'success' => false,
                'message' => 'Event harus diberikan.',
            ], 400);
        }

        if (! $this->userCanAccessEvent($request, $data)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke event ini.',
            ], 403);
        }

        $select = [
            'carts.uid',
            'carts.invoice',
            'carts.konfirmasi',
            'carts.payment_type',
            'carts.scanned_at',
            'events.event',
            DB::raw("COALESCE(NULLIF(cashes.name, ''), NULLIF(carts.ticket_holder_name, ''), NULLIF(users.name, ''), 'Guest') as name"),
            'users.gambar',
        ];
        if (Schema::hasColumn('carts', 'is_guest')) {
            $select[] = 'carts.is_guest';
        }

        $cart = Cart::select($select)
            ->where('carts.event_uid', $data)
            ->where('carts.konfirmasi', '1')
            ->join('events', 'events.uid', '=', 'carts.event_uid')
            ->leftJoin('users', 'users.uid', '=', 'carts.user_uid')
            ->leftJoin('cashes', function ($join) {
                $join->on('cashes.uid', '=', 'carts.uid')
                    ->whereNull('cashes.deleted_at');
            })
            ->get();

        return response()->json([
            'cart' => $cart,
        ], 200);
    }

    public function checkTicketByGateToken(Request $request)
    {
        $validated = $request->validate([
            'gate_token' => ['required', 'string', 'size:43', 'regex:'.GateTokenService::TOKEN_PATTERN],
        ]);

        try {
            $ticket = $this->gateCheckIn->inspect($validated['gate_token'], (string) $this->ownerId($request));
        } catch (GateTokenException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->status);
        }

        return $this->ticketResponse($ticket);
    }

    public function confirmTicketStatus(Request $request)
    {
        $validated = $request->validate([
            'gate_token' => ['required', 'string', 'size:43', 'regex:'.GateTokenService::TOKEN_PATTERN],
            'scan_device_id' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $ticket = $this->gateCheckIn->checkIn(
                $validated['gate_token'],
                (string) $this->ownerId($request),
                $request->user()->uid,
                $validated['scan_device_id'] ?? null,
            );
        } catch (GateTokenException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->status);
        }

        return $this->checkInResponse($ticket);
    }

    public function checkTicketByManualCode(Request $request)
    {
        $validated = $request->validate([
            'manual_code' => ['required', 'string', 'max:64'],
            'event_uid' => ['required', 'string', 'max:255'],
        ]);

        try {
            $ticket = $this->gateCheckIn->inspectManual(
                $validated['manual_code'],
                $validated['event_uid'],
                (string) $this->ownerId($request),
            );
        } catch (GateTokenException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->status);
        }

        return $this->ticketResponse($ticket);
    }

    public function confirmTicketByManualCode(Request $request)
    {
        $validated = $request->validate([
            'manual_code' => ['required', 'string', 'max:64'],
            'event_uid' => ['required', 'string', 'max:255'],
            'scan_device_id' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $ticket = $this->gateCheckIn->checkInManual(
                $validated['manual_code'],
                $validated['event_uid'],
                (string) $this->ownerId($request),
                $request->user()->uid,
                $validated['scan_device_id'] ?? null,
            );
        } catch (GateTokenException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->status);
        }

        return $this->checkInResponse($ticket);
    }

    private function checkInResponse(Cart $ticket)
    {
        $summary = $this->ticketPayload($ticket);

        return response()->json([
            'success' => true,
            'message' => 'Check-in berhasil.',
            'data' => array_merge($summary, [
                'scanned_at' => $ticket->scanned_at?->toIso8601String(),
                'scanned_by' => $ticket->scanned_by,
                'scan_device_id' => $ticket->scan_device_id,
                'status_label' => 'Terverifikasi',
            ]),
        ], 200);
    }

    private function ticketResponse(Cart $ticket)
    {
        return response()->json([
            'success' => true,
            'message' => 'Tiket ditemukan.',
            'data' => $this->ticketPayload($ticket),
        ], 200);
    }

    private function ticketPayload(Cart $ticket): array
    {
        $items = $ticket->hargaCarts;
        $seats = Schema::hasTable('event_seats') && $ticket->relationLoaded('seats')
            ? $ticket->seats
            : collect();

        return [
            'uid' => $ticket->uid,
            'invoice' => $ticket->invoice,
            'event_name' => $ticket->event->event ?? '-',
            'cover' => $ticket->event->cover ?? null,
            'buyer_name' => $ticket->buyerName(),
            'email' => $ticket->buyerEmail() ?? '-',
            'buyer_phone' => $ticket->buyerPhone(),
            'is_guest' => $ticket->isGuest(),
            'payment_type' => $ticket->payment_type,
            'order_date' => $ticket->created_at?->format('d M Y H:i'),
            'konfirmasi' => $ticket->konfirmasi,
            'status_label' => (string) $ticket->konfirmasi === '1' ? 'Terverifikasi' : 'Belum Terverifikasi',
            'ticket_items' => $items->map(fn ($item) => [
                'jenis_tiket' => $item->kategori_harga,
                'qty' => (int) $item->quantity,
                'bundle_size' => max(1, (int) ($item->bundle_size ?? 1)),
                'total_entries' => $item->totalTicketEntries(),
            ])->values()->all(),
            'total_qty' => (int) $items->sum('quantity'),
            'effective_total_qty' => (int) $items->sum(fn ($item) => $item->totalTicketEntries()),
            'seat_codes' => $seats->pluck('seat_code')->values()->all(),
            'seats' => $seats->map(fn ($seat) => [
                'seat_code' => $seat->seat_code,
                'section' => $seat->section,
                'row_label' => $seat->row_label,
                'seat_number' => (int) $seat->seat_number,
            ])->values()->all(),
        ];
    }

    public function listEvent(Request $request)
    {
        // 1. Ambil data user yang sedang login dari token Sanctum
        $user = $request->user();

        // 2. Tentukan ID Pemilik Event (Penyewa)
        $ownerId = ($user->role === 'staff') ? $user->parent_uid : $user->uid;

        $entryExpression = Schema::hasColumn('harga_carts', 'bundle_size')
            ? 'COALESCE(SUM(harga_carts.quantity * COALESCE(NULLIF(harga_carts.bundle_size, 0), 1)), 0)'
            : 'COALESCE(SUM(harga_carts.quantity), 0)';

        // 3. Ambil event + Hitung Total Tiket Terjual & Terverifikasi dalam 1 Kueri!
        $events = Event::where('user_uid', $ownerId)
            ->whereNotNull('konfirmasi')
            ->addSelect([
                // Menghitung TOTAL TIKET TERJUAL (Semua transaksi SUCCESS, termasuk bundling entries)
                'tiket_terjual' => Cart::selectRaw($entryExpression)
                    ->join('harga_carts', 'harga_carts.uid', '=', 'carts.uid')
                    ->whereColumn('carts.event_uid', 'events.uid')
                    ->whereNull('harga_carts.deleted_at')
                    ->where('carts.status', 'SUCCESS'),

                // Menghitung TOTAL TIKET TERVERIFIKASI (Sudah di-scan/Hadir)
                'tiket_terverifikasi' => Cart::selectRaw($entryExpression)
                    ->join('harga_carts', 'harga_carts.uid', '=', 'carts.uid')
                    ->whereColumn('carts.event_uid', 'events.uid')
                    ->whereNull('harga_carts.deleted_at')
                    ->where('carts.status', 'SUCCESS')
                    ->where('carts.konfirmasi', 1),
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        // 4. Return Response
        if ($events->isNotEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'Berhasil mengambil daftar event',
                'data' => $events,
            ], 200);
        } else {
            return response()->json([
                'success' => true,
                'message' => 'Belum ada event yang dikonfirmasi',
                'data' => [],
            ], 200);
        }
    }
}

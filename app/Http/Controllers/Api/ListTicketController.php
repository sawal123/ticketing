<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ListTicketController extends Controller
{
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

    public function listTiketVerifikasi(Request $request, $event_uid)
    {
        if (! $this->userCanAccessEvent($request, $event_uid)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke event ini.',
            ], 403);
        }

        $hasSeatTable = Schema::hasTable('event_seats');
        $hasBundleColumn = Schema::hasColumn('harga_carts', 'bundle_size');

        $select = [
            'carts.uid',
            'carts.invoice',
            'carts.konfirmasi',
            'carts.payment_type',
            'carts.created_at',
            'carts.scanned_at',
            'events.event as event_name',
            'events.cover as event_cover',
            DB::raw("COALESCE(NULLIF(cashes.name, ''), NULLIF(carts.ticket_holder_name, ''), NULLIF(users.name, ''), 'Guest') as user_name"),
            DB::raw("COALESCE(NULLIF(cashes.email, ''), NULLIF(carts.ticket_recipient_email, ''), NULLIF(users.email, ''), '') as buyer_email"),
            'users.gambar as user_image',
        ];
        if (Schema::hasColumn('carts', 'is_guest')) {
            $select[] = 'carts.is_guest';
        }

        $hargaCartSelect = $hasBundleColumn
            ? 'hargaCarts:uid,kategori_harga,quantity,bundle_size'
            : 'hargaCarts:uid,kategori_harga,quantity';
        $with = [$hargaCartSelect];
        if ($hasSeatTable) {
            $with[] = 'seats:cart_uid,seat_code,section';
        }

        $verifiedTickets = Cart::select($select)
            ->join('events', 'events.uid', '=', 'carts.event_uid')
            ->leftJoin('users', 'users.uid', '=', 'carts.user_uid')
            ->leftJoin('cashes', function ($join) {
                $join->on('cashes.uid', '=', 'carts.uid')
                    ->whereNull('cashes.deleted_at');
            })
            ->where('carts.event_uid', $event_uid)
            ->where('carts.konfirmasi', '1')
            ->where('carts.status', 'SUCCESS')
            ->with($with)
            ->withSum('hargaCarts as total_qty', 'quantity')
            ->orderBy('carts.scanned_at', 'desc')
            ->get()
            ->transform(function (Cart $ticket) use ($hasSeatTable) {
                $verifiedAt = $ticket->scanned_at?->format('d M Y H:i');

                $ticket->purchase_date = $ticket->created_at?->format('d M Y H:i');
                $ticket->verified_at = $verifiedAt;
                $ticket->waktu_verifikasi = $verifiedAt;
                $ticket->effective_total_qty = (int) $ticket->hargaCarts->sum(fn ($item) => $item->totalTicketEntries());
                $ticket->seat_codes = $hasSeatTable
                    ? $ticket->seats->pluck('seat_code')->values()->all()
                    : [];
                $ticket->makeHidden(['hargaCarts', 'seats']);

                return $ticket;
            });

        if ($verifiedTickets->isNotEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'Data tiket terverifikasi ditemukan',
                'data' => $verifiedTickets,
            ], 200);
        }

        return response()->json([
            'success' => true,
            'message' => 'Belum ada tiket yang terverifikasi untuk event ini',
            'data' => [],
        ], 200);
    }

    public function showTicketDetail(Request $request, $uid)
    {
        $hasSeatTable = Schema::hasTable('event_seats');
        $hasBundleColumn = Schema::hasColumn('harga_carts', 'bundle_size');

        $cashColumns = Schema::hasColumn('cashes', 'nomor') ? 'cashBuyer:uid,name,email,nomor' : 'cashBuyer:uid,name,email';
        $with = [
            'event:uid,event,cover',
            'users:uid,name,email,nomor',
            $cashColumns,
            $hasBundleColumn ? 'hargaCarts:uid,kategori_harga,quantity,bundle_size' : 'hargaCarts:uid,kategori_harga,quantity',
        ];
        if ($hasSeatTable) {
            $with[] = 'seats:cart_uid,seat_code,section,row_label,seat_number';
        }

        $select = [
            'uid',
            'user_uid',
            'event_uid',
            'invoice',
            'konfirmasi',
            'payment_type',
            'ticket_holder_name',
            'ticket_recipient_email',
            'created_at',
            'scanned_at',
            'status',
        ];
        foreach (['is_guest', 'ticket_holder_phone'] as $optionalColumn) {
            if (Schema::hasColumn('carts', $optionalColumn)) {
                $select[] = $optionalColumn;
            }
        }

        $ticket = Cart::with($with)
            ->select($select)
            ->where('uid', $uid)
            ->first();

        if (! $ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Data tiket tidak ditemukan',
            ], 404);
        }

        if (! $this->userCanAccessEvent($request, $ticket->event_uid)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke event tiket ini.',
            ], 403);
        }

        $items = $ticket->hargaCarts;
        $seats = $hasSeatTable && $ticket->relationLoaded('seats')
            ? $ticket->seats
            : collect();

        return response()->json([
            'success' => true,
            'message' => 'Detail tiket berhasil dimuat',
            'data' => [
                'invoice' => $ticket->invoice,
                'event_name' => $ticket->event->event ?? '-',
                'event_cover' => $ticket->event->cover ?? '-',
                'buyer_name' => $ticket->buyerName(),
                'email' => $ticket->buyerEmail() ?? '-',
                'buyer_phone' => $ticket->buyerPhone(),
                'is_guest' => $ticket->isGuest(),
                'payment_type' => $ticket->payment_type,
                'order_date' => $ticket->created_at?->format('d M Y H:i'),
                'verified_at' => $ticket->scanned_at?->format('d M Y H:i'),
                'status_verifikasi' => (string) $ticket->konfirmasi === '1' ? 'Terverifikasi' : 'Belum Terverifikasi',
                'ticket_items' => $items->map(function ($item) {
                    return [
                        'jenis_tiket' => $item->kategori_harga,
                        'qty' => (int) $item->quantity,
                        'bundle_size' => max(1, (int) ($item->bundle_size ?? 1)),
                        'total_entries' => $item->totalTicketEntries(),
                    ];
                })->values()->all(),
                'total_qty' => (int) $items->sum('quantity'),
                'effective_total_qty' => (int) $items->sum(fn ($item) => $item->totalTicketEntries()),
                'seat_codes' => $seats->pluck('seat_code')->values()->all(),
                'seats' => $seats->map(fn ($seat) => [
                    'seat_code' => $seat->seat_code,
                    'section' => $seat->section,
                    'row_label' => $seat->row_label,
                    'seat_number' => (int) $seat->seat_number,
                ])->values()->all(),
            ],
        ], 200);
    }
}

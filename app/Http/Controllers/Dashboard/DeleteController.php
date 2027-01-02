<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Agreement;
use App\Models\Cart;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Harga;
use App\Models\Penarikan;
use App\Models\Slider;
use App\Models\Talent;
use App\Models\Term;
use App\Models\User;
use App\Models\Voucher;
use App\Services\SecureImageStorage;
use App\Services\Tickets\CartOwnershipService;
use App\Services\Tickets\TicketReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class DeleteController extends Controller
{
    public function __construct(private SecureImageStorage $images) {}

    public function deleteTalent($id)
    {
        $this->ensureAdmin();
        $talent = Talent::where('uid', $id)->firstOrFail();
        $talent->delete();

        return redirect()->back()->with('hapus', 'Talent Berhasil dihapus');
    }

    public function cancelListTransaksi(
        $uid,
        Request $request,
        TicketReservationService $reservationService,
        CartOwnershipService $ownershipService
    ) {
        $cart = $ownershipService->findOwnedCart($request, (string) $uid);

        if (! $cart) {
            abort(404);
        }

        try {
            if ($cart->isGuest()) {
                $tokenHash = $ownershipService->guestTokenHashForCart($request, $cart->uid);

                if ($tokenHash !== null
                    && filled($cart->guest_token_hash)
                    && hash_equals((string) $cart->guest_token_hash, $tokenHash)) {
                    $reservationService->cancelGuestReservation($cart->uid, $tokenHash);
                } elseif (Auth::check() && filled(Auth::user()->email)) {
                    $reservationService->cancelGuestReservationByEmail($cart->uid, (string) Auth::user()->email);
                } elseif (($verifiedLookupEmail = $ownershipService->verifiedOrderLookupEmail($request)) !== null) {
                    $reservationService->cancelGuestReservationByEmail($cart->uid, $verifiedLookupEmail);
                } else {
                    abort(404);
                }
            } else {
                if (! Auth::check()) {
                    abort(404);
                }

                $reservationService->cancelOwnedReservation($cart->uid, Auth::user()->uid);
            }
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect()->back()->with('error', collect($exception->errors())->flatten()->first());
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Transaksi berhasil dibatalkan.']);
        }

        return redirect()->back()->with('deleteList', 'Transaksi berhasil dibatalkan');
    }

    public function deleteSlide($uid)
    {
        $this->ensureAdmin();
        $slide = Slider::where('uid', $uid)->firstOrFail();
        $this->images->delete('slide', $slide->gambar);
        $slide->delete();

        return redirect()->back()->with('deleteSlide', 'Slide Berhasil Dihapus');
    }

    public function deleteEvent($uid)
    {
        $this->ensureAdmin();

        $coverToDelete = null;
        $talentImagesToDelete = [];

        try {
            DB::transaction(function () use ($uid, &$coverToDelete, &$talentImagesToDelete) {
                $event = Event::where('uid', $uid)->lockForUpdate()->first();

                if (! $event) {
                    return;
                }

                if (Agreement::query()
                    ->where('event_uid', $event->uid)
                    ->where('status', Agreement::STATUS_COMPLETED)
                    ->lockForUpdate()
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'event' => 'Event tidak dapat dihapus karena memiliki agreement yang sudah selesai.',
                    ]);
                }

                $coverToDelete = $event->cover;
                $event->delete();

                $talent = Talent::where('uid', $event->uid)->lockForUpdate()->get();
                foreach ($talent as $talentItem) {
                    $talentImagesToDelete[] = $talentItem->gambar;
                    $talentItem->delete();
                }

                $harga = Harga::where('uid', $event->uid)->lockForUpdate()->get();
                foreach ($harga as $hargaItem) {
                    $hargaItem->delete();
                }
            }, 3);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->errors()['event'][0] ?? 'Event tidak dapat dihapus.');
        }

        if ($coverToDelete) {
            $this->images->delete('cover', $coverToDelete);
        }

        foreach ($talentImagesToDelete as $talentImage) {
            $this->images->delete('talent', $talentImage);
        }

        return redirect()->back()->with('deleteEvent', 'Event Berhasil Dihapus');
    }

    public function deleteHarga($uid)
    {
        $this->ensureAdmin();
        $harga = Harga::where('id', $uid)->firstOrFail();

        $hasBlockingCarts = $harga->hargaCarts()
            ->whereHas('cart', function ($query) {
                $query->whereIn('status', [
                    Cart::STATUS_SUCCESS,
                    Cart::STATUS_PENDING,
                    Cart::STATUS_RESERVED,
                    Cart::STATUS_PAYMENT_REVIEW,
                    Cart::STATUS_UNPAID,
                ]);
            })
            ->exists();

        if ($hasBlockingCarts) {
            return redirect()->back()->with('error', 'Tiket tidak dapat dihapus karena masih memiliki transaksi atau reservasi aktif.');
        }

        $harga->delete();

        return redirect()->back()->with('deleteHarga', 'Harga Berhasil Dihapus');
    }

    public function deleteTerm($uid)
    {
        $this->ensureAdmin();
        $term = Term::where('uid', $uid)->firstOrFail();
        $term->delete();

        return redirect()->back()->with('deleteTerm', 'Term Berhasil Dihapus');
    }

    public function deleteUser($uid)
    {
        $this->ensureAdmin();
        $user = User::where('uid', $uid)->firstOrFail();

        if ($user->id === Auth::id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->role === 'penyewa' && Event::where('user_uid', $user->uid)->exists()) {
            return redirect()->back()->with('error', 'Penyewa tidak dapat dihapus karena masih memiliki event.');
        }

        if (Schema::hasTable('personal_access_tokens')) {
            $user->tokens()->delete();
        }
        $this->images->delete('user', $user->gambar);
        $user->delete();

        return redirect()->back()->with('deleteUser', 'User Berhasil Dihapus');
    }

    public function deleteVoucher($uid)
    {
        $this->ensureAdmin();
        $voucher = Voucher::where('uid', $uid)->firstOrFail();
        $voucher->delete();

        return redirect()->back()->with('deleteVoucher', 'Voucher Berhasil Dihapus');
    }

    public function deletePenarikan($uid)
    {
        $this->ensureAdmin();
        $penarikan = Penarikan::where('uid', $uid)->firstOrFail();

        if (strtoupper((string) $penarikan->status) !== Penarikan::STATUS_PENDING) {
            return redirect()->back()->with('error', 'Hanya penarikan berstatus pending yang dapat dihapus.');
        }

        $penarikan->delete();

        return redirect()->back()->with('delete', 'Data berhasil dihapus');
    }

    public function deleteContact($id)
    {
        $this->ensureAdmin();
        $contact = Contact::where('id', $id)->firstOrFail();
        $this->images->delete('sosmed', $contact->icon);
        $contact->delete();

        return redirect()->back()->with('delete', 'Data berhasil dihapus');
    }

    private function ensureAdmin(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }
}

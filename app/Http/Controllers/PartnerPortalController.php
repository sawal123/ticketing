<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartnerPortalController extends Controller
{
    public function show(Request $request, string $token)
    {
        $partner = Partner::query()
            ->where('access_token', $token)
            ->with('event')
            ->firstOrFail();

        $cartsQuery = Cart::query()
            ->where('partner_uid', $partner->uid)
            ->where('status', Cart::STATUS_SUCCESS);

        $totalTransactions = (clone $cartsQuery)->count();
        $totalOmzet = (int) (clone $cartsQuery)->sum('gross_amount');
        $totalCommission = (int) (clone $cartsQuery)->sum('partner_commission_amount');
        $paidCommission = (int) (clone $cartsQuery)->where('partner_commission_settled', true)->sum('partner_commission_amount');
        $unpaidCommission = (int) (clone $cartsQuery)->where(function ($q) {
            $q->where('partner_commission_settled', false)
                ->orWhereNull('partner_commission_settled');
        })->sum('partner_commission_amount');

        $totalTicketsSold = (int) DB::table('harga_carts')
            ->join('carts', 'harga_carts.uid', '=', 'carts.uid')
            ->where('carts.partner_uid', $partner->uid)
            ->where('carts.status', Cart::STATUS_SUCCESS)
            ->whereNull('carts.deleted_at')
            ->whereNull('harga_carts.deleted_at')
            ->sum('harga_carts.quantity');

        $transactions = Cart::query()
            ->with(['event', 'hargaCarts'])
            ->where('partner_uid', $partner->uid)
            ->where('status', Cart::STATUS_SUCCESS)
            ->latest('paid_at')
            ->latest('created_at')
            ->paginate(25);

        return view('partner.portal', [
            'partner' => $partner,
            'event' => $partner->event,
            'referralUrl' => $partner->referralUrl(),
            'stats' => [
                'total_transactions' => $totalTransactions,
                'total_tickets' => $totalTicketsSold,
                'total_omzet' => $totalOmzet,
                'total_commission' => $totalCommission,
                'paid_commission' => $paidCommission,
                'unpaid_commission' => $unpaidCommission,
            ],
            'transactions' => $transactions,
        ]);
    }
}

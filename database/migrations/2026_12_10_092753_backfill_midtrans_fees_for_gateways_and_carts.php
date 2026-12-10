<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            ! Schema::hasTable('payment_gateways')
            || ! Schema::hasColumn('payment_gateways', 'midtrans_fee_fixed')
            || ! Schema::hasColumn('payment_gateways', 'midtrans_fee_percent')
        ) {
            return;
        }

        // 1. Update tarif biaya Midtrans resmi untuk QRIS, GoPay, BRI VA, dan BNI VA
        $gatewayRates = [
            ['codes' => ['other_qris', 'qris'], 'keywords' => ['qris'], 'fixed' => 0, 'percent' => 0.7],
            ['codes' => ['gopay'], 'keywords' => ['gopay'], 'fixed' => 0, 'percent' => 2],
            ['codes' => ['bri_va'], 'keywords' => ['bri'], 'fixed' => 4000, 'percent' => 0],
            ['codes' => ['bni_va'], 'keywords' => ['bni'], 'fixed' => 4000, 'percent' => 0],
        ];

        $gateways = DB::table('payment_gateways')->get();
        foreach ($gateways as $gateway) {
            $code = strtolower(trim((string) ($gateway->midtrans_code ?? '')));
            $slug = strtolower(trim((string) ($gateway->slug ?? '')));
            $name = strtolower(trim((string) ($gateway->payment ?? '')));

            foreach ($gatewayRates as $rate) {
                $matchedCode = $code !== '' && in_array($code, $rate['codes'], true);
                $matchedKeyword = false;
                foreach ($rate['keywords'] as $kw) {
                    if (str_contains($slug, $kw) || str_contains($name, $kw)) {
                        $matchedKeyword = true;
                        break;
                    }
                }

                if ($matchedCode || $matchedKeyword) {
                    DB::table('payment_gateways')
                        ->where('id', $gateway->id)
                        ->update([
                            'midtrans_fee_fixed' => $rate['fixed'],
                            'midtrans_fee_percent' => $rate['percent'],
                        ]);
                    break;
                }
            }
        }

        // 2. Backfill midtrans_fee_amount pada transaksi lama (non-cash)
        if (! Schema::hasTable('carts') || ! Schema::hasColumn('carts', 'midtrans_fee_amount')) {
            return;
        }

        $refreshedGateways = DB::table('payment_gateways')->get();
        $gatewayById = $refreshedGateways->keyBy('id');
        $hasGatewayIdCol = Schema::hasColumn('carts', 'payment_gateway_id');
        $hasGrossAmountCol = Schema::hasColumn('carts', 'gross_amount');
        $hasPajakCol = Schema::hasColumn('carts', 'pajak');
        $hasInternetFeeCol = Schema::hasColumn('carts', 'internet_fee');

        $resolveGateway = static function (object $cart) use ($gatewayById, $refreshedGateways, $hasGatewayIdCol): ?object {
            if ($hasGatewayIdCol && ! empty($cart->payment_gateway_id) && $gatewayById->has($cart->payment_gateway_id)) {
                return $gatewayById->get($cart->payment_gateway_id);
            }

            $type = strtolower(trim((string) ($cart->payment_type ?? '')));
            if ($type === '' || $type === 'cash') {
                return null;
            }

            foreach ($refreshedGateways as $gw) {
                $slug = strtolower(trim((string) ($gw->slug ?? '')));
                $code = strtolower(trim((string) ($gw->midtrans_code ?? '')));
                $name = strtolower(trim((string) ($gw->payment ?? '')));

                if ($type === $slug || $type === $code || $type === $name) {
                    return $gw;
                }
            }

            foreach ($refreshedGateways as $gw) {
                $slug = strtolower(trim((string) ($gw->slug ?? '')));
                $code = strtolower(trim((string) ($gw->midtrans_code ?? '')));
                $name = strtolower(trim((string) ($gw->payment ?? '')));

                if (($slug !== '' && str_contains($type, $slug))
                    || ($code !== '' && str_contains($type, $code))
                    || ($name !== '' && str_contains($type, $name))
                    || ($slug !== '' && str_contains($slug, $type))) {
                    return $gw;
                }
            }

            return null;
        };

        $selectCols = ['id', 'uid', 'payment_type', 'midtrans_fee_amount'];
        if ($hasGatewayIdCol) {
            $selectCols[] = 'payment_gateway_id';
        }
        if ($hasGrossAmountCol) {
            $selectCols[] = 'gross_amount';
        }
        if ($hasPajakCol) {
            $selectCols[] = 'pajak';
        }
        if ($hasInternetFeeCol) {
            $selectCols[] = 'internet_fee';
        }

        DB::table('carts')
            ->select($selectCols)
            ->whereNotNull('payment_type')
            ->whereRaw("LOWER(TRIM(payment_type)) != ''")
            ->whereRaw("LOWER(TRIM(payment_type)) != 'cash'")
            ->where(function ($q) {
                $q->whereNull('midtrans_fee_amount')
                    ->orWhere('midtrans_fee_amount', 0);
            })
            ->orderBy('id')
            ->chunkById(200, function ($carts) use ($resolveGateway, $hasGrossAmountCol, $hasPajakCol, $hasInternetFeeCol) {
                $cartUids = $carts->pluck('uid')->filter()->values()->all();
                $lineTotals = [];

                if ($cartUids !== [] && Schema::hasTable('harga_carts')) {
                    $rows = DB::table('harga_carts')
                        ->whereIn('uid', $cartUids)
                        ->selectRaw('uid, COALESCE(SUM((COALESCE(harga_ticket, 0) * COALESCE(quantity, 0)) - COALESCE(disc, 0)), 0) as line_total')
                        ->groupBy('uid')
                        ->get();

                    foreach ($rows as $r) {
                        $lineTotals[$r->uid] = max(0, (int) $r->line_total);
                    }
                }

                foreach ($carts as $cart) {
                    $gateway = $resolveGateway($cart);
                    if (! $gateway) {
                        continue;
                    }

                    $grossAmount = ($hasGrossAmountCol && $cart->gross_amount !== null && (int) $cart->gross_amount > 0)
                        ? (int) $cart->gross_amount
                        : max(
                            0,
                            ($lineTotals[$cart->uid] ?? 0)
                            + ($hasPajakCol ? (int) ($cart->pajak ?? 0) : 0)
                            + ($hasInternetFeeCol ? (int) ($cart->internet_fee ?? 0) : 0)
                        );

                    $fixed = (float) ($gateway->midtrans_fee_fixed ?? 0);
                    $percent = (float) ($gateway->midtrans_fee_percent ?? 0);
                    $midtransFee = max(0, (int) round($fixed + (($percent / 100) * $grossAmount)));

                    if ($midtransFee > 0) {
                        DB::table('carts')
                            ->where('id', $cart->id)
                            ->update(['midtrans_fee_amount' => $midtransFee]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Data backfill migration: intentionally left as no-op to preserve historical snapshots.
    }
};

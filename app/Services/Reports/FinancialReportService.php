<?php

namespace App\Services\Reports;

use App\Models\Cart;
use App\Models\Event;
use App\Models\Penarikan;
use App\Services\Withdrawals\WithdrawalBalanceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FinancialReportService
{
    public function __construct(
        private FinancialSnapshotService $snapshots,
        private WithdrawalBalanceService $balances,
    ) {}

    public function organizerFinancialSheets(string $ownerUid): array
    {
        $events = Event::query()
            ->where('user_uid', $ownerUid)
            ->orderByDesc('created_at')
            ->get();

        $paidCarts = Cart::query()
            ->with(['hargaCarts', 'event'])
            ->join('events', 'events.uid', '=', 'carts.event_uid')
            ->where('events.user_uid', $ownerUid)
            ->where('carts.status', Cart::STATUS_SUCCESS)
            ->select('carts.*')
            ->get()
            ->unique('uid')
            ->values();

        $withdrawals = Penarikan::query()
            ->where('uid_user', $ownerUid)
            ->orderByDesc('created_at')
            ->get();

        $grossEarnings = $this->balances->grossEarningsFor($ownerUid);
        $availableSaldo = $this->balances->availableBalanceFor($ownerUid);
        $pendingWithdrawals = $this->balances->deductedWithdrawalsFor($ownerUid, ['PENDING', 'PROCESSING']);
        $successWithdrawals = $this->balances->deductedWithdrawalsFor($ownerUid, ['SUCCESS']);
        $totals = $this->snapshots->collectionTotals($paidCarts);
        $partnerCommissionTotal = (int) $paidCarts->sum(fn (Cart $cart) => (int) ($cart->partner_commission_amount ?? 0));
        $cashFeeTotal = (int) $paidCarts
            ->filter(fn (Cart $cart) => strtolower((string) $cart->payment_type) === 'cash')
            ->sum(fn (Cart $cart) => (int) ($cart->cash_fee_amount ?? 0));

        $eventBreakdownRows = $events->map(function (Event $event) use ($paidCarts) {
            $eventCarts = $paidCarts->where('event_uid', $event->uid)->values();
            $eventTotals = $this->snapshots->collectionTotals($eventCarts);
            $eventCommission = (int) $eventCarts->sum(fn (Cart $cart) => (int) ($cart->partner_commission_amount ?? 0));
            $eventInternetFee = (int) $eventCarts->sum(fn (Cart $cart) => (int) ($cart->internet_fee ?? 0));

            return [
                $event->event,
                $eventCarts->count(),
                (int) $eventTotals['total_quantity'],
                (int) $eventTotals['online_revenue'],
                (int) $eventTotals['cash_revenue'],
                (int) $eventTotals['discount_total'],
                (int) $eventTotals['tax_total'],
                $eventInternetFee,
                $eventCommission,
                (int) $eventTotals['owner_revenue'],
            ];
        })->all();

        $withdrawalRows = $withdrawals->map(function (Penarikan $penarikan) {
            return [
                $penarikan->created_at?->format('Y-m-d H:i:s') ?? '-',
                (int) $penarikan->amount,
                strtoupper((string) $penarikan->status),
                $penarikan->bank_name ?: '-',
                $penarikan->bank_account_number ?: '-',
                $penarikan->bank_account_name ?: '-',
                $penarikan->approved_at?->format('Y-m-d H:i:s') ?? '-',
                $penarikan->note ?: '-',
            ];
        })->all();

        return [
            [
                'name' => 'Ringkasan Keuangan EO',
                'headers' => ['Komponen Keuangan', 'Nominal / Jumlah'],
                'rows' => [
                    ['Total Tiket Terjual (Lunas)', (int) $totals['total_quantity']],
                    ['Omzet Penjualan Online (Masuk Saldo)', $grossEarnings],
                    ['Omzet Penjualan Cash POS', (int) $totals['cash_revenue']],
                    ['Total Diskon Voucher', (int) $totals['discount_total']],
                    ['Total Pajak Snapshot', (int) $totals['tax_total']],
                    ['Total Komisi Partner Tercatat', $partnerCommissionTotal],
                    ['Total Fee Cash POS Tercatat', $cashFeeTotal],
                    ['Total Penarikan Disetujui (SUCCESS)', $successWithdrawals],
                    ['Total Penarikan Pending / Processing', $pendingWithdrawals],
                    ['Sisa Saldo Dapat Ditarik', $availableSaldo],
                ],
                'footer' => [],
            ],
            [
                'name' => 'Rekap Per Event',
                'headers' => [
                    'Event',
                    'Transaksi Lunas',
                    'Tiket Terjual',
                    'Omzet Online',
                    'Omzet Cash',
                    'Diskon',
                    'Pajak Snapshot',
                    'Biaya Layanan Pembeli',
                    'Komisi Partner',
                    'Total Omzet EO',
                ],
                'rows' => $eventBreakdownRows,
                'footer' => [
                    [
                        'TOTAL',
                        $paidCarts->count(),
                        (int) $totals['total_quantity'],
                        (int) $totals['online_revenue'],
                        (int) $totals['cash_revenue'],
                        (int) $totals['discount_total'],
                        (int) $totals['tax_total'],
                        (int) $paidCarts->sum(fn (Cart $cart) => (int) ($cart->internet_fee ?? 0)),
                        $partnerCommissionTotal,
                        (int) $totals['owner_revenue'],
                    ],
                ],
            ],
            [
                'name' => 'Riwayat Penarikan',
                'headers' => ['Tanggal Pengajuan', 'Nominal', 'Status', 'Bank', 'No Rekening', 'Atas Nama', 'Tanggal Disetujui', 'Catatan'],
                'rows' => $withdrawalRows,
                'footer' => [],
            ],
        ];
    }

    public function adminTransactionSheets(Builder $query): array
    {
        $carts = (clone $query)->with(['event.user', 'users', 'cashBuyer', 'hargaCarts'])->get();

        $detailRows = [];
        $statusCounts = [];
        $successCarts = collect();
        $internetFeeTotal = 0;
        $midtransFeeTotal = 0;
        $partnerCommissionTotal = 0;
        $grossTotalAllSuccess = 0;

        foreach ($carts as $cart) {
            /** @var Cart $cart */
            $statusUpper = strtoupper((string) ($cart->status ?? 'UNKNOWN'));
            $statusCounts[$statusUpper] = ($statusCounts[$statusUpper] ?? 0) + 1;

            $lines = $cart->hargaCarts;
            $qty = (int) $lines->sum('quantity');
            $ticketSubtotal = (int) $lines->sum(fn ($item) => (int) $item->quantity * (int) $item->harga_ticket);
            $discount = (int) $lines->sum(fn ($item) => (int) ($item->disc ?? 0));
            $tax = $this->snapshots->taxSnapshotForCart($cart);
            $ownerRevenue = $this->snapshots->ownerRevenueForCart($cart);
            $internetFee = (int) ($cart->internet_fee ?? 0);
            $partnerCommission = (int) ($cart->partner_commission_amount ?? 0);
            $grossAmount = (int) ($cart->gross_amount ?? ($ownerRevenue + $internetFee));

            if ($statusUpper === Cart::STATUS_SUCCESS) {
                $successCarts->push($cart);
                $internetFeeTotal += $internetFee;
                $midtransFeeTotal += (int) ($cart->midtrans_fee_amount ?? 0);
                $partnerCommissionTotal += $partnerCommission;
                $grossTotalAllSuccess += $grossAmount;
            }

            $detailRows[] = [
                $cart->created_at?->format('Y-m-d H:i:s') ?? '-',
                $cart->invoice ?: '-',
                $cart->event?->event ?? '-',
                $cart->event?->user?->name ?? '-',
                $cart->buyerName(),
                $cart->buyerEmail() ?? '-',
                $cart->isGuest() ? 'Guest' : 'Member',
                strtoupper((string) ($cart->payment_type ?: '-')),
                $qty,
                $ticketSubtotal,
                $discount,
                $tax,
                $internetFee,
                $partnerCommission,
                $grossAmount,
                $ownerRevenue,
                $statusUpper,
                (filled($cart->scanned_at) || (string) $cart->konfirmasi === '1') ? 'Hadir / Scan' : 'Belum Scan',
            ];
        }

        $successTotals = $this->snapshots->collectionTotals($successCarts);

        $summaryRows = [
            ['Total Transaksi Terfilter', $carts->count()],
            ['Transaksi Lunas (SUCCESS)', $successCarts->count()],
            ['Total Tiket Lunas', (int) $successTotals['total_quantity']],
            ['Gross Dibayar Pembeli (SUCCESS)', $grossTotalAllSuccess],
            ['Total Pendapatan EO (SUCCESS)', (int) $successTotals['owner_revenue']],
            ['  - Omzet Online EO', (int) $successTotals['online_revenue']],
            ['  - Omzet Cash POS EO', (int) $successTotals['cash_revenue']],
            ['Total Pajak Snapshot (SUCCESS)', (int) $successTotals['tax_total']],
            ['Total Diskon Voucher (SUCCESS)', (int) $successTotals['discount_total']],
            ['Total Biaya Layanan / Internet Fee (SUCCESS)', $internetFeeTotal],
            ['Estimasi Biaya Midtrans Tercatat (SUCCESS)', $midtransFeeTotal],
            ['Estimasi Margin Biaya Layanan', max(0, $internetFeeTotal - $midtransFeeTotal)],
            ['Total Komisi Partner (SUCCESS)', $partnerCommissionTotal],
        ];

        foreach ($statusCounts as $statusLabel => $count) {
            $summaryRows[] = ["Jumlah Status {$statusLabel}", $count];
        }

        return [
            [
                'name' => 'Daftar Transaksi',
                'headers' => [
                    'Tanggal',
                    'Invoice',
                    'Event',
                    'Penyelenggara',
                    'Nama Pembeli',
                    'Email Pembeli',
                    'Tipe',
                    'Metode Bayar',
                    'Qty',
                    'Subtotal Tiket',
                    'Diskon',
                    'Pajak',
                    'Biaya Layanan',
                    'Komisi Partner',
                    'Total Gross',
                    'Pendapatan EO',
                    'Status',
                    'Kehadiran',
                ],
                'rows' => $detailRows,
                'footer' => [
                    [
                        '',
                        'TOTAL SUCCESS',
                        '',
                        '',
                        '',
                        '',
                        '',
                        '',
                        (int) $successTotals['total_quantity'],
                        (int) $successTotals['ticket_total'],
                        (int) $successTotals['discount_total'],
                        (int) $successTotals['tax_total'],
                        $internetFeeTotal,
                        $partnerCommissionTotal,
                        $grossTotalAllSuccess,
                        (int) $successTotals['owner_revenue'],
                        '',
                        '',
                    ],
                ],
            ],
            [
                'name' => 'Rekap Keuangan Admin',
                'headers' => ['Indikator Rekap', 'Nilai / Nominal'],
                'rows' => $summaryRows,
                'footer' => [],
            ],
        ];
    }

    public function adminWithdrawalSheets(Builder $query): array
    {
        $withdrawals = (clone $query)->with('user')->get();

        $rows = [];
        $totalsByStatus = [
            Penarikan::STATUS_PENDING => 0,
            Penarikan::STATUS_PROCESSING => 0,
            Penarikan::STATUS_SUCCESS => 0,
            'OTHER' => 0,
        ];

        foreach ($withdrawals as $penarikan) {
            /** @var Penarikan $penarikan */
            $status = strtoupper((string) $penarikan->status);
            if (array_key_exists($status, $totalsByStatus)) {
                $totalsByStatus[$status] += (int) $penarikan->amount;
            } else {
                $totalsByStatus['OTHER'] += (int) $penarikan->amount;
            }

            $rows[] = [
                $penarikan->created_at?->format('Y-m-d H:i:s') ?? '-',
                $penarikan->user?->name ?? '-',
                $penarikan->user?->email ?? '-',
                (int) $penarikan->amount,
                $status,
                $penarikan->bank_name ?: '-',
                $penarikan->bank_account_number ?: '-',
                $penarikan->bank_account_name ?: '-',
                $penarikan->processing_at?->format('Y-m-d H:i:s') ?? '-',
                $penarikan->approved_at?->format('Y-m-d H:i:s') ?? '-',
                $penarikan->note ?: '-',
            ];
        }

        return [
            [
                'name' => 'Data Penarikan',
                'headers' => [
                    'Tanggal Pengajuan',
                    'Penyelenggara',
                    'Email',
                    'Nominal',
                    'Status',
                    'Bank Tujuan',
                    'No Rekening',
                    'Nama Pemilik Rekening',
                    'Tanggal Diproses',
                    'Tanggal Disetujui',
                    'Catatan',
                ],
                'rows' => $rows,
                'footer' => [],
            ],
            [
                'name' => 'Rekap Penarikan Admin',
                'headers' => ['Status Penarikan', 'Total Nominal'],
                'rows' => [
                    ['PENDING', $totalsByStatus[Penarikan::STATUS_PENDING]],
                    ['PROCESSING', $totalsByStatus[Penarikan::STATUS_PROCESSING]],
                    ['SUCCESS', $totalsByStatus[Penarikan::STATUS_SUCCESS]],
                    ['LAINNYA (Ditolak/Batal)', $totalsByStatus['OTHER']],
                    ['TOTAL TERFILTER', array_sum($totalsByStatus)],
                ],
                'footer' => [],
            ],
        ];
    }

    public function organizerEventTransactionSheets(Event $event, Collection $rows, array $exportTotals): array
    {
        $detailRows = [];
        $seenCartTaxes = [];

        foreach ($rows as $row) {
            $lineTotal = ((int) $row->quantity * (int) $row->harga_ticket) - (int) ($row->disc ?? 0);
            $taxSnapshot = isset($seenCartTaxes[$row->cart_uid]) ? 0 : (int) ($row->tax_snapshot ?? 0);
            $seenCartTaxes[$row->cart_uid] = true;
            $scannedAt = filled($row->scanned_at) ? Carbon::parse($row->scanned_at) : null;
            $isVerified = $scannedAt !== null || (string) $row->konfirmasi === '1';

            $detailRows[] = [
                (string) $row->created_at,
                (string) $row->invoice,
                (string) $row->buyer_name,
                (string) $row->buyer_email,
                (string) $row->kategori_harga,
                (int) $row->quantity,
                (int) $row->harga_ticket,
                (int) ($row->disc ?? 0),
                $taxSnapshot,
                $lineTotal + $taxSnapshot,
                $row->konfirmasi == '1' ? 'Hadir' : 'Belum Hadir',
                $isVerified ? 'Terverifikasi' : 'Belum Diverifikasi',
                $scannedAt ? $scannedAt->format('d M Y') : 'Tidak tersedia',
                $scannedAt ? $scannedAt->format('H:i:s') : 'Tidak tersedia',
            ];
        }

        return [
            [
                'name' => 'Transaksi Event',
                'headers' => [
                    'Tanggal',
                    'Invoice',
                    'Nama Pembeli',
                    'Email',
                    'Kategori Tiket',
                    'Qty',
                    'Harga Satuan',
                    'Diskon',
                    'Pajak Snapshot',
                    'Total Item Snapshot',
                    'Status Kehadiran',
                    'Status Verifikasi',
                    'Tanggal Verifikasi',
                    'Waktu Verifikasi',
                ],
                'rows' => $detailRows,
                'footer' => [
                    ['', '', '', '', '', '', '', '', 'OMZET ONLINE', (int) ($exportTotals['online_revenue'] ?? 0), '', '', '', ''],
                    ['', '', '', '', '', '', '', '', 'OMZET CASH', (int) ($exportTotals['cash_revenue'] ?? 0), '', '', '', ''],
                    ['', '', '', '', '', '', '', '', 'TOTAL PAJAK', (int) ($exportTotals['tax_total'] ?? 0), '', '', '', ''],
                    ['', '', '', '', '', '', '', '', 'TOTAL OMZET EO', (int) ($exportTotals['owner_revenue'] ?? 0), '', '', '', ''],
                ],
            ],
            [
                'name' => 'Rekap Keuangan Event',
                'headers' => ['Komponen', 'Nilai'],
                'rows' => [
                    ['Event', $event->event],
                    ['Total Tiket', (int) ($exportTotals['total_quantity'] ?? 0)],
                    ['Subtotal Tiket', (int) ($exportTotals['ticket_total'] ?? 0)],
                    ['Total Diskon', (int) ($exportTotals['discount_total'] ?? 0)],
                    ['Total Pajak Snapshot', (int) ($exportTotals['tax_total'] ?? 0)],
                    ['Omzet Online', (int) ($exportTotals['online_revenue'] ?? 0)],
                    ['Omzet Cash POS', (int) ($exportTotals['cash_revenue'] ?? 0)],
                    ['Total Pendapatan EO', (int) ($exportTotals['owner_revenue'] ?? 0)],
                ],
                'footer' => [],
            ],
        ];
    }
}

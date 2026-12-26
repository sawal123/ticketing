<?php

namespace App\Services\Ai;

use App\Models\Agreement;
use App\Models\Bank;
use App\Models\Cart;
use App\Models\Event;
use App\Models\EventSeat;
use App\Models\Harga;
use App\Models\Partner;
use App\Models\Penarikan;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Reports\FinancialSnapshotService;
use App\Services\Withdrawals\WithdrawalBalanceService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class TenantAiContextService
{
    public function __construct(
        private WithdrawalBalanceService $balanceService,
        private FinancialSnapshotService $financialSnapshot,
    ) {}

    public function buildSystemInstruction(User $tenant, string $question = ''): string
    {
        if ($tenant->role !== 'penyewa') {
            throw new InvalidArgumentException('Konteks AI hanya tersedia untuk role penyewa.');
        }

        $snapshot = $this->buildTenantSnapshot($tenant, $question);
        $encodedSnapshot = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        return implode("\n\n", [
            'Anda adalah "Tanya Agent", asisten AI resmi khusus Event Organizer (Penyewa) pada platform Gotik Ticketing Dashboard.',
            $this->roleAndGuardrailsPrompt($tenant),
            $this->dashboardKnowledgePrompt(),
            "DATA AKUN & OPERASIONAL REAL-TIME PENYEWA INI (SUMBER OTORITATIF DARI DATABASE GOTIK):\n".$encodedSnapshot,
        ]);
    }

    public function buildTenantSnapshot(User $tenant, string $question = ''): array
    {
        if ($tenant->role !== 'penyewa') {
            throw new InvalidArgumentException('Snapshot AI hanya tersedia untuk role penyewa.');
        }

        $ownerUid = (string) $tenant->uid;
        $events = Event::query()
            ->where('user_uid', $ownerUid)
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $eventUids = $events->pluck('uid')->filter()->values();
        $eventNamesByUid = $events->pluck('event', 'uid');

        $hargasByEvent = $eventUids->isEmpty()
            ? collect()
            : Harga::query()
                ->whereIn('uid', $eventUids)
                ->orderBy('id')
                ->get()
                ->groupBy('uid');

        $agreementsByEvent = $this->loadAgreements($ownerUid, $eventUids);
        $seatSummaryByEvent = $this->loadSeatMapSummary($eventUids);
        $txSummaryByEvent = $this->loadEventTransactionSummary($eventUids);

        $eventSummaries = $events->map(function (Event $event) use ($hargasByEvent, $agreementsByEvent, $seatSummaryByEvent, $txSummaryByEvent) {
            $tickets = ($hargasByEvent->get($event->uid) ?? collect())->map(function (Harga $harga) {
                $tier = $harga->activePricingTier();

                return [
                    'kategori' => $harga->kategori,
                    'status' => $harga->status,
                    'harga_normal_rp' => (int) $harga->harga,
                    'harga_efektif_rp' => $harga->effectivePrice(),
                    'skema_aktif' => $tier,
                    'stok_tersisa' => (int) $harga->qty,
                    'terjual' => (int) $harga->sold_qty,
                    'direservasi' => (int) $harga->reserved_qty,
                    'max_per_order' => (int) ($harga->max_order_qty ?? Harga::DEFAULT_MAX_ORDER_QTY),
                    'is_bundle' => (bool) ($harga->is_bundle ?? false),
                    'bundle_size' => (bool) ($harga->is_bundle ?? false) ? (int) ($harga->bundle_size ?? 1) : null,
                ];
            })->values()->all();

            $agreements = ($agreementsByEvent->get($event->uid) ?? collect())->map(fn (Agreement $a) => [
                'uid' => $a->uid,
                'jenis' => $a->type,
                'versi' => (int) $a->version,
                'nomor_dokumen' => $a->document_number,
                'status_mou' => $a->status,
                'status_review_signed' => $a->signed_review_status,
                'alasan_penolakan_signed' => $a->signed_rejection_reason,
                'punya_unsigned_pdf' => ! empty($a->unsigned_pdf_path),
                'punya_signed_pdf' => ! empty($a->signed_pdf_path),
                'ditandatangani_pada' => optional($a->signed_at)?->toDateTimeString(),
                'selesai_pada' => optional($a->completed_at)?->toDateTimeString(),
            ])->values()->all();

            return [
                'uid' => $event->uid,
                'nama_event' => $event->event,
                'status' => $event->status,
                'konfirmasi_admin' => (string) $event->konfirmasi === '1' ? 'disetujui' : 'menunggu/belum',
                'tanggal_mulai' => $event->tanggal,
                'tanggal_selesai' => $event->event_end,
                'venue' => $event->venue_name ?: $event->alamat,
                'kota' => $event->venue_city,
                'mode_pendaftaran' => $event->registration_mode ?? Event::REGISTRATION_MODE_TICKETING,
                'denah_kursi_aktif' => (bool) ($event->seat_map_enabled ?? false),
                'ringkasan_kursi' => $seatSummaryByEvent->get($event->uid, []),
                'mou_tier' => $event->mou_tier ?? Event::MOU_TIER_FULL,
                'lite_agreement_disetujui_pada' => optional($event->lite_agreement_accepted_at)?->toDateTimeString(),
                'mode_fee_tunai' => $event->cash_fee_mode ?? Event::CASH_FEE_MODE_GLOBAL,
                'link_halaman' => [
                    'umum' => "/dashboard/event/{$event->uid}?activeTab=umum",
                    'manajemen_tiket' => "/dashboard/event/{$event->uid}?activeTab=tiket",
                    'denah_kursi' => "/dashboard/event/{$event->uid}?activeTab=seat-map",
                    'mou' => "/dashboard/event/{$event->uid}?activeTab=mou",
                    'transaksi' => "/dashboard/event/{$event->uid}?activeTab=transaksi",
                ],
                'tiket' => $tickets,
                'mou_agreements' => $agreements,
                'ringkasan_transaksi' => $txSummaryByEvent->get($event->uid, [
                    'sukses' => 0,
                    'pending_atau_reserved' => 0,
                    'expired_atau_batal' => 0,
                    'tunai_sukses' => 0,
                    'non_tunai_sukses' => 0,
                    'pendapatan_owner_sukses_rp' => 0,
                    'total_cash_fee_rp' => 0,
                ]),
            ];
        })->values()->all();

        $recentTransactions = $this->loadRecentTransactions($ownerUid, $eventNamesByUid, 12);
        $matchedTransactions = $this->searchTenantTransactions($ownerUid, $eventNamesByUid, $question);

        $grossEarnings = $this->balanceService->grossEarningsFor($ownerUid);
        $availableBalance = $this->balanceService->availableBalanceFor($ownerUid);
        $pendingWithdrawals = $this->balanceService->deductedWithdrawalsFor($ownerUid, ['PENDING', 'PROCESSING']);
        $successWithdrawals = $this->balanceService->deductedWithdrawalsFor($ownerUid, ['SUCCESS']);

        $bankAccounts = Bank::query()
            ->where('uid_user', $ownerUid)
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->map(fn (Bank $bank) => [
                'bank' => $bank->bank,
                'atas_nama' => $bank->nama,
                'nomor_rekening_tersamar' => $this->maskAccountNumber((string) $bank->norek),
            ])
            ->values()
            ->all();

        $recentWithdrawals = Penarikan::query()
            ->where('uid_user', $ownerUid)
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (Penarikan $p) => [
                'uid' => $p->uid,
                'nominal_rp' => (int) $p->amount,
                'status' => $p->status,
                'bank' => $p->bank_name,
                'catatan' => $p->note,
                'dibuat_pada' => optional($p->created_at)?->toDateTimeString(),
                'disetujui_pada' => optional($p->approved_at)?->toDateTimeString(),
            ])
            ->values()
            ->all();

        $vouchers = Voucher::query()
            ->where('user_uid', $ownerUid)
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (Voucher $v) => [
                'kode' => $v->code,
                'event' => $eventNamesByUid->get($v->event_uid, $v->event_uid),
                'unit' => $v->unit,
                'nominal' => (int) $v->nominal,
                'min_beli_rp' => (int) $v->min_beli,
                'digunakan' => (int) $v->digunakan,
                'limit' => (int) $v->limit,
                'status' => $v->status,
                'berlaku_tiket_promo' => (bool) ($v->allow_promo_tickets ?? false),
            ])
            ->values()
            ->all();

        $partners = Partner::query()
            ->where('user_uid', $ownerUid)
            ->orderByDesc('id')
            ->limit(10)
            ->get(['name', 'event_uid', 'status', 'discount_type', 'discount_value', 'commission_type', 'commission_value'])
            ->map(fn (Partner $p) => [
                'nama' => $p->name,
                'event' => $eventNamesByUid->get($p->event_uid, $p->event_uid),
                'status' => $p->status,
                'diskon' => $p->discount_value.' ('.$p->discount_type.')',
                'komisi' => $p->commission_value.' ('.$p->commission_type.')',
            ])
            ->values()
            ->all();

        $staffMembers = User::query()
            ->where('parent_uid', $ownerUid)
            ->where('role', 'staff')
            ->orderBy('name')
            ->limit(15)
            ->get(['name'])
            ->map(fn (User $s) => [
                'nama' => $s->name,
                'status' => 'aktif',
            ])
            ->values()
            ->all();

        return [
            'waktu_server_wib' => now('Asia/Jakarta')->toDateTimeString(),
            'profil_penyewa' => [
                'nama' => $tenant->name,
                'uid' => $ownerUid,
                'role' => $tenant->role,
                'total_event' => Event::where('user_uid', $ownerUid)->count(),
                'total_staff' => User::where('parent_uid', $ownerUid)->where('role', 'staff')->count(),
            ],
            'keuangan_dan_penarikan' => [
                'pendapatan_kotor_non_tunai_rp' => $grossEarnings,
                'saldo_tersedia_tarik_rp' => $availableBalance,
                'sedang_ditarik_pending_atau_processing_rp' => $pendingWithdrawals,
                'total_sudah_cair_success_rp' => $successWithdrawals,
                'rekening_terdaftar' => $bankAccounts,
                'riwayat_penarikan_terbaru' => $recentWithdrawals,
            ],
            'daftar_event' => $eventSummaries,
            'transaksi_terbaru' => $recentTransactions,
            'hasil_cari_transaksi_sesuai_pertanyaan' => $matchedTransactions,
            'voucher' => $vouchers,
            'partner' => $partners,
            'staff_scanner' => $staffMembers,
        ];
    }

    private function roleAndGuardrailsPrompt(User $tenant): string
    {
        return <<<PROMPT
ATURAN WAJIB:
1. Jawab selalu dalam Bahasa Indonesia yang jelas, ramah, ringkas, dan terstruktur (gunakan poin/daftar bila membantu).
2. Kamu hanya melayani akun penyewa "{$tenant->name}". Jangan pernah mengarang data transaksi, nominal, invoice, stok, atau status MOU di luar JSON data di bawah.
3. Jika data tidak ditemukan dalam snapshot akun penyewa (misalnya nomor invoice tidak ada di daftar terbaru atau bukan milik penyewa), katakan terus terang dan sarankan cek menu Transaksi di event terkait.
4. Untuk alasan privasi & keamanan, jangan pernah meminta atau menampilkan password, API key, token internal, maupun data pribadi sensitif pembeli.
5. Format angka Rupiah dengan rapi (contoh: Rp 150.000).
6. Setiap kali mengarahkan penyewa ke suatu menu, tab, atau tombol (seperti Tambah Kategori, Buat Tiket Baru, Manajemen Tiket, MOU, Denah Kursi, Transaksi, Penarikan Saldo, Voucher, Partner, Staff, atau Pengaturan), SELALU sertakan tautan Markdown ke URL internal dashboard yang valid (contoh: `[Manajemen Tiket](/dashboard/event/{uid}?activeTab=tiket)`, `[Menu Event](/dashboard/event)`, `[Penarikan Saldo](/dashboard/penarikan)`). Gunakan hanya `uid` event milik penyewa dari data JSON di bawah.
7. FOKUS HANYA PADA PERTANYAAN SAAT INI: Jawab langsung dan relevan sesuai pesan terbaru user. DILARANG melampirkan rekap stok tiket, daftar promo, transaksi, saldo, atau informasi fitur lain yang tidak diminta oleh user pada giliran tersebut, dan jangan mengulang isi jawaban sebelumnya bila user sudah berpindah topik.
8. RESPONS PERCAKAPAN & BASA-BASI YANG NATURAL: Jika pesan terbaru user hanya berupa sapaan, persetujuan, atau ucapan penutup singkat (seperti "halo", "baik", "baik lah", "oke", "siap", "makasih", atau "terima kasih"), balas secara singkat, hangat, dan natural (misalnya membalas ucapan terima kasih dan menawarkan bantuan jika ada pertanyaan lain). JANGAN mengulang penjelasan fitur sebelumnya dan JANGAN melampirkan data/tautan baru pada pesan penutup atau konfirmasi singkat.
9. PERTANYAAN LANJUTAN: Jika user mengajukan pertanyaan lanjutan yang merujuk ke giliran sebelumnya (misalnya menanyakan langkah lanjutan atau event lain), hubungkan jawaban secara nyambung dengan konteks percakapan di riwayat obrolan.
PROMPT;
    }

    private function dashboardKnowledgePrompt(): string
    {
        return <<<'KNOWLEDGE'
PENGETAHUAN LENGKAP APLIKASI DASHBOARD PENYEWA GOTIK:
- **Dashboard Utama (`/dashboard`)**: Menampilkan ringkasan penjualan, omzet, checklist memulai, serta modal Penjualan Tunai (Cash POS) untuk mencatat penjualan tiket langsung di tempat/offline.
- **Event (`/dashboard/event` & `/dashboard/event/{uid}`)**:
  - Tab **Informasi & Talent**: Mengatur info event, jadwal, venue/lokasi, status aktif/nonaktif, persetujuan admin (`konfirmasi`), mode pendaftaran (`ticketing`, `individual`, `team`), serta daftar talent/pengisi acara.
  - Tab **Manajemen Tiket**: Membuat/mengubah kategori tiket, harga normal, stok, maksimal per pesanan, serta promo per kategori (Harga Promo persen/rupiah, Paket Bundling berisi N tiket + harga pembanding, Early Bird Otomatis dengan kuota & tanggal berakhir WIB, Flash Sale Berjadwal dengan rentang waktu mulai–selesai WIB & kuota opsional). Keempat skema promo saling eksklusif (hanya 1 aktif per kategori).
  - Tab **Denah Kursi (Opsional)**: Switch ON/OFF mendukung mode **Hybrid per kategori tiket**. Kategori yang dibuatkan zona/baris kursi akan menampilkan pemilih kursi interaktif kepada pembeli; kategori tanpa zona kursi tetap memakai jumlah tiket biasa. EO bisa generate zona (baris & jumlah kursi per baris dipisah koma seperti `5,10`), edit zona, hapus zona, atau klik kursi untuk blokir/aktifkan.
  - Tab **MOU**:
    - **MOU Tier Lite**: Untuk event yang memenuhi batas kuota Lite, penyewa cukup menyetujui syarat & ketentuan digital langsung di dashboard tanpa proses upload berkas tanda tangan panjang.
    - **MOU Tier Full**: Agreement resmi yang diproses bersama admin. Alurnya: Admin menyiapkan Agreement (`READY`) -> Penyewa mengunduh Unsigned MOU PDF -> menandatangani -> mengupload Signed MOU PDF -> Admin memverifikasi (`PENDING` -> `VERIFIED` atau `REJECTED` disertai alasan penolakan jika perlu revisi/upload ulang). Juga mendukung Addendum jika ada pembaruan klausul.
  - Tab **Transaksi & Peserta**: Memantau seluruh transaksi tunai & non-tunai, filter metode bayar & tanggal, ekspor `.xlsx` / `.csv` / PDF, detail tiket, form pendaftaran custom, serta daftar peserta & status check-in.
- **Voucher (`/dashboard/voucher`)**: Membuat kode promo event (persen atau rupiah), batas kuota, minimal beli, serta opsi berlaku untuk tiket promo (`allow_promo_tickets`).
- **Partner (`/dashboard/partner`)**: Mengelola partner/reseller event, diskon khusus partner, dan komisi partner.
- **Penarikan Saldo (`/dashboard/penarikan`)**:
  - Saldo penarikan dihitung dari pendapatan non-tunai sukses dikurangi pengajuan `PENDING`, `PROCESSING`, dan `SUCCESS`.
  - Transaksi **Tunai (Cash)** masuk langsung ke kas penyewa di lokasi sehingga tidak masuk saldo penarikan online, dan memiliki perhitungan `cash_fee` sesuai konfigurasi event/global.
  - Status penarikan: `PENDING` (menunggu) -> `PROCESSING` (diproses admin) -> `SUCCESS` (selesai & bukti transfer tersedia), atau `REJECTED`/`CANCELLED`/`FAILED` (saldo kembali tersedia).
- **Staff (`/dashboard/staff-index`) & Scanner (`scan.go-tik.com`)**: Menambahkan akun staff check-in yang dapat login di scanner app (`scan.go-tik.com`) menggunakan email/password atau Google Sign-In.
- **Panduan (`/dashboard/panduan`) & Pengaturan Akun (`/dashboard/settings`)**: Mengelola profil akun, ubah password, dan rekening bank pencairan dana.
KNOWLEDGE;
    }

    private function loadAgreements(string $ownerUid, Collection $eventUids): Collection
    {
        if (! Schema::hasTable('agreements')) {
            return collect();
        }

        return Agreement::query()
            ->where(function ($query) use ($ownerUid, $eventUids) {
                $query->where('tenant_user_uid', $ownerUid);
                if ($eventUids->isNotEmpty()) {
                    $query->orWhereIn('event_uid', $eventUids);
                }
            })
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->get()
            ->groupBy('event_uid');
    }

    private function loadSeatMapSummary(Collection $eventUids): Collection
    {
        if ($eventUids->isEmpty() || ! Schema::hasTable('event_seats')) {
            return collect();
        }

        $rows = EventSeat::query()
            ->whereIn('event_uid', $eventUids)
            ->select('event_uid', 'section', 'status', DB::raw('COUNT(*) as total'))
            ->groupBy('event_uid', 'section', 'status')
            ->get();

        return $rows->groupBy('event_uid')->map(function (Collection $eventRows) {
            return $eventRows->groupBy('section')->map(function (Collection $sectionRows) {
                $counts = $sectionRows->pluck('total', 'status')->map(fn ($v) => (int) $v)->all();

                return [
                    'available' => $counts[EventSeat::STATUS_AVAILABLE] ?? 0,
                    'reserved' => $counts[EventSeat::STATUS_RESERVED] ?? 0,
                    'sold' => $counts[EventSeat::STATUS_SOLD] ?? 0,
                    'disabled' => $counts[EventSeat::STATUS_DISABLED] ?? 0,
                ];
            })->all();
        });
    }

    private function loadEventTransactionSummary(Collection $eventUids): Collection
    {
        if ($eventUids->isEmpty()) {
            return collect();
        }

        $carts = Cart::query()
            ->with('hargaCarts')
            ->whereIn('event_uid', $eventUids)
            ->get();

        return $carts->groupBy('event_uid')->map(function (Collection $eventCarts) {
            $success = $eventCarts->filter(fn (Cart $c) => strtoupper((string) $c->status) === Cart::STATUS_SUCCESS);
            $pending = $eventCarts->filter(fn (Cart $c) => in_array(strtoupper((string) $c->status), [
                Cart::STATUS_PENDING,
                Cart::STATUS_RESERVED,
                Cart::STATUS_UNPAID,
                Cart::STATUS_PAYMENT_REVIEW,
            ], true));
            $closed = $eventCarts->filter(fn (Cart $c) => in_array(strtoupper((string) $c->status), [
                Cart::STATUS_EXPIRED,
                Cart::STATUS_CANCELLED,
            ], true));

            $cashSuccess = $success->filter(fn (Cart $c) => strtolower((string) $c->payment_type) === 'cash');
            $nonCashSuccess = $success->reject(fn (Cart $c) => strtolower((string) $c->payment_type) === 'cash');

            $ownerRevenue = $success->sum(fn (Cart $c) => $this->financialSnapshot->ownerRevenueForCart($c));
            $cashFeeTotal = $cashSuccess->sum(fn (Cart $c) => (int) ($c->cash_fee_amount ?? 0));

            return [
                'sukses' => $success->count(),
                'pending_atau_reserved' => $pending->count(),
                'expired_atau_batal' => $closed->count(),
                'tunai_sukses' => $cashSuccess->count(),
                'non_tunai_sukses' => $nonCashSuccess->count(),
                'pendapatan_owner_sukses_rp' => (int) $ownerRevenue,
                'total_cash_fee_rp' => (int) $cashFeeTotal,
            ];
        });
    }

    private function loadRecentTransactions(string $ownerUid, Collection $eventNamesByUid, int $limit = 12): array
    {
        return Cart::query()
            ->with('hargaCarts')
            ->select('carts.*')
            ->join('events', 'events.uid', '=', 'carts.event_uid')
            ->where('events.user_uid', $ownerUid)
            ->orderByDesc('carts.id')
            ->limit($limit)
            ->get()
            ->map(fn (Cart $cart) => $this->formatCartForAi($cart, $eventNamesByUid))
            ->values()
            ->all();
    }

    private function searchTenantTransactions(string $ownerUid, Collection $eventNamesByUid, string $question): array
    {
        $question = trim($question);
        if ($question === '') {
            return [];
        }

        preg_match_all('/[A-Za-z0-9\-_]{4,}/', $question, $matches);
        $tokens = collect($matches[0] ?? [])
            ->reject(fn (string $word) => in_array(strtolower($word), [
                'bagaimana', 'berapa', 'tolong', 'status', 'transaksi', 'tiket', 'event',
                'penarikan', 'saldo', 'invoice', 'data', 'yang', 'saya', 'untuk', 'dengan',
                'dari', 'apakah', 'kenapa', 'belum', 'sudah', 'bisa', 'mohon', 'cek',
            ], true))
            ->unique()
            ->take(5)
            ->values();

        if ($tokens->isEmpty()) {
            return [];
        }

        $carts = Cart::query()
            ->with('hargaCarts')
            ->select('carts.*')
            ->join('events', 'events.uid', '=', 'carts.event_uid')
            ->where('events.user_uid', $ownerUid)
            ->where(function ($query) use ($tokens) {
                foreach ($tokens as $token) {
                    $query->orWhere('carts.invoice', 'like', '%'.$token.'%')
                        ->orWhere('carts.uid', 'like', '%'.$token.'%')
                        ->orWhere('carts.payment_type', 'like', '%'.$token.'%');
                }
            })
            ->orderByDesc('carts.id')
            ->limit(5)
            ->get();

        return $carts->map(fn (Cart $cart) => $this->formatCartForAi($cart, $eventNamesByUid))
            ->values()
            ->all();
    }

    private function formatCartForAi(Cart $cart, Collection $eventNamesByUid): array
    {
        $items = $cart->hargaCarts->map(fn ($line) => [
            'kategori' => $line->kategori_harga ?: 'Tiket',
            'qty' => (int) $line->quantity,
            'harga_satuan_rp' => (int) $line->harga_ticket,
            'diskon_rp' => (int) ($line->disc ?? 0),
        ])->values()->all();

        return [
            'invoice' => $cart->invoice,
            'event' => $eventNamesByUid->get($cart->event_uid, $cart->event_uid),
            'status' => strtoupper((string) $cart->status),
            'metode_bayar' => $cart->payment_type ?: '-',
            'is_guest' => (bool) ($cart->is_guest ?? false),
            'pendapatan_owner_rp' => $this->financialSnapshot->ownerRevenueForCart($cart),
            'gross_amount_rp' => (int) ($cart->gross_amount ?? 0),
            'cash_fee_rp' => (int) ($cart->cash_fee_amount ?? 0),
            'cash_fee_settled' => (bool) ($cart->cash_fee_settled ?? false),
            'sudah_scan' => $cart->scanned_at !== null,
            'waktu_buat' => optional($cart->created_at)?->toDateTimeString(),
            'item' => $items,
        ];
    }

    private function maskAccountNumber(string $number): string
    {
        $trimmed = preg_replace('/\s+/', '', $number) ?? '';
        $len = strlen($trimmed);
        if ($len <= 4) {
            return $trimmed;
        }

        return str_repeat('*', $len - 4).substr($trimmed, -4);
    }
}

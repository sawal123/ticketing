<div class="space-y-8">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-sm text-slate-500 mb-1" aria-label="Breadcrumb">
                <ol class="flex items-center space-x-2">
                    <li><a href="{{ route('admin') }}" wire:navigate class="hover:text-indigo-600 transition-colors">Admin</a></li>
                    <li><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i></li>
                    <li><span class="text-slate-400">Sistem</span></li>
                    <li><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-400"></i></li>
                    <li class="text-slate-800 dark:text-white font-medium">Pembaruan Sistem</li>
                </ol>
            </nav>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">
                    Gotik Hybrid Engine v2.0
                </h1>
                <span class="px-2.5 py-1 text-xs font-black uppercase tracking-wider rounded-full bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-700">
                    Release Notes
                </span>
            </div>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Dokumentasi resmi seluruh pembaruan, kapabilitas baru, dan penguatan sistem pada rilis v2.0. Khusus Administrator.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin') }}" wire:navigate>
                <x-admin.button variant="secondary" icon="arrow-left">
                    Kembali ke Dashboard
                </x-admin.button>
            </a>
        </div>
    </div>

    <!-- Hero Release Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-900 via-slate-900 to-indigo-950 text-white p-6 sm:p-8 border border-indigo-800/50 shadow-xl">
        <div class="absolute -right-10 -bottom-10 w-72 h-72 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 max-w-4xl space-y-4">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Versi Aktif: v2.0.0 Stable
                </span>
                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-white/10 text-slate-200 border border-white/10">
                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    Rilis: November 2026
                </span>
                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                    <i data-lucide="shield" class="w-3.5 h-3.5"></i>
                    Akses: Administrator Only
                </span>
            </div>

            <h2 class="text-xl sm:text-2xl font-bold leading-snug">
                Pembaruan Arsitektur Hybrid Engine v2.0 & Integrasi Transaksi Tunai Terproteksi
            </h2>
            <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                Gotik Ticketing Platform resmi ditingkatkan ke versi <strong>Hybrid Engine v2.0</strong>. Rilis ini menghadirkan sistem kasir POS tunai dengan kalkulasi biaya layanan kustom dan kode promo, perlindungan scan QR di pintu masuk (Gate Scan Guard), transaksi checkout tanpa login (Guest Mode), manajemen ilustrasi empty state visual, dan kontrak digital MOU v2.0.
            </p>
        </div>
    </div>

    <!-- 4 Pillar Highlights Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm flex flex-col justify-between">
            <div class="space-y-3">
                <div class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                    <i data-lucide="zap" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Hybrid POS Engine</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Dukungan transaksi tunai offline di kasir dengan pengaturan biaya layanan rupiah & persentase.
                    </p>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                <span>Fee Kustom + Promo</span>
                <i data-lucide="check" class="w-4 h-4"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm flex flex-col justify-between">
            <div class="space-y-3">
                <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center text-amber-600 dark:text-amber-400">
                    <i data-lucide="shield-check" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Gate Scan Guard</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Scan QR tiket tunai terkunci otomatis hingga penyewa menyetor fee tunai dan diaktifkan oleh Admin.
                    </p>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between text-xs font-semibold text-amber-600 dark:text-amber-400">
                <span>Anti-Loss Financial Guard</span>
                <i data-lucide="check" class="w-4 h-4"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm flex flex-col justify-between">
            <div class="space-y-3">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                    <i data-lucide="user-check" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Guest Fast Checkout</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Pemesanan instan tanpa login, halaman sukses khusus, serta pembatalan mandiri transaksi gantung.
                    </p>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                <span>WA & Email OTP Flow</span>
                <i data-lucide="check" class="w-4 h-4"></i>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm flex flex-col justify-between">
            <div class="space-y-3">
                <div class="w-12 h-12 rounded-xl bg-violet-50 dark:bg-violet-900/30 flex items-center justify-center text-violet-600 dark:text-violet-400">
                    <i data-lucide="file-check" class="w-6 h-6"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">MOU Legal v2.0</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Kontrak perjanjian digital terstruktur lengkap dengan profil penanggung jawab dan addendum otomatis.
                    </p>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between text-xs font-semibold text-violet-600 dark:text-violet-400">
                <span>Legal Compliant Spec</span>
                <i data-lucide="check" class="w-4 h-4"></i>
            </div>
        </div>
    </div>

    <!-- Detailed Feature Changelog Sections -->
    <div class="space-y-6">
        <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-700 pb-3">
            <i data-lucide="layers" class="w-5 h-5 text-indigo-600 dark:text-indigo-400"></i>
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Daftar Pembaruan & Fitur yang Dikembangkan di v2.0</h3>
        </div>

        <!-- Section 1 -->
        <x-admin.card>
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="banknote" class="w-5 h-5"></i>
                </div>
                <div class="flex-1 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-base font-bold text-slate-800 dark:text-white">
                            1. Hybrid Engine & Penjualan Tiket Tunai (Cash POS)
                        </h4>
                        <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                            Fitur Inti v2.0
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Modul Point of Sale (POS) untuk transaksi tiket langsung di lokasi event kini mendukung fleksibilitas pembiayaan dan proteksi keuangan platform:
                    </p>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Kalkulasi Biaya Layanan Kustom:</strong> Nilai fee tunai dapat dikonfigurasikan oleh Admin dengan kombinasi nominal tetap (Rupiah) + persentase (%) per tiket. Hanya Admin yang berhak menentukan nilai fee.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Dukungan Kode Promo & Voucher:</strong> Modal kasir POS tunai kini dapat menginput kode voucher event yang berlaku untuk memotong subtotal tiket secara otomatis.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Pemisahan Metrik Finansial:</strong> Halaman detail event Admin memisahkan metrik antara <em>Fee Online (Internet Fee)</em> dari payment gateway dan <em>Fee Tunai (Cash POS)</em> dengan status tertahan vs lunas.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Dashboard Kewajiban Penyewa:</strong> Dashboard penyewa menampilkan kartu metrik <em>Fee Cash Harus Dibayar</em> dan banner peringatan setor fee sebelum event berlangsung.
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </x-admin.card>

        <!-- Section 2 -->
        <x-admin.card>
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="qr-code" class="w-5 h-5"></i>
                </div>
                <div class="flex-1 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-base font-bold text-slate-800 dark:text-white">
                            2. Guard Keamanan Pintu Masuk (Gate QR Scan Guard)
                        </h4>
                        <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-md bg-amber-50 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                            Keamanan Finansial
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Mekanisme proteksi agar fee cash yang diterima penyewa langsung dari pembeli di luar sistem dapat disetorkan terlebih dahulu ke Admin sebelum penonton masuk ke venue:
                    </p>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Scan Terkunci Otomatis:</strong> Transaksi tunai yang memiliki fee secara default berada dalam status terkunci. Petugas scanner tidak dapat melakukan check-in barcode tiket tersebut.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Pemberian Izin Scan oleh Admin:</strong> Admin memiliki tombol aksi verifikasi per transaksi atau aksi massal (Bulk Approve Scan) setelah penyewa menyelesaikan setoran fee.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Otomatisasi Tiket Bebas Fee:</strong> Transaksi tunai dengan fee Rp 0 (Free Fee) langsung aktif dan dapat di-scan secara otomatis tanpa perlu persetujuan manual Admin.
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </x-admin.card>

        <!-- Section 3 -->
        <x-admin.card>
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="user-plus" class="w-5 h-5"></i>
                </div>
                <div class="flex-1 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-base font-bold text-slate-800 dark:text-white">
                            3. Guest Checkout & Pengalaman Transaksi Pengunjung
                        </h4>
                        <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                            Konversi Penjualan
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Mempermudah calon penonton melakukan pembelian tiket secara instan tanpa hambatan pendaftaran akun:
                    </p>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Pemesanan Guest Instan:</strong> Pembeli hanya perlu memasukkan data nama, email, dan WhatsApp dengan proteksi OTP.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Halaman Sukses Khusus Guest (Post-Payment Page):</strong> Halaman finish pembayaran yang menyajikan ringkasan invoice dan tombol unduh tiket instan tanpa login.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Visibilitas Data Pembeli Guest:</strong> Identitas nama dan email pembeli guest tampil lengkap di tabel transaksi panel Admin maupun Penyewa.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Pembatalan Transaksi Gantung Mandiri:</strong> Pembeli yang memiliki transaksi belum dibayar (unpaid hanging) dapat membatalkan pesanan untuk berganti metode atau memesan tiket baru tanpa menunggu window timeout.
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </x-admin.card>

        <!-- Section 4 -->
        <x-admin.card>
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-violet-50 dark:bg-violet-900/40 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="file-text" class="w-5 h-5"></i>
                </div>
                <div class="flex-1 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-base font-bold text-slate-800 dark:text-white">
                            4. Kontrak Digital MOU v2.0 & Addendum Otomatis
                        </h4>
                        <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-md bg-violet-50 text-violet-700 dark:bg-violet-900/40 dark:text-violet-300">
                            Legal & Kepatuhan
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Peningkatan standar kontrak hukum platform Gotik dengan tenant/penyewa:
                    </p>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Template MOU Digital Komprehensif:</strong> Struktur naskah resmi berstandar hukum mencakup identitas para pihak, pembagian komisi, nomor rekening bank terverifikasi, serta lampiran operasional (Annex I & II).
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Sistem Addendum Otomatis:</strong> Setiap ada perubahan kuota, harga, atau parameter komersial event, sistem secara otomatis menerbitkan draft addendum yang terkunci versinya.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Alur Review & Approval Terpadu:</strong> Tab Review MOU pada detail event admin memudahkan peninjauan naskah, verifikasi dokumen legal, dan persetujuan MOU.
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </x-admin.card>

        <!-- Section 5 -->
        <x-admin.card>
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-sky-50 dark:bg-sky-900/40 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="image" class="w-5 h-5"></i>
                </div>
                <div class="flex-1 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-base font-bold text-slate-800 dark:text-white">
                            5. Master Data Empty State & Ilustrasi Dinamis
                        </h4>
                        <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-md bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300">
                            Kustomisasi Admin
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Menghilangkan hardcode gambar visual kosong pada aplikasi dengan manajemen master data:
                    </p>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Pengaturan Empty State Terpusat:</strong> Admin dapat mengunggah dan mengganti gambar ilustrasi saat data event tidak ditemukan, tiket kosong, atau pencarian tanpa hasil.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Format Fleksibel:</strong> Mendukung gambar SVG, WebP, PNG, dan JPG dengan preview visual langsung sebelum disimpan.
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </x-admin.card>

        <!-- Section 6 -->
        <x-admin.card>
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-900/40 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="palette" class="w-5 h-5"></i>
                </div>
                <div class="flex-1 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-base font-bold text-slate-800 dark:text-white">
                            6. UI/UX Modern, Dark/Light Theme & Onboarding Tour
                        </h4>
                        <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-md bg-rose-50 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                            Antarmuka & Pengalaman
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Peningkatan visual dan kemudahan adopsi platform bagi pengguna baru:
                    </p>
                    <ul class="space-y-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Dark Mode & Light Mode Adaptif:</strong> Dukungan tema gelap dan terang di landing page, katalog pencarian, detail checkout, dan profil pengguna.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Tipografi Modern:</strong> Implementasi font <em>Plus Jakarta Sans</em> dan <em>Inter</em> untuk kontras dan keterbacaan optimal.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Quick Search Shortcut:</strong> Akses pencarian cepat dari keyboard dengan menekan kombinasi tombol <kbd class="px-1.5 py-0.5 text-xs bg-slate-100 dark:bg-slate-700 border border-slate-300 dark:border-slate-600 rounded">Ctrl</kbd> + <kbd class="px-1.5 py-0.5 text-xs bg-slate-100 dark:bg-slate-700 border border-slate-300 dark:border-slate-600 rounded">K</kbd>.
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Interactive Tour Onboarding:</strong> Checklist interaktif untuk memandu penyewa dalam pembuatan event, manajemen tiket, hingga simulasi scanner.
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </x-admin.card>
    </div>

    <!-- Security & Stability Banner -->
    <div class="p-6 rounded-2xl bg-slate-100 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 flex items-start gap-4">
        <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
            <i data-lucide="shield-alert" class="w-5 h-5"></i>
        </div>
        <div class="space-y-1 text-xs sm:text-sm text-slate-600 dark:text-slate-300">
            <p class="font-bold text-slate-800 dark:text-white">Jaminan Stabilitas & Backward Compatibility</p>
            <p class="leading-relaxed">
                Pembaruan ke versi 2.0 mempertahankan 100% kompatibilitas mundur dengan data transaksi dan event lama. Seluruh guard bisnis dijalankan secara <em>authoritative</em> di sisi server tanpa mengandalkan input tersembunyi client, serta telah diverifikasi melalui rangkaian automated test suite.
            </p>
        </div>
    </div>
</div>

@php
    $user = $user ?? Auth::user();
@endphp

<header class="gap-4">

    <a href="{{ url('/') }}" class="logo pr-5">
        <img src="{{ asset('storage/logo/' . ($logo[0]->logo ?? '')) }}" style="width: 100px" alt="" class="">
    </a>

    @if ($user)
   

        <button type="button" class="nav-search-trigger" onclick="openSearchModal()" aria-label="Buka pencarian (Ctrl + K)" title="Buka pencarian (Ctrl + K)">
            <span class="nav-search-icon">⌕</span>
            <span class="nav-search-placeholder">Cari event, konser, festival…</span>
            <kbd class="nav-search-kbd">
                <span class="kbd-label">Ctrl K</span>
            </kbd>
        </button>

        <div class="nav-right" style="display:flex; align-items:center; gap:8px;">
            <a href="{{ route('organizer.partnership') }}" class="nav-service-link nav-service-link--cta" title="Kerja Sama Penjualan Tiket Event">
                <span>Jual Tiket Kamu!</span>
            </a>
            <a href="{{ route('orders.lookup') }}" class="nav-service-link" title="Cek Pesanan & Kirim Ulang E-Ticket">
                <span>Cek Pesanan</span>
            </a>
            <a href="{{ route('buyer.help') }}" class="nav-service-link nav-service-link--hide-sm" title="Pusat Bantuan Pembeli">
                <span>Bantuan</span>
            </a>
            <button type="button" class="theme-toggle-btn" onclick="toggleGotikTheme()" aria-label="Ganti Tema" title="Ganti Tema">
                <svg class="theme-icon-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <svg class="theme-icon-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="5"></circle>
                    <line x1="12" y1="1" x2="12" y2="3"></line>
                    <line x1="12" y1="21" x2="12" y2="23"></line>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                    <line x1="1" y1="12" x2="3" y2="12"></line>
                    <line x1="21" y1="12" x2="23" y2="12"></line>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                </svg>
            </button>
            <div class="nav-avatar-wrap">
                <div class="nav-avatar-btn" id="avatarBtn" onclick="toggleDropdown()">
                    <div class="nav-avatar"> {{ strtoupper(substr($user->name, 0, 1)) }}</div>
                    <span class="nav-username">{{ $user->name }}</span>
                    <span class="nav-chevron">▾</span>
                </div>

                <div class="user-dropdown" id="userDropdown">
                    <div class="dropdown-user-info">
                        <div class="dropdown-name">{{ $user->name }}</div>
                        <div class="dropdown-email">{{ $user->email }}</div>
                    </div>
                    @if (Auth::user()->role === 'penyewa')
                        <a class="dropdown-item" href="{{ url('/dashboard') }}">
                            <div class="di-icon" style="background:rgba(108,92,231,0.12);">👤</div>Dashboard
                        </a>
                    @endif
                    @if (Auth::user()->role === 'admin')
                        <a class="dropdown-item" href="{{ url('/admin') }}">
                            <div class="di-icon" style="background:rgba(108,92,231,0.12);">👤</div>Dashboard
                        </a>
                    @endif
                    <a href="{{ url('/profile') }}" class="dropdown-item">
                        <div class="di-icon" style="background:rgba(108,92,231,0.12);">👤</div>Profil Saya
                    </a>
                    <a href="{{ url('/transaksi') }}" class="dropdown-item">
                        <div class="di-icon" style="background:rgba(61,217,196,0.12);">🛒</div>Transaksi
                    </a>
                    <a href="{{ route('tickets.mine') }}" class="dropdown-item">
                        <div class="di-icon" style="background:rgba(245,200,66,0.12);">🎫</div>Tiket Saya
                    </a>
                    <a href="{{ route('orders.lookup') }}" class="dropdown-item">
                        <div class="di-icon" style="background:rgba(167,139,250,0.12);">🔍</div>Cek Pesanan
                    </a>
                    <a href="{{ route('tickets.verify') }}" class="dropdown-item">
                        <div class="di-icon" style="background:rgba(46,204,113,0.12);">✅</div>Cek Keaslian Tiket
                    </a>
                    <a href="{{ route('buyer.help') }}" class="dropdown-item">
                        <div class="di-icon" style="background:rgba(46,204,113,0.12);">💬</div>Pusat Bantuan
                    </a>
                    <a href="{{ route('organizer.partnership') }}" class="dropdown-item">
                        <div class="di-icon" style="background:rgba(245,200,66,0.12);">🤝</div>Jual Tiket Kamu!
                    </a>

                    <div class="dropdown-sep"></div>
                    <form action="{{ route('logout') }}" method="post" style="margin:0;">
                        @csrf
                        <button type="submit" class="dropdown-item logout" style="border:0;background:transparent;width:100%;text-align:left;">
                            <span class="di-icon" style="background:rgba(232,84,122,0.12);">🚪</span>
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @else
        <button type="button" class="nav-search-trigger" onclick="openSearchModal()" aria-label="Buka pencarian (Ctrl + K)" title="Buka pencarian (Ctrl + K)">
            <span class="nav-search-icon">⌕</span>
            <span class="nav-search-placeholder">Cari event, konser, festival…</span>
            <kbd class="nav-search-kbd">
                <span class="kbd-label">Ctrl K</span>
            </kbd>
        </button>
        <div class="nav-right" style="display:flex; align-items:center; gap:8px;">
            <a href="{{ route('organizer.partnership') }}" class="nav-service-link nav-service-link--cta" title="Kerja Sama Penjualan Tiket Event">
                <span>Jual Tiket Kamu!</span>
            </a>
            <a href="{{ route('orders.lookup') }}" class="nav-service-link" title="Cek Pesanan & Kirim Ulang E-Ticket">
                <span>Cek Pesanan</span>
            </a>
            <a href="{{ route('buyer.help') }}" class="nav-service-link nav-service-link--hide-sm" title="Pusat Bantuan Pembeli">
                <span>Bantuan</span>
            </a>
            <button type="button" class="theme-toggle-btn" onclick="toggleGotikTheme()" aria-label="Ganti Tema" title="Ganti Tema">
                <svg class="theme-icon-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <svg class="theme-icon-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="5"></circle>
                    <line x1="12" y1="1" x2="12" y2="3"></line>
                    <line x1="12" y1="21" x2="12" y2="23"></line>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                    <line x1="1" y1="12" x2="3" y2="12"></line>
                    <line x1="21" y1="12" x2="23" y2="12"></line>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                </svg>
            </button>
            <a href="{{ url('/login') }}" class="btn-masuk">
                <svg viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7" />
                    <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7" stroke="currentColor" stroke-width="1.7"
                        stroke-linecap="round" />
                </svg>
                <span class="btn-text">Sign In</span>
            </a>
        </div>
    @endif

</header>

<div class="mobile-bottom-nav" role="navigation" aria-label="Navigasi Mobile">
    <a href="{{ url('/') }}" class="mbn-item {{ request()->is('/') ? 'is-active' : '' }}">
        <i data-lucide="home" class="mbn-icon"></i>
        <span class="mbn-label">Beranda</span>
    </a>
    @if ($user)
        <a href="{{ route('orders.lookup') }}" class="mbn-item {{ request()->routeIs('orders.lookup') ? 'is-active' : '' }}">
            <i data-lucide="search" class="mbn-icon"></i>
            <span class="mbn-label">Pesanan</span>
        </a>
        <a href="{{ route('tickets.mine') }}" class="mbn-item {{ request()->routeIs('tickets.mine') ? 'is-active' : '' }}">
            <i data-lucide="ticket" class="mbn-icon"></i>
            <span class="mbn-label">Tiket Saya</span>
        </a>
        <a href="{{ url('/profile') }}" class="mbn-item {{ request()->is('profile*') ? 'is-active' : '' }}">
            <i data-lucide="user" class="mbn-icon"></i>
            <span class="mbn-label">Profil</span>
        </a>
        <button type="button" class="mbn-item mbn-btn" data-bs-toggle="offcanvas" data-bs-target="#mobileMoreOffcanvas" aria-controls="mobileMoreOffcanvas">
            <i data-lucide="layout-grid" class="mbn-icon"></i>
            <span class="mbn-label">Lainnya</span>
        </button>
    @else
        <a href="{{ route('organizer.partnership') }}" class="mbn-item {{ request()->routeIs('organizer.partnership') ? 'is-active' : '' }}">
            <i data-lucide="handshake" class="mbn-icon"></i>
            <span class="mbn-label">Jual Tiket</span>
        </a>
        <a href="{{ route('orders.lookup') }}" class="mbn-item {{ request()->routeIs('orders.lookup') ? 'is-active' : '' }}">
            <i data-lucide="search" class="mbn-icon"></i>
            <span class="mbn-label">Pesanan</span>
        </a>
        <a href="{{ route('buyer.help') }}" class="mbn-item {{ request()->routeIs('buyer.help') ? 'is-active' : '' }}">
            <i data-lucide="help-circle" class="mbn-icon"></i>
            <span class="mbn-label">Bantuan</span>
        </a>
        <a href="{{ url('/login') }}" class="mbn-item {{ request()->is('login') ? 'is-active' : '' }}">
            <i data-lucide="user" class="mbn-icon"></i>
            <span class="mbn-label">Sign In</span>
        </a>
    @endif
</div>

@if ($user)
<div class="offcanvas offcanvas-bottom mobile-more-offcanvas" tabindex="-1" id="mobileMoreOffcanvas" aria-labelledby="mobileMoreOffcanvasLabel">
    <div class="mobile-more-handle" aria-hidden="true"></div>
    <div class="offcanvas-header mobile-more-header">
        <div class="mobile-more-user">
            <div class="nav-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
            <div class="mobile-more-user-meta">
                <div class="mobile-more-name" id="mobileMoreOffcanvasLabel">{{ $user->name }}</div>
                <div class="mobile-more-email">{{ $user->email }}</div>
            </div>
        </div>
        <button type="button" class="mobile-more-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu">&times;</button>
    </div>
    <div class="offcanvas-body mobile-more-body">
        <div class="mobile-more-list">
            @if ($user->role === 'penyewa')
                <a class="mobile-more-link" href="{{ url('/dashboard') }}">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Dashboard</span>
                </a>
            @endif
            @if ($user->role === 'admin')
                <a class="mobile-more-link" href="{{ url('/admin') }}">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Dashboard</span>
                </a>
            @endif
            <a class="mobile-more-link" href="{{ url('/profile') }}">
                <i data-lucide="user"></i>
                <span>Profil Saya</span>
            </a>
            <a class="mobile-more-link" href="{{ url('/transaksi') }}">
                <i data-lucide="shopping-bag"></i>
                <span>Transaksi</span>
            </a>
            <a class="mobile-more-link" href="{{ route('tickets.verify') }}">
                <i data-lucide="shield-check"></i>
                <span>Cek Keaslian Tiket</span>
            </a>
            <a class="mobile-more-link" href="{{ route('buyer.help') }}">
                <i data-lucide="help-circle"></i>
                <span>Pusat Bantuan</span>
            </a>
            <a class="mobile-more-link" href="{{ route('organizer.partnership') }}">
                <i data-lucide="handshake"></i>
                <span>Jual Tiket Kamu!</span>
            </a>
            <a class="mobile-more-link" href="{{ url('/contact') }}">
                <i data-lucide="phone"></i>
                <span>Hubungi Kami</span>
            </a>
        </div>
        <form action="{{ route('logout') }}" method="post" class="mobile-more-logout-form">
            @csrf
            <button type="submit" class="mobile-more-logout-btn">
                <i data-lucide="log-out"></i>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</div>
@endif

<!-- SEARCH MODAL -->
<div id="searchModal" class="search-modal" aria-hidden="true" style="display:none;">
    <div class="search-modal-backdrop" onclick="closeSearchModal()"></div>
    <div class="search-modal-container" role="dialog" aria-modal="true" aria-labelledby="searchModalTitle">
        <div class="search-modal-header">
            <span class="search-modal-icon">⌕</span>
            <form action="{{ url('/cari') }}" method="GET" class="search-modal-form" id="searchModalForm">
                <input type="text" name="cari" id="searchModalInput" class="search-modal-input"
                    placeholder="Cari event, konser, festival, atau kota…" autocomplete="off">
            </form>
            <button type="button" class="search-modal-close" onclick="closeSearchModal()" aria-label="Tutup pencarian">
                <span class="search-modal-close-icon">✕</span>
                <kbd class="search-modal-close-kbd">ESC</kbd>
            </button>
        </div>

        <div class="search-modal-body">
            <div class="search-modal-label">Pencarian Populer</div>
            <div class="search-modal-tags">
                <a href="{{ url('/cari?cari=konser') }}" class="search-tag">
                    <span class="tag-icon">🎵</span> Konser Musik
                </a>
                <a href="{{ url('/cari?cari=festival') }}" class="search-tag">
                    <span class="tag-icon">🎪</span> Festival
                </a>
                <a href="{{ url('/cari?cari=wisata') }}" class="search-tag">
                    <span class="tag-icon">🏖️</span> Wisata
                </a>
                <a href="{{ url('/cari?cari=medan') }}" class="search-tag">
                    <span class="tag-icon">📍</span> Medan
                </a>
                <a href="{{ url('/search') }}" class="search-tag featured">
                    <span class="tag-icon">✨</span> Semua Event
                </a>
            </div>
        </div>

        <div class="search-modal-footer">
            <div class="search-modal-hint">
                <kbd>↵ Enter</kbd> untuk mencari
            </div>
            <div class="search-modal-hint">
                <kbd>Esc</kbd> untuk keluar
            </div>
        </div>
    </div>
</div>

<style>
/* Critical defensive styling for header search trigger, modal, & controls */
.search-modal:not(.is-open) {
    display: none !important;
}
.nav-search-trigger {
    flex: 1;
    max-width: 480px;
    display: inline-flex;
    align-items: center;
    background: var(--surface2, #1a1530);
    border: 1px solid var(--border, rgba(108, 92, 231, 0.2));
    border-radius: 50px;
    padding: 0 10px 0 16px;
    height: 42px;
    color: var(--text, #f0ecff);
    cursor: pointer;
    box-sizing: border-box;
    font-family: inherit;
    text-align: left;
    transition: all 0.2s ease;
}
.nav-search-trigger:focus,
.nav-search-trigger:hover {
    border-color: rgba(108, 92, 231, 0.45);
}
.nav-search-icon {
    font-size: 17px;
    color: var(--muted, #8b84a8);
    margin-right: 10px;
    line-height: 1;
    flex-shrink: 0;
}
.nav-search-placeholder {
    flex: 1;
    font-size: 13.5px;
    color: var(--muted, #8b84a8);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.nav-search-kbd {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--surface3, #221d3a);
    border: 1px solid var(--border, rgba(108, 92, 231, 0.2));
    border-radius: 8px;
    padding: 3px 8px;
    font-size: 11px;
    font-weight: 600;
    color: var(--muted, #8b84a8);
    flex-shrink: 0;
    line-height: 1;
}
.theme-toggle-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: 1px solid var(--border, rgba(108, 92, 231, 0.2));
    background: var(--surface2, #1a1530);
    color: var(--text, #f0ecff);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-sizing: border-box;
    padding: 0;
    flex-shrink: 0;
}
.theme-toggle-btn svg {
    width: 18px;
    height: 18px;
}
.nav-service-link {
    display: inline-flex;
    align-items: center;
    height: 38px;
    padding: 0 14px;
    border-radius: 50px;
    border: 1px solid var(--border, rgba(108, 92, 231, 0.2));
    background: var(--surface2, #1a1530);
    color: var(--text, #f0ecff);
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    transition: all 0.2s ease;
}
.nav-service-link:hover {
    border-color: rgba(108, 92, 231, 0.5);
    color: var(--accent, #a78bfa);
}
.nav-service-link--cta {
    background: linear-gradient(135deg, #6c5ce7, #8b5cf6);
    border-color: transparent;
    color: #ffffff;
}
.nav-service-link--cta:hover {
    color: #ffffff;
    opacity: 0.92;
}
.mobile-bottom-nav {
    display: none;
}
@media (max-width: 960px) {
    body {
        padding-bottom: 72px;
    }
    header {
        padding: 0 14px !important;
        gap: 10px !important;
    }
    header .logo {
        padding-right: 4px !important;
        flex-shrink: 0;
    }
    header .logo img {
        width: 84px !important;
    }
    .nav-search-trigger {
        flex: 1 1 0% !important;
        width: 100% !important;
        min-width: 0 !important;
        max-width: none !important;
        height: 40px !important;
        padding: 0 14px !important;
    }
    .nav-search-kbd {
        display: none !important;
    }
    .nav-service-link,
    .btn-masuk,
    .nav-avatar-wrap {
        display: none !important;
    }
    .mobile-bottom-nav {
        display: grid !important;
        grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
        align-items: center !important;
        position: fixed !important;
        top: auto !important;
        bottom: 0 !important;
        left: 0 !important;
        right: 0 !important;
        width: 100% !important;
        z-index: 350 !important;
        height: 64px !important;
        padding: 4px 6px calc(4px + env(safe-area-inset-bottom, 0px)) !important;
        background: var(--header-bg, rgba(13, 11, 20, 0.96)) !important;
        border-top: 1px solid var(--border, rgba(108, 92, 231, 0.2)) !important;
        border-bottom: 0 !important;
        backdrop-filter: blur(14px);
    }
    .mbn-btn {
        background: transparent;
        border: 0;
        cursor: pointer;
    }
    .mbn-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        text-decoration: none;
        color: var(--muted, #8b84a8);
        font-size: 10.5px;
        font-weight: 600;
        padding: 4px 2px;
        border-radius: 10px;
    }
    .mbn-item.is-active {
        color: var(--accent, #a78bfa);
    }
    .mbn-icon {
        width: 20px;
        height: 20px;
        stroke-width: 1.9;
        flex-shrink: 0;
    }
    .mbn-label {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
}
[data-theme="light"] .nav-search-trigger {
    background: #ffffff;
    border-color: rgba(108, 92, 231, 0.16);
    color: #171324;
}
[data-theme="light"] .nav-search-kbd {
    background: #f1f3f9;
    border-color: rgba(0, 0, 0, 0.08);
    color: #64748b;
}
[data-theme="light"] .theme-toggle-btn {
    background: #ffffff;
    border-color: rgba(108, 92, 231, 0.16);
    color: #171324;
}
[data-theme="light"] .mobile-bottom-nav {
    background: rgba(255, 255, 255, 0.95);
    border-top-color: rgba(108, 92, 231, 0.15);
}
.mobile-more-offcanvas {
    position: fixed !important;
    top: auto !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    width: 100% !important;
    height: auto !important;
    max-height: 82vh !important;
    z-index: 1060 !important;
    display: flex !important;
    flex-direction: column !important;
    border-radius: 22px 22px 0 0;
    background: var(--surface, #110e1d);
    color: var(--text, #f0ecff);
    border-top: 1px solid var(--border, rgba(108, 92, 231, 0.2));
    transform: translateY(100%);
    visibility: hidden;
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.28s ease;
    touch-action: pan-y;
}
.mobile-more-handle {
    width: 40px;
    height: 4px;
    border-radius: 999px;
    background: var(--border, rgba(167, 139, 250, 0.35));
    margin: 10px auto 0;
    flex-shrink: 0;
}
.mobile-more-offcanvas.showing,
.mobile-more-offcanvas.show {
    transform: translateY(0) !important;
    visibility: visible !important;
}
.mobile-more-offcanvas.hiding {
    transform: translateY(100%) !important;
    visibility: hidden !important;
}
.offcanvas-backdrop {
    z-index: 1050 !important;
}
.mobile-more-header {
    padding: 18px 20px 14px;
    border-bottom: 1px solid var(--border2, rgba(255, 255, 255, 0.08));
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.mobile-more-user {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}
.mobile-more-user-meta {
    min-width: 0;
}
.mobile-more-name {
    font-size: 15px;
    font-weight: 700;
    color: var(--text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mobile-more-email {
    font-size: 12.5px;
    color: var(--muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mobile-more-close {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    border: 1px solid var(--border2);
    background: var(--surface2, #1a1530);
    color: var(--text);
    font-size: 20px;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
}
.mobile-more-body {
    padding: 12px 16px calc(20px + env(safe-area-inset-bottom, 0px));
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
}
.mobile-more-list {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 12px;
}
.mobile-more-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 12px;
    border-radius: 12px;
    color: var(--text);
    font-size: 14px;
    font-weight: 600;
    transition: background-color 0.15s ease;
}
.mobile-more-link:hover {
    background: var(--surface2, #1a1530);
    color: var(--text);
}
.mobile-more-link svg {
    width: 18px;
    height: 18px;
    color: var(--accent, #a78bfa);
    flex-shrink: 0;
}
.mobile-more-logout-form {
    margin: 0;
    padding-top: 10px;
    border-top: 1px solid var(--border2, rgba(255, 255, 255, 0.08));
}
.mobile-more-logout-btn {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 14px;
    border-radius: 12px;
    border: 1px solid rgba(232, 84, 122, 0.3);
    background: rgba(232, 84, 122, 0.12);
    color: var(--rose, #e8547a);
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}
.mobile-more-logout-btn svg {
    width: 17px;
    height: 17px;
}
</style>

<script>
    function openSearchModal(e) {
        if (e && typeof e.stopPropagation === 'function') {
            e.stopPropagation();
        }
        const modal = document.getElementById('searchModal');
        if (!modal) return;
        modal.style.display = 'flex';
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        const input = document.getElementById('searchModalInput');
        if (input) {
            setTimeout(function() {
                input.focus();
                input.select();
            }, 60);
        }
    }

    function closeSearchModal() {
        const modal = document.getElementById('searchModal');
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }

    function handleNavSearchClick(e) {
        if (window.innerWidth <= 768) {
            if (e && typeof e.preventDefault === 'function') {
                e.preventDefault();
            }
            openSearchModal(e);
        }
    }

    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            const modal = document.getElementById('searchModal');
            if (modal && modal.classList.contains('is-open')) {
                closeSearchModal();
            } else {
                openSearchModal(e);
            }
        } else if (e.key === 'Escape') {
            const modal = document.getElementById('searchModal');
            if (modal && modal.classList.contains('is-open')) {
                closeSearchModal();
            }
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        const moreOffcanvas = document.getElementById('mobileMoreOffcanvas');
        if (!moreOffcanvas) return;

        const bodyEl = moreOffcanvas.querySelector('.mobile-more-body');
        let startY = 0;
        let currentY = 0;
        let startTime = 0;
        let isDragging = false;
        let canDrag = false;

        moreOffcanvas.addEventListener('touchstart', function(e) {
            if (!moreOffcanvas.classList.contains('show') || e.touches.length !== 1) return;
            const inBody = bodyEl && bodyEl.contains(e.target);
            canDrag = !inBody || bodyEl.scrollTop <= 0;
            startY = e.touches[0].clientY;
            currentY = 0;
            startTime = Date.now();
            isDragging = false;
        }, { passive: true });

        moreOffcanvas.addEventListener('touchmove', function(e) {
            if (!canDrag || e.touches.length !== 1) return;
            const deltaY = e.touches[0].clientY - startY;

            if (!isDragging) {
                if (deltaY > 6) {
                    isDragging = true;
                    moreOffcanvas.style.transition = 'none';
                } else if (deltaY < -6) {
                    canDrag = false;
                    return;
                } else {
                    return;
                }
            }

            currentY = Math.max(0, deltaY);
            moreOffcanvas.style.transform = 'translateY(' + currentY + 'px)';

            const backdrop = document.querySelector('.offcanvas-backdrop.show');
            if (backdrop) {
                const ratio = Math.min(1, currentY / Math.max(1, moreOffcanvas.offsetHeight));
                backdrop.style.transition = 'none';
                backdrop.style.opacity = String(Math.max(0.05, 0.5 * (1 - ratio)));
            }

            if (e.cancelable) {
                e.preventDefault();
            }
        }, { passive: false });

        function endSwipe() {
            if (!isDragging) {
                canDrag = false;
                return;
            }
            isDragging = false;
            canDrag = false;

            const elapsed = Math.max(1, Date.now() - startTime);
            const velocity = currentY / elapsed;
            const threshold = Math.min(110, moreOffcanvas.offsetHeight * 0.28);

            moreOffcanvas.style.transition = '';
            const backdrop = document.querySelector('.offcanvas-backdrop');
            if (backdrop) {
                backdrop.style.transition = '';
                backdrop.style.opacity = '';
            }

            if (currentY > threshold || velocity > 0.45) {
                moreOffcanvas.style.transform = 'translateY(100%)';
                if (window.bootstrap && window.bootstrap.Offcanvas) {
                    window.bootstrap.Offcanvas.getOrCreateInstance(moreOffcanvas).hide();
                } else {
                    moreOffcanvas.classList.remove('show');
                }
            } else {
                moreOffcanvas.style.transform = '';
            }
            currentY = 0;
        }

        moreOffcanvas.addEventListener('touchend', endSwipe, { passive: true });
        moreOffcanvas.addEventListener('touchcancel', endSwipe, { passive: true });
        moreOffcanvas.addEventListener('hidden.bs.offcanvas', function() {
            moreOffcanvas.style.transform = '';
            moreOffcanvas.style.transition = '';
        });
    });
</script>

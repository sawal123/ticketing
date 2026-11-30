/**
 * Admin Panel Javascript
 * Idempotent across initial load, Livewire morphs, and wire:navigate transitions.
 */
(function () {
    function renderLucideIconsNow() {
        window.__gotikLucideRenderScheduled = false;
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    function scheduleLucideIcons() {
        if (typeof lucide === 'undefined' || window.__gotikLucideRenderScheduled) {
            return;
        }

        window.__gotikLucideRenderScheduled = true;
        requestAnimationFrame(renderLucideIconsNow);
    }

    function updateThemeIcons() {
        var isDark = document.documentElement.classList.contains('dark');
        var sun = document.getElementById('iconSun');
        var moon = document.getElementById('iconMoon');
        if (sun) sun.classList.toggle('hidden', !isDark);
        if (moon) moon.classList.toggle('hidden', isDark);
    }

    function initTheme() {
        var saved = localStorage.getItem('theme');
        var prefers = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (saved === 'dark' || (!saved && prefers)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
        updateThemeIcons();
    }

    function bindLivewireLucideHooks() {
        if (window.__gotikLucideHooksBound || typeof Livewire === 'undefined') {
            return;
        }

        window.__gotikLucideHooksBound = true;

        Livewire.hook('morph.updated', function () {
            scheduleLucideIcons();
        });

        Livewire.hook('morph.added', function () {
            scheduleLucideIcons();
        });
    }

    window.openSidebar = function () {
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        if (sidebar && overlay) {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden', 'opacity-0', 'pointer-events-none');
            overlay.classList.add('opacity-100');
            document.body.style.overflow = 'hidden';
        }
    };

    window.closeSidebar = function () {
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        if (sidebar && overlay) {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('opacity-0', 'pointer-events-none');
            overlay.classList.remove('opacity-100');
            setTimeout(function () {
                overlay.classList.add('hidden');
            }, 300);
            document.body.style.overflow = '';
        }
    };

    window.setActiveSidebar = function (el) {
        document.querySelectorAll('.sidebar-link').forEach(function (link) {
            link.classList.remove('active');
        });
        if (el) el.classList.add('active');
    };

    window.toggleTheme = function () {
        var html = document.documentElement;
        html.classList.toggle('dark');
        var isDark = html.classList.contains('dark');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        updateThemeIcons();
    };

    window.toggleProfileDropdown = function () {
        var dropdown = document.getElementById('profileDropdown');
        var chevron = document.getElementById('chevronProfile');
        if (dropdown) {
            dropdown.classList.toggle('active');
            if (chevron) {
                chevron.style.transform = dropdown.classList.contains('active') ? 'rotate(180deg)' : 'rotate(0deg)';
            }
        }
    };

    window.initAdminShell = function () {
        initTheme();
        bindLivewireLucideHooks();
        renderLucideIconsNow();
        scheduleLucideIcons();

        var overlay = document.getElementById('sidebarOverlay');
        if (overlay) {
            overlay.onclick = window.closeSidebar;
        }
    };

    if (!window.__gotikAdminListenersBound) {
        window.__gotikAdminListenersBound = true;

        document.addEventListener('livewire:init', bindLivewireLucideHooks);
        document.addEventListener('livewire:navigated', window.initAdminShell);

        document.addEventListener('alpine:navigating', function (e) {
            if (e.detail && typeof e.detail.onSwap === 'function') {
                e.detail.onSwap(function () {
                    window.initAdminShell();
                });
            }
        });

        window.addEventListener('open-modal', function () {
            scheduleLucideIcons();
            setTimeout(renderLucideIconsNow, 40);
        });

        document.addEventListener('click', function (e) {
            var profileBtn = document.getElementById('profileBtn');
            var dropdown = document.getElementById('profileDropdown');
            if (profileBtn && dropdown && !profileBtn.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.remove('active');
                var chevron = document.getElementById('chevronProfile');
                if (chevron) chevron.style.transform = 'rotate(0deg)';
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', window.initAdminShell);
    } else {
        window.initAdminShell();
    }
})();

<div class="tanya-agent-shell rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm overflow-hidden"
    x-data="{
        historyOpenMobile: false,
        scrollToBottom() {
            const doScroll = () => {
                const el = this.$refs.chatScroll;
                if (el) {
                    el.scrollTop = el.scrollHeight;
                }
                if (window.lucide) {
                    window.lucide.createIcons();
                }
            };
            doScroll();
            this.$nextTick(() => {
                doScroll();
                requestAnimationFrame(doScroll);
                setTimeout(doScroll, 60);
                setTimeout(doScroll, 180);
            });
        }
    }"
    x-init="scrollToBottom()"
    x-on:tanya-agent-scroll.window="scrollToBottom()">

    <!-- Mobile Backdrop for Obrolan Drawer -->
    <div x-show="historyOpenMobile" x-cloak x-on:click="historyOpenMobile = false"
        class="fixed inset-0 bg-slate-900/40 z-30 lg:hidden"></div>

    <!-- Left History Panel: ONLY Obrolan Baru & Obrolan -->
    <aside :class="historyOpenMobile ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="tanya-agent-history border-r border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 transition-transform duration-200">
        <div class="p-3">
            <button type="button" wire:click="startNewChat" x-on:click="historyOpenMobile = false"
                class="w-full flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-800 dark:text-slate-100 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 shadow-sm hover:border-indigo-400 hover:text-indigo-600 dark:hover:border-indigo-500 dark:hover:text-indigo-300 transition-all">
                <i data-lucide="plus" class="w-4 h-4 text-slate-600 dark:text-slate-300"></i>
                <span>Obrolan baru</span>
            </button>
        </div>

        <div class="px-4 pt-2 pb-2 flex items-center justify-between border-t border-slate-200 dark:border-slate-700">
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Obrolan</span>
            <div class="flex items-center gap-1">
                <button type="button" wire:click="toggleSearch" title="Cari obrolan"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-white dark:hover:bg-slate-800 transition-colors">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </button>
                <button type="button" wire:click="toggleSort" title="Urutkan obrolan"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-white dark:hover:bg-slate-800 transition-colors">
                    <i data-lucide="list-filter" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        @if ($showSearch)
            <div class="px-3 pb-2">
                <input type="text" wire:model.live.debounce.250ms="conversationSearch"
                    placeholder="Cari riwayat obrolan..."
                    class="w-full px-3 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
        @endif

        <div class="flex-1 overflow-y-auto px-2 pb-4 space-y-1 custom-scrollbar">
            @forelse ($conversations as $conv)
                <div class="group flex items-center gap-1 rounded-xl px-2.5 py-2 transition-colors {{ $activeConversationUid === $conv->uid ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 shadow-sm border border-slate-200 dark:border-slate-700' : 'text-slate-700 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-800' }}">
                    <button type="button" wire:click="selectConversation('{{ $conv->uid }}')"
                        x-on:click="historyOpenMobile = false"
                        class="flex-1 text-left text-xs font-medium truncate py-1"
                        title="{{ $conv->title }}">
                        {{ $conv->title }}
                    </button>
                    <button type="button" wire:click="confirmDeleteConversation('{{ $conv->uid }}')"
                        title="Hapus obrolan"
                        class="opacity-70 lg:opacity-0 group-hover:opacity-100 p-1 rounded-md text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 transition-opacity flex-shrink-0">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
            @empty
                <div class="px-3 py-6 text-center text-xs text-slate-400 dark:text-slate-500">
                    Belum ada riwayat obrolan.
                </div>
            @endforelse
        </div>
    </aside>

    <!-- Right Main Chat Workspace -->
    <section class="tanya-agent-main bg-white dark:bg-slate-800">
        <!-- Minimal Top Action Bar -->
        <div class="flex items-center justify-between px-4 sm:px-6 py-3 border-b border-slate-100 dark:border-slate-700 lg:border-b-0">
            <div class="flex items-center gap-2">
                <button type="button" x-on:click="historyOpenMobile = true"
                    class="lg:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700">
                    <i data-lucide="panel-left" class="w-4 h-4"></i>
                    <span>Obrolan</span>
                </button>
                @if ($activeConversation)
                    <span class="hidden sm:inline-block text-xs font-semibold text-slate-500 dark:text-slate-400 truncate max-w-md">
                        {{ $activeConversation->title }}
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-1.5">
                @if ($activeConversation)
                    <button type="button" wire:click="startNewChat" title="Obrolan baru"
                        class="p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                        <i data-lucide="square-pen" class="w-4 h-4"></i>
                    </button>
                @endif
            </div>
        </div>

        @if ($errorMessage)
            <div class="mx-4 sm:mx-8 mt-2 px-4 py-3 rounded-xl bg-rose-50 dark:bg-rose-900/25 border border-rose-200 dark:border-rose-800 text-xs text-rose-700 dark:text-rose-300 flex items-center justify-between gap-3">
                <span>{{ $errorMessage }}</span>
                <button type="button" wire:click="$set('errorMessage', null)" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-200 font-bold">&times;</button>
            </div>
        @endif

        @if ($messages->isEmpty())
            <!-- Welcome Empty State (Image 2 Style) -->
            <div class="flex-1 flex flex-col items-center justify-center px-4 sm:px-8 py-8">
                <div class="w-full max-w-2xl flex flex-col items-center text-center space-y-6">
                    <div class="tanya-agent-orb tanya-agent-orb-lg" aria-hidden="true">
                        <span class="tanya-agent-eye"></span>
                        <span class="tanya-agent-eye"></span>
                    </div>

                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">
                        Ada yang bisa dibantu, {{ $tenantUser->name }}?
                    </h2>

                    <!-- Centered Composer -->
                    <form wire:submit.prevent="sendPrompt" x-on:submit="setTimeout(() => scrollToBottom(), 40)" class="w-full text-left">
                        <div class="tanya-agent-composer rounded-2xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 shadow-sm p-4">
                            <textarea wire:model="messageInput"
                                rows="2"
                                x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.sendPrompt(); setTimeout(() => scrollToBottom(), 40); }"
                                placeholder="Tanyakan tentang event, manajemen tiket, MOU, transaksi, atau penarikan saldo..."
                                class="w-full px-3 py-2 bg-transparent text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none"></textarea>

                            <div class="flex items-center justify-between gap-2 pt-2 mt-1 border-t border-slate-100 dark:border-slate-800">
                                <span class="inline-flex items-center gap-2 text-xs text-slate-400 dark:text-slate-500">
                                    <i data-lucide="shield-check" class="w-4 h-4 text-indigo-500"></i>
                                    <span>Khusus data &amp; dashboard {{ $tenantUser->name }}</span>
                                </span>

                                <button type="submit"
                                    wire:loading.attr="disabled"
                                    wire:target="sendPrompt"
                                    class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white transition-colors flex-shrink-0"
                                    title="Kirim pertanyaan">
                                    <span wire:loading.remove wire:target="sendPrompt">
                                        <i data-lucide="arrow-up" class="w-4 h-4"></i>
                                    </span>
                                    <span wire:loading wire:target="sendPrompt" class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                                </button>
                            </div>
                        </div>
                        @error('messageInput')
                            <p class="text-xs text-rose-500 mt-1.5 ml-1">{{ $message }}</p>
                        @enderror
                    </form>

                    <!-- Subtle Quick Topics -->
                    <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                        <button type="button" wire:click="sendPrompt('Berapa total penjualan tiket, omzet, dan saldo tersedia saya saat ini?')"
                            wire:loading.attr="disabled" wire:target="sendPrompt"
                            class="px-3 py-1.5 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/40 hover:text-indigo-700 dark:hover:text-indigo-300 transition-colors">
                            Omzet &amp; saldo saya
                        </button>
                        <button type="button" wire:click="sendPrompt('Bagaimana status MOU dan verifikasi dokumen event saya?')"
                            wire:loading.attr="disabled" wire:target="sendPrompt"
                            class="px-3 py-1.5 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/40 hover:text-indigo-700 dark:hover:text-indigo-300 transition-colors">
                            Status MOU event
                        </button>
                        <button type="button" wire:click="sendPrompt('Rekap stok, kategori tiket, dan promo yang sedang aktif di event saya.')"
                            wire:loading.attr="disabled" wire:target="sendPrompt"
                            class="px-3 py-1.5 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/40 hover:text-indigo-700 dark:hover:text-indigo-300 transition-colors">
                            Stok &amp; manajemen tiket
                        </button>
                        <button type="button" wire:click="sendPrompt('Jelaskan cara mengaktifkan denah kursi per kategori dan mengatur Early Bird / Flash Sale.')"
                            wire:loading.attr="disabled" wire:target="sendPrompt"
                            class="px-3 py-1.5 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/40 hover:text-indigo-700 dark:hover:text-indigo-300 transition-colors">
                            Panduan Denah Kursi &amp; Promo
                        </button>
                    </div>
                </div>
            </div>
        @else
            <!-- Active Conversation Messages -->
            <div id="tanya-agent-chat-scroll" x-ref="chatScroll" x-init="scrollToBottom()" class="relative flex-1 overflow-y-auto px-4 sm:px-8 py-5 space-y-5 custom-scrollbar">
                <div class="max-w-3xl mx-auto space-y-5">
                    @foreach ($messages as $msg)
                        @if ($msg->role === \App\Models\TenantAiMessage::ROLE_USER)
                            <div wire:key="ai-msg-{{ $msg->id }}" class="flex justify-end">
                                <div class="max-w-xl rounded-2xl rounded-tr-sm bg-slate-100 dark:bg-slate-700 px-4 py-3 text-sm text-slate-800 dark:text-slate-100 whitespace-pre-line leading-relaxed">
                                    {{ $msg->content }}
                                </div>
                            </div>
                        @else
                            <div wire:key="ai-msg-{{ $msg->id }}" class="flex items-start gap-3">
                                <span class="tanya-agent-orb tanya-agent-orb-sm mt-0.5 flex-shrink-0" aria-hidden="true">
                                    <span class="tanya-agent-eye"></span>
                                    <span class="tanya-agent-eye"></span>
                                </span>
                                <div class="flex-1 min-w-0 space-y-1.5">
                                    <div class="text-sm text-slate-700 dark:text-slate-200 space-y-1.5">
                                        {!! $this->formatMessageHtml($msg->content, $primaryEventUid) !!}
                                    </div>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500">
                                        {{ strtoupper((string) ($msg->provider ?: 'AI')) }}
                                        @if ($msg->created_at)
                                            &middot; {{ $msg->created_at->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                        @endif
                                    </p>
                                </div>
                            </div>
                        @endif
                    @endforeach

                    <!-- Pending Assistant Loader (aligned horizontally via wire:loading.flex) -->
                    <div wire:loading.flex wire:target="sendPrompt" style="display: none;" class="items-center gap-3">
                        <span class="tanya-agent-orb tanya-agent-orb-sm flex-shrink-0" aria-hidden="true">
                            <span class="tanya-agent-eye"></span>
                            <span class="tanya-agent-eye"></span>
                        </span>
                        <div class="inline-flex items-center gap-2 rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 px-4 py-2.5 text-xs text-slate-600 dark:text-slate-300">
                            <span class="inline-block w-4 h-4 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin flex-shrink-0"></span>
                            <span>Tanya Agent sedang menganalisis data Anda...</span>
                        </div>
                    </div>
                    <div x-ref="chatBottom" class="h-px w-full" aria-hidden="true"></div>
                </div>
            </div>

            <!-- Pinned Bottom Composer -->
            <div class="px-4 sm:px-8 pt-3 pb-3 border-t border-slate-100 dark:border-slate-700 bg-white dark:bg-slate-800">
                <form wire:submit.prevent="sendPrompt" x-on:submit="setTimeout(() => scrollToBottom(), 40)" class="max-w-3xl mx-auto">
                    <div class="tanya-agent-composer rounded-2xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-900 px-4 py-3 flex items-end gap-3">
                        <textarea wire:model="messageInput"
                            rows="2"
                            x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.sendPrompt(); setTimeout(() => scrollToBottom(), 40); }"
                            placeholder="Tulis pertanyaan lanjutan..."
                            class="flex-1 px-3 py-2 bg-transparent text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none"></textarea>
                        <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="sendPrompt"
                            class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white transition-colors flex-shrink-0"
                            title="Kirim pesan">
                            <span wire:loading.remove wire:target="sendPrompt">
                                <i data-lucide="arrow-up" class="w-4 h-4"></i>
                            </span>
                            <span wire:loading wire:target="sendPrompt" class="inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        </button>
                    </div>
                    @error('messageInput')
                        <p class="text-xs text-rose-500 mt-1 ml-1">{{ $message }}</p>
                    @enderror
                </form>
            </div>
        @endif

        <div class="px-4 py-2 text-center text-[11px] text-slate-400 dark:text-slate-500">
            AI dapat membuat kesalahan. Periksa kembali data penting di dashboard.
        </div>
    </section>

    <x-admin.modal-delete name="delete-ai-conversation-modal" title="Hapus Obrolan"
        message="Apakah Anda yakin ingin menghapus riwayat obrolan ini?">
        <x-admin.button type="button" variant="danger" wire:click="deleteConversation" loadingTarget="deleteConversation" class="w-full justify-center py-3">
            Ya, Hapus Obrolan
        </x-admin.button>
    </x-admin.modal-delete>
</div>

@script
<script>
    const scrollTanyaAgentBottom = () => {
        const apply = () => {
            const container = document.getElementById('tanya-agent-chat-scroll');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
            if (window.lucide) {
                window.lucide.createIcons();
            }
        };

        apply();
        requestAnimationFrame(apply);
        setTimeout(apply, 60);
        setTimeout(apply, 180);
    };

    $wire.on('tanya-agent-scroll', scrollTanyaAgentBottom);
    Livewire.hook('morphed', ({ component }) => {
        if (component && component.id === $wire.__instance.id) {
            scrollTanyaAgentBottom();
        }
    });
</script>
@endscript

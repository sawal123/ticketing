<?php

namespace App\Livewire\Dashboard;

use App\Models\Event;
use App\Models\TenantAiConversation;
use App\Models\User;
use App\Services\Ai\TenantAiChatService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;
use Throwable;

class TanyaAgent extends Component
{
    #[Layout('layouts.unified')]
    public ?string $activeConversationUid = null;

    public string $messageInput = '';

    public string $conversationSearch = '';

    public bool $showSearch = false;

    public bool $sortAscending = false;

    public ?string $errorMessage = null;

    public ?string $deletingConversationUid = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'penyewa', 403);

        $requestedUid = trim((string) request()->query('c', ''));
        if ($requestedUid !== '') {
            $existing = TenantAiConversation::query()
                ->where('uid', $requestedUid)
                ->where('user_uid', $user->uid)
                ->first();

            if ($existing) {
                $this->activeConversationUid = $existing->uid;
            }
        }
    }

    public function startNewChat(): void
    {
        $this->authorizeTenant();
        $this->activeConversationUid = null;
        $this->messageInput = '';
        $this->errorMessage = null;
    }

    public function selectConversation(string $uid): void
    {
        $user = $this->authorizeTenant();

        $conversation = TenantAiConversation::query()
            ->where('uid', $uid)
            ->where('user_uid', $user->uid)
            ->firstOrFail();

        $this->activeConversationUid = $conversation->uid;
        $this->errorMessage = null;
        $this->dispatch('tanya-agent-scroll');
    }

    public function toggleSearch(): void
    {
        $this->authorizeTenant();
        $this->showSearch = ! $this->showSearch;
        if (! $this->showSearch) {
            $this->conversationSearch = '';
        }
    }

    public function toggleSort(): void
    {
        $this->authorizeTenant();
        $this->sortAscending = ! $this->sortAscending;
    }

    public function confirmDeleteConversation(string $uid): void
    {
        $user = $this->authorizeTenant();

        $conversation = TenantAiConversation::query()
            ->where('uid', $uid)
            ->where('user_uid', $user->uid)
            ->firstOrFail();

        $this->deletingConversationUid = $conversation->uid;
        $this->dispatch('open-modal', name: 'delete-ai-conversation-modal');
    }

    public function deleteConversation(): void
    {
        $user = $this->authorizeTenant();

        if (! $this->deletingConversationUid) {
            return;
        }

        $conversation = TenantAiConversation::query()
            ->where('uid', $this->deletingConversationUid)
            ->where('user_uid', $user->uid)
            ->firstOrFail();

        $deletedUid = $conversation->uid;
        $conversation->delete();

        $this->deletingConversationUid = null;
        if ($this->activeConversationUid === $deletedUid) {
            $this->activeConversationUid = null;
        }

        $this->dispatch('close-modal', name: 'delete-ai-conversation-modal');
    }

    public function sendPrompt(?string $preset = null): void
    {
        $user = $this->authorizeTenant();
        $this->errorMessage = null;

        if ($preset !== null) {
            $this->messageInput = $preset;
        }

        $this->validate([
            'messageInput' => 'required|string|min:1|max:2000',
        ], [
            'messageInput.required' => 'Ketik pertanyaan terlebih dahulu.',
            'messageInput.max' => 'Pertanyaan maksimal 2000 karakter.',
        ]);

        $prompt = trim($this->messageInput);
        $this->messageInput = '';

        $conversation = null;
        $isNewConversation = false;

        if ($this->activeConversationUid) {
            $conversation = TenantAiConversation::query()
                ->where('uid', $this->activeConversationUid)
                ->where('user_uid', $user->uid)
                ->first();
        }

        if (! $conversation) {
            $conversation = TenantAiConversation::create([
                'uid' => (string) Str::uuid(),
                'user_uid' => $user->uid,
                'title' => 'Obrolan Baru',
                'last_message_at' => now(),
            ]);
            $isNewConversation = true;
        }

        try {
            app(TenantAiChatService::class)->sendMessage($user, $conversation, $prompt);
            $this->activeConversationUid = $conversation->uid;
            $this->dispatch('tanya-agent-scroll');
        } catch (InvalidArgumentException|RuntimeException $e) {
            if ($isNewConversation && $conversation->messages()->count() === 0) {
                $conversation->forceDelete();
            }

            $this->messageInput = $prompt;
            $this->errorMessage = $e->getMessage();
        } catch (Throwable $e) {
            if ($isNewConversation && $conversation->messages()->count() === 0) {
                $conversation->forceDelete();
            }

            Log::error('TanyaAgent unexpected error', [
                'user_uid' => $user->uid,
                'exception' => $e::class,
                'message' => Str::limit($e->getMessage(), 200),
            ]);

            $this->messageInput = $prompt;
            $this->errorMessage = 'Terjadi gangguan sementara saat memproses pertanyaan Anda. Silakan coba lagi.';
        }
    }

    public function formatMessageHtml(string $content, ?string $primaryEventUid = null): string
    {
        $escaped = e($content);
        $protectedTokens = [];

        $protect = function (string $replacement) use (&$protectedTokens): string {
            $token = '@@TANYA_TOKEN_'.count($protectedTokens).'@@';
            $protectedTokens[$token] = $replacement;

            return $token;
        };

        $linkClass = 'font-semibold text-indigo-600 dark:text-indigo-400 underline underline-offset-2 hover:text-indigo-700 dark:hover:text-indigo-300';

        // 1. Render safe Markdown links pointing strictly to internal /dashboard routes
        $escaped = preg_replace_callback(
            '/\[([^\]]+)\]\((\/dashboard(?:\/[A-Za-z0-9\-_\/?=&#%+]*)?)\)/',
            function (array $match) use ($protect, $linkClass) {
                $label = preg_replace('/\*\*([^\*\n]+)\*\*/', '<strong>$1</strong>', $match[1]) ?? $match[1];
                $url = str_replace('&amp;', '&', $match[2]);

                if (str_starts_with($url, '//') || ! str_starts_with($url, '/dashboard')) {
                    return $match[1];
                }

                return $protect('<a href="'.e($url).'" wire:navigate class="'.$linkClass.'">'.$label.'</a>');
            },
            $escaped
        ) ?? $escaped;

        // 2. Inline code (protected before phrase auto-linking)
        $escaped = preg_replace_callback(
            '/`([^`\n]+)`/',
            fn (array $match) => $protect('<code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-indigo-700 dark:text-indigo-300 text-xs font-mono">'.$match[1].'</code>'),
            $escaped
        ) ?? $escaped;

        // 3. Auto-link key dashboard actions/menus outside already-protected links/code
        $tiketUrl = $primaryEventUid ? "/dashboard/event/{$primaryEventUid}?activeTab=tiket" : '/dashboard/event';
        $seatMapUrl = $primaryEventUid ? "/dashboard/event/{$primaryEventUid}?activeTab=seat-map" : '/dashboard/event';
        $mouUrl = $primaryEventUid ? "/dashboard/event/{$primaryEventUid}?activeTab=mou" : '/dashboard/event';
        $transaksiUrl = $primaryEventUid ? "/dashboard/event/{$primaryEventUid}?activeTab=transaksi" : '/dashboard/event';

        $autoLinks = [
            'Upload Signed MOU' => $mouUrl,
            'Tab Manajemen Tiket' => $tiketUrl,
            'Manajemen Tiket' => $tiketUrl,
            'Tambah Kategori' => $tiketUrl,
            'Buat Tiket Baru' => $tiketUrl,
            'Denah Kursi' => $seatMapUrl,
            'Tab MOU' => $mouUrl,
            'MOU Event' => $mouUrl,
            'Tab Transaksi' => $transaksiUrl,
            'Menu Transaksi' => $transaksiUrl,
            'Buat Event Baru' => '/dashboard/event/create',
            'Menu Event' => '/dashboard/event',
            'Penarikan Saldo' => '/dashboard/penarikan',
            'Menu Voucher' => '/dashboard/voucher',
            'Menu Partner' => '/dashboard/partner',
            'Menu Staff' => '/dashboard/staff-index',
            'Pengaturan Akun' => '/dashboard/settings',
        ];

        uksort($autoLinks, fn (string $a, string $b) => strlen($b) <=> strlen($a));

        foreach ($autoLinks as $phrase => $url) {
            $pattern = '/(?<![A-Za-z0-9_])(\*\*'.preg_quote($phrase, '/').'\*\*|'.preg_quote($phrase, '/').')(?![A-Za-z0-9_])/i';
            $escaped = preg_replace_callback(
                $pattern,
                function (array $match) use ($protect, $linkClass, $url) {
                    $label = preg_replace('/\*\*([^\*\n]+)\*\*/', '$1', $match[1]) ?? $match[1];

                    return $protect('<a href="'.e($url).'" wire:navigate class="'.$linkClass.'">'.$label.'</a>');
                },
                $escaped
            ) ?? $escaped;
        }

        // 4. Bold and italic text
        $escaped = preg_replace('/\*\*([^\*\n]+)\*\*/', '<strong class="font-semibold text-slate-900 dark:text-white">$1</strong>', $escaped) ?? $escaped;
        $escaped = preg_replace('/(?<!\*)\*([^\*\n]+)\*(?!\*)/', '<em class="italic">$1</em>', $escaped) ?? $escaped;

        $lines = preg_split("/\r\n|\n|\r/", $escaped) ?: [];
        $html = [];
        $inList = false;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (preg_match('/^---{1,}$/', $trimmed)) {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }
                $html[] = '<hr class="my-3 border-slate-200 dark:border-slate-700">';
            } elseif (preg_match('/^#{2,4}\s+(.+)$/', $trimmed, $heading)) {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }
                $html[] = '<h4 class="font-bold text-slate-900 dark:text-white mt-3 mb-1">'.$heading[1].'</h4>';
            } elseif (preg_match('/^([-*]|\d+\.)\s+(.+)$/', $trimmed, $m)) {
                if (! $inList) {
                    $html[] = '<ul class="list-disc pl-5 space-y-1 my-1.5">';
                    $inList = true;
                }
                $html[] = '<li>'.$m[2].'</li>';
            } else {
                if ($inList) {
                    $html[] = '</ul>';
                    $inList = false;
                }

                if ($trimmed === '') {
                    $html[] = '<div class="h-2"></div>';
                } else {
                    $html[] = '<p class="leading-relaxed">'.$line.'</p>';
                }
            }
        }

        if ($inList) {
            $html[] = '</ul>';
        }

        $rendered = implode('', $html);

        return $protectedTokens !== [] ? strtr($rendered, $protectedTokens) : $rendered;
    }

    public function render()
    {
        $user = $this->authorizeTenant();

        $search = trim($this->conversationSearch);

        $conversations = TenantAiConversation::query()
            ->where('user_uid', $user->uid)
            ->when($search !== '', function ($query) use ($search) {
                $query->where('title', 'like', '%'.$search.'%');
            })
            ->orderBy('last_message_at', $this->sortAscending ? 'asc' : 'desc')
            ->orderBy('id', $this->sortAscending ? 'asc' : 'desc')
            ->limit(40)
            ->get();

        $activeConversation = null;
        $messages = collect();

        if ($this->activeConversationUid) {
            $activeConversation = TenantAiConversation::query()
                ->with('messages')
                ->where('uid', $this->activeConversationUid)
                ->where('user_uid', $user->uid)
                ->first();

            if ($activeConversation) {
                $messages = $activeConversation->messages;
            } else {
                $this->activeConversationUid = null;
            }
        }

        $primaryEventUid = Event::query()
            ->where('user_uid', $user->uid)
            ->orderByDesc('id')
            ->value('uid');

        return view('livewire.dashboard.tanya-agent', [
            'tenantUser' => $user,
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'messages' => $messages,
            'primaryEventUid' => $primaryEventUid,
        ]);
    }

    private function authorizeTenant(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->role === 'penyewa', 403);

        return $user;
    }
}

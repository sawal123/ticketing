<?php

namespace App\Services\Ai;

use App\Models\TenantAiConversation;
use App\Models\TenantAiMessage;
use App\Models\User;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class TenantAiChatService
{
    public function __construct(
        private TenantAiContextService $contextService,
    ) {}

    /**
     * Send a prompt on behalf of an authorized penyewa and persist both messages.
     *
     * @return array{content: string, provider: string, model: string}
     */
    public function sendMessage(User $tenant, TenantAiConversation $conversation, string $message): array
    {
        if ($tenant->role !== 'penyewa') {
            throw new InvalidArgumentException('Tanya Agent hanya tersedia untuk akun penyewa.');
        }

        if ($conversation->user_uid !== $tenant->uid) {
            throw new InvalidArgumentException('Obrolan tidak ditemukan untuk akun ini.');
        }

        $message = trim($message);
        if ($message === '') {
            throw new InvalidArgumentException('Pesan tidak boleh kosong.');
        }

        $rateLimitKey = 'tenant-ai-chat:'.$tenant->uid;
        if (RateLimiter::tooManyAttempts($rateLimitKey, 20)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            throw new RuntimeException("Terlalu banyak permintaan dalam 1 menit. Silakan tunggu {$seconds} detik lalu coba lagi.");
        }
        RateLimiter::hit($rateLimitKey, 60);

        $history = $conversation->messages()
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->reverse()
            ->values();

        $systemInstruction = $this->contextService->buildSystemInstruction($tenant, $message);

        $aiResult = $this->requestCompletion($systemInstruction, $history, $message);

        DB::transaction(function () use ($conversation, $message, $aiResult) {
            TenantAiMessage::create([
                'conversation_id' => $conversation->id,
                'role' => TenantAiMessage::ROLE_USER,
                'content' => $message,
            ]);

            TenantAiMessage::create([
                'conversation_id' => $conversation->id,
                'role' => TenantAiMessage::ROLE_ASSISTANT,
                'content' => $aiResult['content'],
                'provider' => $aiResult['provider'],
                'model' => $aiResult['model'],
            ]);

            if ($conversation->title === 'Obrolan Baru' || trim((string) $conversation->title) === '') {
                $conversation->title = Str::limit(preg_replace('/\s+/', ' ', $message) ?: 'Obrolan Baru', 65);
            }

            $conversation->last_message_at = now();
            $conversation->save();
        });

        return $aiResult;
    }

    /**
     * Try Gemini AI Studio first, then fall back to OpenAI if configured.
     *
     * @param  Collection<int, TenantAiMessage>  $history
     * @return array{content: string, provider: string, model: string}
     */
    private function requestCompletion(string $systemInstruction, $history, string $userMessage): array
    {
        $geminiKey = trim((string) config('services.gemini.api_key'));
        $openaiKey = trim((string) config('services.openai.api_key'));

        if ($geminiKey === '' && $openaiKey === '') {
            throw new RuntimeException('API Key AI belum dikonfigurasi. Tambahkan GEMINI_API_KEY (atau backup OPENAI_API_KEY) di file .env server.');
        }

        if ($geminiKey !== '') {
            try {
                return $this->callGemini($geminiKey, $systemInstruction, $history, $userMessage);
            } catch (Throwable $e) {
                Log::warning('TenantAiChatService: Gemini request failed, checking OpenAI backup.', [
                    'reason' => Str::limit($e->getMessage(), 180),
                    'has_openai_backup' => $openaiKey !== '',
                ]);

                if ($openaiKey === '') {
                    throw new RuntimeException('Layanan Gemini AI sedang sibuk atau mencapai batas kuota sementara. Silakan coba lagi beberapa saat.');
                }
            }
        }

        try {
            return $this->callOpenAi($openaiKey, $systemInstruction, $history, $userMessage);
        } catch (Throwable $e) {
            Log::warning('TenantAiChatService: OpenAI backup request failed.', [
                'reason' => Str::limit($e->getMessage(), 180),
            ]);

            throw new RuntimeException('Layanan AI utama dan cadangan sedang tidak tersedia atau mencapai batas kuota. Silakan coba beberapa saat lagi.');
        }
    }

    /**
     * @return array{content: string, provider: string, model: string}
     */
    private function callGemini(string $apiKey, string $systemInstruction, $history, string $userMessage): array
    {
        $configuredModel = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        $contents = [];
        foreach ($history as $item) {
            $role = $item->role === TenantAiMessage::ROLE_ASSISTANT ? 'model' : 'user';
            $text = (string) $item->content;
            if ($text === '') {
                continue;
            }

            if ($contents !== [] && $contents[count($contents) - 1]['role'] === $role) {
                $contents[count($contents) - 1]['parts'][0]['text'] .= "\n\n".$text;
            } else {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }

        if ($contents !== [] && $contents[count($contents) - 1]['role'] === 'user') {
            $contents[count($contents) - 1]['parts'][0]['text'] .= "\n\n".$userMessage;
        } else {
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => $userMessage]],
            ];
        }

        $candidateModels = array_values(array_unique(array_filter([
            $configuredModel,
            'gemini-3.5-flash-lite',
            'gemini-3.8-flash',
        ])));

        $lastError = 'Gemini request failed.';

        foreach ($candidateModels as $index => $model) {
            /** @var Response $response */
            $response = Http::timeout(35)
                ->acceptJson()
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->post("{$baseUrl}/models/{$model}:generateContent", [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemInstruction]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 1500,
                    ],
                ]);

            if (! $response->successful()) {
                $status = $response->status();
                $lastError = 'Gemini HTTP '.$status.' ('.$model.')';
                $hasMoreCandidates = $index < count($candidateModels) - 1;

                if ($hasMoreCandidates && in_array($status, [404, 429, 503], true)) {
                    continue;
                }

                throw new RuntimeException($lastError);
            }

            $parts = $response->json('candidates.0.content.parts');
            if (! is_array($parts)) {
                throw new RuntimeException('Gemini response missing candidates parts.');
            }

            $text = collect($parts)
                ->pluck('text')
                ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                ->implode("\n");

            if (trim($text) === '') {
                throw new RuntimeException('Gemini returned empty response.');
            }

            return [
                'content' => trim($text),
                'provider' => 'gemini',
                'model' => $model,
            ];
        }

        throw new RuntimeException($lastError);
    }

    /**
     * @return array{content: string, provider: string, model: string}
     */
    private function callOpenAi(string $apiKey, string $systemInstruction, $history, string $userMessage): array
    {
        $model = trim((string) config('services.openai.model', 'gpt-4o-mini')) ?: 'gpt-4o-mini';
        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');

        $messages = [
            ['role' => 'system', 'content' => $systemInstruction],
        ];

        foreach ($history as $item) {
            $messages[] = [
                'role' => $item->role === TenantAiMessage::ROLE_ASSISTANT ? 'assistant' : 'user',
                'content' => (string) $item->content,
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $userMessage,
        ];

        /** @var Response $response */
        $response = Http::timeout(35)
            ->acceptJson()
            ->withToken($apiKey)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.3,
                'max_tokens' => 1500,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('OpenAI HTTP '.$response->status());
        }

        $text = $response->json('choices.0.message.content');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('OpenAI returned empty response.');
        }

        return [
            'content' => trim($text),
            'provider' => 'openai',
            'model' => $model,
        ];
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\TanyaAgent;
use App\Models\Agreement;
use App\Models\Bank;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\Penarikan;
use App\Models\TenantAiConversation;
use App\Models\TenantAiMessage;
use App\Models\User;
use App\Services\Ai\TenantAiContextService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class TenantAiChatbotTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, array $overrides = []): User
    {
        return User::create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.Str::random(6).'@example.com',
            'password' => Hash::make('secret123'),
            'role' => $role,
        ], $overrides));
    }

    private function createEventWithTicket(User $owner, array $eventOverrides = [], array $hargaOverrides = []): array
    {
        $category = Category::firstOrCreate(
            ['slug' => 'konser'],
            ['name' => 'Konser']
        );

        $event = Event::create(array_merge([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event' => 'Event '.$owner->name,
            'alamat' => 'Jakarta',
            'tanggal' => now()->addDays(10)->format('Y-m-d'),
            'status' => 'active',
            'konfirmasi' => '1',
            'cover' => 'cover.jpg',
            'fee' => 0,
            'deskripsi' => 'Deskripsi event',
            'map' => '-',
            'pajak' => 0,
            'start_sale' => now()->subDay()->format('Y-m-d'),
            'slug' => 'event-'.Str::random(8),
            'mou_tier' => Event::MOU_TIER_FULL,
        ], $eventOverrides));

        $harga = Harga::create(array_merge([
            'uid' => $event->uid,
            'kategori' => 'VIP Pass',
            'qty' => 80,
            'sold_qty' => 20,
            'reserved_qty' => 0,
            'harga' => 250000,
            'status' => 'active',
        ], $hargaOverrides));

        return [$event, $harga];
    }

    public function test_tanya_agent_is_strictly_restricted_to_penyewa_role_and_shown_in_sidebar(): void
    {
        $penyewa = $this->createUser('penyewa', ['name' => 'Sawalinto']);
        $staff = $this->createUser('staff', ['parent_uid' => $penyewa->uid]);
        $admin = $this->createUser('admin');
        $buyer = $this->createUser('user');

        // Guest & non-penyewa cannot access /dashboard/tanya-agent or mount Livewire component
        $this->get(route('dashboard.tanya-agent'))->assertRedirect();
        $this->actingAs($staff)->get(route('dashboard.tanya-agent'))->assertForbidden();
        $this->actingAs($admin)->get(route('dashboard.tanya-agent'))->assertForbidden();
        $this->actingAs($buyer)->get(route('dashboard.tanya-agent'))->assertForbidden();

        Livewire::actingAs($staff)->test(TanyaAgent::class)->assertForbidden();
        Livewire::actingAs($admin)->test(TanyaAgent::class)->assertForbidden();
        Livewire::actingAs($buyer)->test(TanyaAgent::class)->assertForbidden();

        // Sidebar link visible for penyewa, hidden for staff on shared pages
        $this->actingAs($penyewa)
            ->get(route('dashboard.tanya-agent'))
            ->assertOk()
            ->assertSee('Tanya Agent')
            ->assertSee('Obrolan baru')
            ->assertSee('border-slate-300 dark:border-slate-600', false)
            ->assertSee('flex items-center gap-3 min-w-0', false)
            ->assertSee('Obrolan')
            ->assertSee('Ada yang bisa dibantu, Sawalinto?')
            ->assertDontSee('Otomatiskan daftar');

        $this->actingAs($staff)
            ->get(route('dashboard.event'))
            ->assertOk()
            ->assertDontSee('Tanya Agent');
    }

    public function test_gemini_primary_answers_using_strictly_scoped_tenant_data_without_leaking_other_tenants_or_pii(): void
    {
        $tenantA = $this->createUser('penyewa', ['name' => 'EO Alpha']);
        $tenantB = $this->createUser('penyewa', ['name' => 'EO Beta']);

        [$eventA, $hargaA] = $this->createEventWithTicket($tenantA, ['event' => 'Konser Alpha Jaya'], ['kategori' => 'Festival Alpha', 'harga' => 150000]);
        [$eventB] = $this->createEventWithTicket($tenantB, ['event' => 'Konser Beta Rahasia'], ['kategori' => 'Rahasia Beta', 'harga' => 999000]);

        Agreement::create([
            'uid' => (string) Str::uuid(),
            'event_uid' => $eventA->uid,
            'tenant_user_uid' => $tenantA->uid,
            'type' => Agreement::TYPE_MOU,
            'version' => 1,
            'document_number' => 'MOU-ALPHA-001',
            'status' => Agreement::STATUS_READY,
            'signed_review_status' => Agreement::SIGNED_REVIEW_PENDING,
        ]);

        Bank::create([
            'uid' => (string) Str::uuid(),
            'uid_user' => $tenantA->uid,
            'nama' => 'EO Alpha Corp',
            'bank' => 'BCA',
            'norek' => '1234569988',
        ]);

        Penarikan::create([
            'uid' => 'WD-ALPHA-01',
            'uid_user' => $tenantA->uid,
            'amount' => 100000,
            'status' => Penarikan::STATUS_PROCESSING,
            'bank_name' => 'BCA',
        ]);

        $cartA = Cart::create([
            'uid' => 'CART-ALPHA-1',
            'event_uid' => $eventA->uid,
            'invoice' => 'INV-ALPHA-777',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Budi Santoso Rahasia',
            'ticket_recipient_email' => 'budi.rahasia@gmail.com',
            'ticket_holder_phone' => '081234567890',
            'gross_amount' => 305000,
            'internet_fee' => 5000,
            'pajak' => 0,
        ]);

        HargaCart::create([
            'uid' => $cartA->uid,
            'event_uid' => $eventA->uid,
            'harga_id' => $hargaA->id,
            'kategori_harga' => 'Festival Alpha',
            'quantity' => 2,
            'harga_ticket' => 150000,
            'disc' => 0,
            'orderBy' => 1,
        ]);

        Cart::create([
            'uid' => 'CART-BETA-9',
            'event_uid' => $eventB->uid,
            'invoice' => 'INV-BETA-SECRET',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_recipient_email' => 'beta-buyer@example.com',
            'gross_amount' => 999000,
        ]);

        // Verify scoped snapshot directly
        $snapshot = app(TenantAiContextService::class)->buildTenantSnapshot($tenantA, 'cek INV-ALPHA-777');
        $encoded = json_encode($snapshot);

        $this->assertStringContainsString('Konser Alpha Jaya', $encoded);
        $this->assertStringContainsString('MOU-ALPHA-001', $encoded);
        $this->assertStringContainsString('INV-ALPHA-777', $encoded);
        $this->assertStringContainsString('******9988', $encoded);
        $this->assertStringNotContainsString('1234569988', $encoded);
        $this->assertStringNotContainsString('Konser Beta Rahasia', $encoded);
        $this->assertStringNotContainsString('INV-BETA-SECRET', $encoded);
        $this->assertStringNotContainsString('budi.rahasia@gmail.com', $encoded);
        $this->assertStringNotContainsString('081234567890', $encoded);

        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.gemini.model', 'gemini-2.5-flash');
        Config::set('services.openai.api_key', 'test-openai-key');

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent' => Http::response([
                'error' => ['message' => 'Model retired'],
            ], 404),
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => "**Ringkasan Event Alpha:**\n- Transaksi `INV-ALPHA-777` berstatus **SUCCESS** senilai Rp 300.000.",
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $component = Livewire::actingAs($tenantA)
            ->test(TanyaAgent::class)
            ->set('messageInput', 'Cek transaksi INV-ALPHA-777 dan status MOU saya')
            ->call('sendPrompt')
            ->assertHasNoErrors();

        Http::assertSent(function ($request) {
            $body = $request->data();
            $systemText = (string) ($body['systemInstruction']['parts'][0]['text'] ?? '');

            return str_contains($request->url(), 'generativelanguage.googleapis.com')
                && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
                && str_contains($systemText, 'Konser Alpha Jaya')
                && str_contains($systemText, 'MOU-ALPHA-001')
                && str_contains($systemText, 'RESPONS PERCAKAPAN & BASA-BASI YANG NATURAL')
                && ! str_contains($systemText, 'Konser Beta Rahasia');
        });

        $conversation = TenantAiConversation::where('user_uid', $tenantA->uid)->firstOrFail();
        $this->assertSame('Cek transaksi INV-ALPHA-777 dan status MOU saya', $conversation->title);

        $assistantMsg = TenantAiMessage::where('conversation_id', $conversation->id)
            ->where('role', TenantAiMessage::ROLE_ASSISTANT)
            ->firstOrFail();

        $this->assertSame('gemini', $assistantMsg->provider);
        $this->assertSame('gemini-3.5-flash-lite', $assistantMsg->model);
        $this->assertStringContainsString('INV-ALPHA-777', $assistantMsg->content);
        $component->assertSet('activeConversationUid', $conversation->uid)
            ->assertSee('wire:loading.flex', false)
            ->assertSee('id="tanya-agent-chat-scroll"', false)
            ->assertSee('scrollToBottom()', false)
            ->assertDontSee('doScroll(); requestAnimationFrame', false);
    }

    public function test_automatically_falls_back_to_openai_when_gemini_fails(): void
    {
        $tenant = $this->createUser('penyewa', ['name' => 'EO Fallback']);
        $this->createEventWithTicket($tenant, ['event' => 'Festival Cadangan']);

        Config::set('services.gemini.api_key', 'test-gemini-key');
        Config::set('services.openai.api_key', 'test-openai-key');
        Config::set('services.openai.model', 'gpt-4o-mini');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Quota exceeded']], 429),
            'https://api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => 'Dijawab oleh OpenAI backup: event Festival Cadangan Anda aktif.',
                    ],
                ]],
            ], 200),
        ]);

        Livewire::actingAs($tenant)
            ->test(TanyaAgent::class)
            ->set('messageInput', 'Apakah event saya aktif?')
            ->call('sendPrompt')
            ->assertHasNoErrors()
            ->assertSee('Festival Cadangan');

        $assistantMsg = TenantAiMessage::where('role', TenantAiMessage::ROLE_ASSISTANT)->firstOrFail();
        $this->assertSame('openai', $assistantMsg->provider);
        $this->assertSame('gpt-4o-mini', $assistantMsg->model);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.openai.com/v1/chat/completions')
                && $request->hasHeader('Authorization', 'Bearer test-openai-key');
        });
    }

    public function test_prevents_cross_tenant_conversation_access_and_escapes_html_output(): void
    {
        $tenantA = $this->createUser('penyewa', ['name' => 'Tenant A']);
        $tenantB = $this->createUser('penyewa', ['name' => 'Tenant B']);

        $convA = TenantAiConversation::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenantA->uid,
            'title' => 'Obrolan Rahasia A',
            'last_message_at' => now(),
        ]);

        // Tenant B cannot select or delete Tenant A's conversation
        $this->expectException(ModelNotFoundException::class);
        try {
            Livewire::actingAs($tenantB)
                ->test(TanyaAgent::class)
                ->call('selectConversation', $convA->uid);
        } finally {
            $this->assertNotNull(TenantAiConversation::where('uid', $convA->uid)->first());
        }
    }

    public function test_tenant_can_delete_own_conversation_and_assistant_html_is_escaped(): void
    {
        $tenant = $this->createUser('penyewa', ['name' => 'Tenant Owner']);
        $conv = TenantAiConversation::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'title' => 'Diskusi Tiket',
            'last_message_at' => now(),
        ]);

        $component = new TanyaAgent;
        $formatted = $component->formatMessageHtml(
            "### Panduan Tiket\nKlik **Tambah Kategori** atau **Buat Tiket Baru** (*opsional*).\n---\nLihat [Tab MOU](/dashboard/event/ev-1?activeTab=mou) dan [Bad](https://evil.example) atau [XSS](javascript:alert(1)).\n<script>alert('xss')</script>\n- Item `VIP`",
            'ev-1'
        );

        $this->assertStringNotContainsString('<script>', $formatted);
        $this->assertStringContainsString('&lt;script&gt;', $formatted);
        $this->assertStringContainsString('<h4', $formatted);
        $this->assertStringContainsString('<em class="italic">opsional</em>', $formatted);
        $this->assertStringContainsString('<hr ', $formatted);
        $this->assertStringContainsString('href="/dashboard/event/ev-1?activeTab=tiket"', $formatted);
        $this->assertStringContainsString('href="/dashboard/event/ev-1?activeTab=mou"', $formatted);
        $this->assertStringNotContainsString('href="https://evil.example"', $formatted);
        $this->assertStringNotContainsString('href="javascript:alert(1)"', $formatted);
        $this->assertStringContainsString('<ul', $formatted);

        Livewire::actingAs($tenant)
            ->test(TanyaAgent::class)
            ->call('confirmDeleteConversation', $conv->uid)
            ->assertSet('deletingConversationUid', $conv->uid)
            ->call('deleteConversation')
            ->assertSet('deletingConversationUid', null);

        $this->assertSoftDeleted('tenant_ai_conversations', ['uid' => $conv->uid]);

        // Graceful message when neither Gemini nor OpenAI API key is configured
        Config::set('services.gemini.api_key', '');
        Config::set('services.openai.api_key', '');

        Livewire::actingAs($tenant)
            ->test(TanyaAgent::class)
            ->set('messageInput', 'Halo agent')
            ->call('sendPrompt')
            ->assertSee('API Key AI belum dikonfigurasi');
    }
}

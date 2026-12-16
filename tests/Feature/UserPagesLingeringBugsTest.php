<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\Landing;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Tickets\GateTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserPagesLingeringBugsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->withoutMiddleware([GlobalDataMiddleware::class, LogActivityMiddleware::class]);

        $defaultLanding = [(object) [
            'logo' => '',
            'icon' => '',
            'keyword' => '',
            'description' => '',
            'nodata_image' => '',
            'nodata_title' => '',
            'nodata_subtitle' => '',
        ]];

        View::share([
            'user' => null,
            'csrfToken' => 'test-csrf',
            'cari' => null,
            'logo' => $defaultLanding,
            'seo' => $defaultLanding,
            'contact' => collect(),
            'contactus' => collect(),
        ]);

        Landing::create([
            'description' => 'Gotik Ticketing',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.png',
            'icon' => 'icon.png',
        ]);
    }

    public function test_transaksi_page_uses_valid_pay_urls_gross_amount_and_accurate_filter_mappings(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user', ['email' => 'buyer-tx@example.test']);
        $event = $this->createEvent($organizer);
        $harga = $this->createHarga($event, 10, 100000);

        $reservedCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'is_guest' => false,
            'event_uid' => $event->uid,
            'invoice' => 'INV-RES-1',
            'status' => Cart::STATUS_RESERVED,
            'gross_amount' => 87500,
            'expires_at' => now()->addMinutes(10),
        ]);
        HargaCart::create([
            'uid' => $reservedCart->uid,
            'orderBy' => 1,
            'event_uid' => $event->uid,
            'harga_id' => $harga->id,
            'quantity' => 1,
            'harga_ticket' => 100000,
            'kategori_harga' => 'Reguler',
        ]);

        $guestPendingCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-PEND',
            'status' => Cart::STATUS_PENDING,
            'gross_amount' => 105000,
            'ticket_recipient_email' => 'buyer-tx@example.test',
            'expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->actingAs($buyer)->get('/transaksi');

        $response->assertOk()
            ->assertDontSee('/payment/'.$reservedCart->uid)
            ->assertSee(url('/detail-ticket/'.$reservedCart->uid.'/'.$buyer->uid))
            ->assertSee(route('checkout.guest.show', ['uid' => $guestPendingCart->uid]))
            ->assertSee('87,500')
            ->assertSee("status === 'success'", false)
            ->assertSee("status === 'unpaid' || status === 'reserved'", false);
    }

    public function test_logged_in_user_can_cancel_guest_reservation_matching_email_from_another_session(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user', ['email' => 'Andi@example.test']);
        $stranger = $this->createUser('user', ['email' => 'stranger@example.test']);
        $event = $this->createEvent($organizer);
        $harga = $this->createHarga($event, 10, 50000);
        $harga->update(['reserved_qty' => 2]);

        $guestCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'guest_session_key' => hash('sha256', str_repeat('x', 32)),
            'guest_token_hash' => hash('sha256', str_repeat('y', 32)),
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-CANCEL-1',
            'status' => Cart::STATUS_RESERVED,
            'ticket_holder_name' => 'Andi Guest',
            'ticket_recipient_email' => 'andi@example.test',
            'expires_at' => now()->addMinutes(15),
        ]);
        HargaCart::create([
            'uid' => $guestCart->uid,
            'orderBy' => 1,
            'event_uid' => $event->uid,
            'harga_id' => $harga->id,
            'quantity' => 2,
            'harga_ticket' => 50000,
            'kategori_harga' => 'Reguler',
        ]);
        Transaction::create([
            'uid' => $guestCart->uid,
            'user_uid' => null,
            'event_uid' => $event->uid,
            'invoice' => $guestCart->invoice,
            'amount' => '100000',
            'status_transaksi' => Cart::STATUS_RESERVED,
        ]);

        // Different user must be blocked
        $this->actingAs($stranger)
            ->deleteJson("/transactions/{$guestCart->uid}/cancel")
            ->assertNotFound();

        // Matching-email user can cancel without needing the original guest browser session cookie
        $this->actingAs($buyer)
            ->deleteJson("/transactions/{$guestCart->uid}/cancel")
            ->assertOk()
            ->assertJson(['message' => 'Transaksi berhasil dibatalkan.']);

        $this->assertSame(Cart::STATUS_CANCELLED, $guestCart->fresh()->status);
        $this->assertSame(0, (int) $harga->fresh()->reserved_qty);
    }

    public function test_profile_page_handles_external_province_api_failure_caches_success_and_renders_default_avatar(): void
    {
        $user = $this->createUser('user', ['gambar' => '-', 'kota' => 'KOTA ASAL']);
        $attempts = 0;

        Http::fake([
            'https://www.emsifa.com/*' => function () use (&$attempts) {
                $attempts++;

                if ($attempts === 1) {
                    throw new ConnectionException('Timeout');
                }

                return Http::response([
                    ['id' => '32', 'name' => 'JAWA BARAT'],
                ], 200);
            },
        ]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee(url('/storage/logo/logo.png'))
            ->assertDontSee('/storage/user/-');

        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('JAWA BARAT');
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('JAWA BARAT');

        $this->assertSame(2, $attempts);
        Http::assertSentCount(1); // Only the successful request is recorded; the 1st threw ConnectionException before response, and the 3rd used Cache.
    }

    public function test_search_handles_special_characters_via_query_and_paginates_results(): void
    {
        $organizer = $this->createUser('penyewa');
        $specialEvent = $this->createEvent($organizer, ['event' => 'Rock / Pop 50%']);

        for ($i = 1; $i <= 14; $i++) {
            $this->createEvent($organizer, ['event' => "Konser Musik {$i}"]);
        }

        $postResponse = $this->post('/cari', ['cari' => 'Rock / Pop 50%']);
        $postResponse->assertRedirect(route('events.search', ['q' => 'Rock / Pop 50%']));

        $this->get($postResponse->headers->get('Location'))
            ->assertOk()
            ->assertSee($specialEvent->event);

        $this->get('/search')
            ->assertOk()
            ->assertSee('Menampilkan 15 event')
            ->assertSee('page=2');
    }

    public function test_render_checkout_does_not_disable_php_error_reporting(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user');
        $event = $this->createEvent($organizer);

        $cart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'is_guest' => false,
            'event_uid' => $event->uid,
            'invoice' => 'INV-CHK-ERR',
            'status' => Cart::STATUS_RESERVED,
            'expires_at' => now()->addMinutes(10),
        ]);

        $before = error_reporting();

        $this->actingAs($buyer)
            ->get('/detail-ticket/'.$cart->uid.'/'.$buyer->uid)
            ->assertOk();

        $this->assertSame($before, error_reporting());
    }

    public function test_barcode_login_is_rate_limited_and_guest_barcode_renders_buyer_name(): void
    {
        config(['gate-tokens.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user', [
            'email' => 'barcode-limit@example.test',
            'password' => Hash::make('RightPass123'),
        ]);
        $event = $this->createEvent($organizer);
        $harga = $this->createHarga($event, 10, 50000);

        $guestCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-BARCODE-GUEST',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Guest Pembeli',
            'ticket_recipient_email' => 'guest@example.test',
        ]);
        HargaCart::create([
            'uid' => $guestCart->uid,
            'orderBy' => 1,
            'event_uid' => $event->uid,
            'harga_id' => $harga->id,
            'quantity' => 1,
            'harga_ticket' => 50000,
            'kategori_harga' => 'Reguler',
        ]);

        app(GateTokenService::class)->ensureTicketAccessReady($guestCart);

        // 5 failed login attempts trigger rate limit on the 6th request
        for ($i = 0; $i < 5; $i++) {
            $this->post("/generate-barcode/{$guestCart->invoice}/login", [
                'email' => $buyer->email,
                'password' => 'WrongPass',
            ])->assertRedirect();
        }

        $this->post("/generate-barcode/{$guestCart->invoice}/login", [
            'email' => $buyer->email,
            'password' => 'RightPass123',
        ])->assertSessionHas('error', 'Terlalu banyak percobaan login. Silakan coba lagi beberapa saat.');
        $this->assertGuest();

        // Organizer viewing guest non-cash barcode does not crash on null user
        $this->actingAs($organizer)
            ->get(route('barcode.generate', ['data' => $guestCart->invoice]))
            ->assertOk()
            ->assertSee('Guest Pembeli');
    }

    private function createUser(string $role = 'user', array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'User Test',
            'email' => fake()->unique()->safeEmail(),
            'role' => $role,
            'gambar' => '-',
            'nomor' => '08123456789',
            'birthday' => '2000-01-01',
            'alamat' => 'Jakarta',
            'kota' => 'DKI JAKARTA',
            'gender' => 'pria',
            'password' => Hash::make('Password123'),
        ], $overrides));
    }

    private function createEvent(User $organizer, array $overrides = []): Event
    {
        $category = Category::first() ?? Category::forceCreate([
            'name' => 'Musik',
            'slug' => 'musik',
        ]);

        return Event::forceCreate(array_merge([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $organizer->uid,
            'event' => 'Event Test '.Str::random(4),
            'alamat' => 'Jakarta',
            'slug' => 'event-test-'.Str::lower(Str::random(6)),
            'tanggal' => '2026-12-25',
            'cover' => 'cover.jpg',
            'deskripsi' => 'Deskripsi event',
            'map' => 'https://maps.google.com',
            'fee' => 0,
            'status' => 'active',
            'konfirmasi' => '1',
            'show_on_landing' => true,
            'registration_mode' => Event::REGISTRATION_MODE_TICKETING,
        ], $overrides));
    }

    private function createHarga(Event $event, int $qty, int $price): Harga
    {
        return Harga::forceCreate([
            'uid' => $event->uid,
            'kategori' => 'Reguler',
            'harga' => $price,
            'qty' => $qty,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'status' => 'active',
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Dashboard\EventDetail;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Tickets\GateTokenService;
use App\Services\Tickets\TicketPricingService;
use App\Services\Tickets\TicketReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class BundleFlashSaleEarlyBirdTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('gate-tokens.key', 'base64:'.base64_encode(str_repeat('b', 32)));
        View::share([
            'logo' => [(object) ['logo' => '', 'icon' => '']],
            'seo' => [(object) ['logo' => '', 'icon' => '', 'keyword' => '', 'description' => '']],
            'contact' => collect(),
            'contactus' => collect(),
            'cari' => null,
            'csrfToken' => 'test-csrf',
        ]);
        $this->withoutMiddleware([GlobalDataMiddleware::class, LogActivityMiddleware::class]);
    }

    public function test_eo_can_configure_bundle_early_bird_and_flash_sale_with_server_validation(): void
    {
        $organizer = $this->createUser('penyewa');
        $event = $this->createEvent($organizer, ['event' => 'Event Promo Lengkap']);

        // Valid renders large responsive ticket modals with Option B exclusive scheme UI
        Livewire::actingAs($organizer)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->assertSee('max-w-3xl')
            ->assertSee('Skema Harga Diskon / Kampanye')
            ->assertSee("setScheme('early_bird')", false);

        // Reject invalid bundle size (< 2)
        Livewire::actingAs($organizer)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'Paket Invalid')
            ->set('newHarga.qty', 10)
            ->set('newHarga.harga', 200000)
            ->set('newHarga.max_order_qty', 2)
            ->set('newHarga.is_bundle', true)
            ->set('newHarga.bundle_size', 1)
            ->call('addTicket')
            ->assertHasErrors(['newHarga.bundle_size']);

        // Reject Early Bird enabled without quota or end timestamp
        Livewire::actingAs($organizer)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'EB Invalid')
            ->set('newHarga.qty', 20)
            ->set('newHarga.harga', 150000)
            ->set('newHarga.max_order_qty', 2)
            ->set('newHarga.early_bird_enabled', true)
            ->set('newHarga.early_bird_price', 100000)
            ->call('addTicket')
            ->assertHasErrors(['newHarga.early_bird_quota']);

        // Reject Flash Sale with ends_at <= starts_at
        Livewire::actingAs($organizer)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'FS Invalid')
            ->set('newHarga.qty', 20)
            ->set('newHarga.harga', 150000)
            ->set('newHarga.max_order_qty', 2)
            ->set('newHarga.flash_sale_enabled', true)
            ->set('newHarga.flash_sale_price', 90000)
            ->set('newHarga.flash_sale_starts_at', '2026-12-25T14:00')
            ->set('newHarga.flash_sale_ends_at', '2026-12-25T12:00')
            ->call('addTicket')
            ->assertHasErrors(['newHarga.flash_sale_ends_at']);

        // Reject combining multiple price campaign modes (Option B: Promo, Early Bird, Flash Sale are mutually exclusive)
        Livewire::actingAs($organizer)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'Campuran Invalid')
            ->set('newHarga.qty', 20)
            ->set('newHarga.harga', 300000)
            ->set('newHarga.max_order_qty', 2)
            ->set('newHarga.early_bird_enabled', true)
            ->set('newHarga.early_bird_price', 200000)
            ->set('newHarga.early_bird_quota', 5)
            ->set('newHarga.flash_sale_enabled', true)
            ->set('newHarga.flash_sale_price', 150000)
            ->set('newHarga.flash_sale_starts_at', '2026-12-25T18:00')
            ->set('newHarga.flash_sale_ends_at', '2026-12-25T20:00')
            ->call('addTicket')
            ->assertHasErrors(['newHarga.promo_mode']);

        // Reject combining Harga Promo + Early Bird too
        Livewire::actingAs($organizer)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'Promo+EB Invalid')
            ->set('newHarga.qty', 20)
            ->set('newHarga.harga', 300000)
            ->set('newHarga.max_order_qty', 2)
            ->set('newHarga.is_promo', true)
            ->set('newHarga.promo_type', 'persen')
            ->set('newHarga.promo_value', 10)
            ->set('newHarga.early_bird_enabled', true)
            ->set('newHarga.early_bird_price', 200000)
            ->set('newHarga.early_bird_quota', 5)
            ->call('addTicket')
            ->assertHasErrors(['newHarga.promo_mode']);

        // Save valid Bundle + Early Bird configuration, and a separate Bundle + Flash Sale configuration
        Livewire::actingAs($organizer)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'Paket Squad Early Bird')
            ->set('newHarga.qty', 30)
            ->set('newHarga.harga', 360000)
            ->set('newHarga.max_order_qty', 3)
            ->set('newHarga.is_bundle', true)
            ->set('newHarga.bundle_size', 4)
            ->set('newHarga.bundle_normal_price', 480000)
            ->set('newHarga.early_bird_enabled', true)
            ->set('newHarga.early_bird_price', 300000)
            ->set('newHarga.early_bird_quota', 10)
            ->call('addTicket')
            ->assertHasNoErrors();

        Livewire::actingAs($organizer)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'Paket Squad Flash Sale')
            ->set('newHarga.qty', 20)
            ->set('newHarga.harga', 360000)
            ->set('newHarga.max_order_qty', 2)
            ->set('newHarga.is_bundle', true)
            ->set('newHarga.bundle_size', 4)
            ->set('newHarga.flash_sale_enabled', true)
            ->set('newHarga.flash_sale_price', 270000)
            ->set('newHarga.flash_sale_starts_at', '2026-12-25T18:00')
            ->set('newHarga.flash_sale_ends_at', '2026-12-25T20:00')
            ->set('newHarga.flash_sale_quota', 5)
            ->call('addTicket')
            ->assertHasNoErrors();

        $savedEarly = Harga::where('uid', $event->uid)->where('kategori', 'Paket Squad Early Bird')->firstOrFail();
        $this->assertTrue($savedEarly->is_bundle);
        $this->assertSame(4, $savedEarly->bundle_size);
        $this->assertSame(480000, $savedEarly->bundle_normal_price);
        $this->assertTrue($savedEarly->early_bird_enabled);
        $this->assertFalse($savedEarly->flash_sale_enabled);
        $this->assertSame(300000, $savedEarly->early_bird_price);
        $this->assertSame(10, $savedEarly->early_bird_quota);

        $savedFlash = Harga::where('uid', $event->uid)->where('kategori', 'Paket Squad Flash Sale')->firstOrFail();
        $this->assertTrue($savedFlash->is_bundle);
        $this->assertTrue($savedFlash->flash_sale_enabled);
        $this->assertFalse($savedFlash->early_bird_enabled);
        $this->assertSame(270000, $savedFlash->flash_sale_price);
        $this->assertSame(5, $savedFlash->flash_sale_quota);
    }

    public function test_early_bird_automatically_transitions_to_normal_price_on_quota_or_expiry(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer1 = $this->createUser('user');
        $buyer2 = $this->createUser('user');

        $event = $this->createEvent($organizer, ['event' => 'Konser Early Bird']);
        $harga = $this->createHarga($event, 10, 150000, 'Festival', [
            'early_bird_enabled' => true,
            'early_bird_price' => 100000,
            'early_bird_quota' => 2,
            'early_bird_ends_at' => now('Asia/Jakarta')->addHours(3),
        ]);

        // Landing displays active Early Bird pricing
        $this->get('/ticket/'.$event->slug)
            ->assertOk()
            ->assertSee('EARLY BIRD')
            ->assertSee('100.000')
            ->assertSee('150.000')
            ->assertSee('Tersisa 2 kuota Early Bird');

        // Buying more than remaining Early Bird quota is rejected cleanly
        $reservationService = app(TicketReservationService::class);
        try {
            $reservationService->reserveForUserEvent($event, $buyer1->uid, [
                ['harga_id' => $harga->id, 'quantity' => 3],
            ]);
            $this->fail('Expected ValidationException when exceeding Early Bird quota.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Buyer 1 reserves the exact 2 Early Bird slots
        $res1 = $reservationService->reserveForUserEvent($event, $buyer1->uid, [
            ['harga_id' => $harga->id, 'quantity' => 2],
        ]);
        $item1 = HargaCart::where('uid', $res1['cart']->uid)->firstOrFail();
        $this->assertSame(100000, (int) $item1->harga_ticket);
        $this->assertSame(Harga::TIER_EARLY_BIRD, $item1->pricing_tier);

        // Once Early Bird quota reached, harga automatically switches to normal price
        $harga->refresh();
        $this->assertFalse($harga->hasActiveEarlyBird());
        $this->assertSame(150000, $harga->effectivePrice());

        $res2 = $reservationService->reserveForUserEvent($event, $buyer2->uid, [
            ['harga_id' => $harga->id, 'quantity' => 1],
        ]);
        $item2 = HargaCart::where('uid', $res2['cart']->uid)->firstOrFail();
        $this->assertSame(150000, (int) $item2->harga_ticket);
        $this->assertSame(Harga::TIER_NORMAL, $item2->pricing_tier);

        // Time-based automatic expiration
        $hargaByTime = $this->createHarga($event, 10, 180000, 'VIP', [
            'early_bird_enabled' => true,
            'early_bird_price' => 120000,
            'early_bird_ends_at' => now('Asia/Jakarta')->subMinute(),
        ]);
        $this->assertFalse($hargaByTime->hasActiveEarlyBird());
        $this->assertSame(180000, $hargaByTime->effectivePrice());
    }

    public function test_scheduled_flash_sale_respects_window_and_releases_claimed_quota_on_expiry(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer1 = $this->createUser('user');
        $buyer2 = $this->createUser('user');

        $event = $this->createEvent($organizer, ['event' => 'Festival Flash Sale']);
        $harga = $this->createHarga($event, 20, 200000, 'Reguler', [
            'flash_sale_enabled' => true,
            'flash_sale_price' => 120000,
            'flash_sale_starts_at' => now('Asia/Jakarta')->addHour(),
            'flash_sale_ends_at' => now('Asia/Jakarta')->addHours(4),
            'flash_sale_quota' => 2,
        ]);

        // Upcoming schedule shows notice & charges normal price before start
        $this->assertTrue($harga->hasUpcomingFlashSale());
        $this->assertFalse($harga->hasActiveFlashSale());
        $this->assertSame(200000, $harga->effectivePrice());

        // Enter active Flash Sale window
        $harga->update(['flash_sale_starts_at' => now('Asia/Jakarta')->subMinutes(5)]);
        $this->assertTrue($harga->hasActiveFlashSale());
        $this->assertSame(120000, $harga->effectivePrice());

        $this->get('/ticket/'.$event->slug)
            ->assertOk()
            ->assertSee('FLASH SALE')
            ->assertSee('120.000')
            ->assertSee('Sisa 2 kuota Flash Sale');

        // Promo-exclusive vouchers are blocked during Flash Sale unless allow_promo_tickets is true
        $reservationService = app(TicketReservationService::class);
        $res1 = $reservationService->reserveForUserEvent($event, $buyer1->uid, [
            ['harga_id' => $harga->id, 'quantity' => 2],
        ]);
        $cart1 = $res1['cart'];
        $item1 = HargaCart::where('uid', $cart1->uid)->firstOrFail();

        $this->assertSame(120000, (int) $item1->harga_ticket);
        $this->assertSame(Harga::TIER_FLASH_SALE, $item1->pricing_tier);
        $this->assertSame(2, (int) $harga->fresh()->flash_sale_claimed_qty);
        $this->assertTrue(app(TicketPricingService::class)->cartHasPromoTickets($cart1));

        Voucher::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $organizer->uid,
            'event_uid' => $event->uid,
            'code' => 'NOFLASH',
            'nominal' => 10000,
            'unit' => 'rupiah',
            'min_beli' => 0,
            'max_disc' => 10000,
            'limit' => 10,
            'digunakan' => 0,
            'status' => 'active',
            'allow_promo_tickets' => false,
        ]);

        try {
            $reservationService->reserveVoucherForCart($cart1->uid, $buyer1->uid, 'NOFLASH');
            $this->fail('Voucher excluding promo tickets must fail on Flash Sale items.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Next buyer sees normal price while flash sale quota is full
        $this->assertFalse($harga->fresh()->hasActiveFlashSale());
        $this->assertSame(200000, $harga->fresh()->effectivePrice());

        // Expiring Buyer 1's unpaid cart frees the Flash Sale quota cleanly
        $cart1->expires_at = now()->subMinute();
        $cart1->save();
        $reservationService->releaseAndPruneExpiredUnpaidCarts([$cart1->id]);

        $this->assertSame(0, (int) $harga->fresh()->flash_sale_claimed_qty);
        $this->assertTrue($harga->fresh()->hasActiveFlashSale());

        $res2 = $reservationService->reserveForUserEvent($event, $buyer2->uid, [
            ['harga_id' => $harga->id, 'quantity' => 1],
        ]);
        $item2 = HargaCart::where('uid', $res2['cart']->uid)->firstOrFail();
        $this->assertSame(120000, (int) $item2->harga_ticket);
    }

    public function test_bundle_package_calculates_savings_checkout_and_shows_ticket_entries_on_eticket(): void
    {
        $organizer = $this->createUser('penyewa');
        $event = $this->createEvent($organizer, ['event' => 'Konser Squad Pack']);
        $bundle = $this->createHarga($event, 5, 360000, 'Squad Pack 4 Orang', [
            'is_bundle' => true,
            'bundle_size' => 4,
            'bundle_normal_price' => 480000,
        ]);

        $this->assertTrue($bundle->isBundlePackage());
        $this->assertSame(25, $bundle->discountPercent());

        $this->get('/ticket/'.$event->slug)
            ->assertOk()
            ->assertSee('PAKET 4 TIKET')
            ->assertSee('-25%')
            ->assertSee('360.000');

        // Guest buys 2 bundles (= 8 total ticket entries)
        $res = $this->post('/checkout', [
            'event_uid' => $event->uid,
            'tickets' => [
                ['harga_id' => $bundle->id, 'quantity' => 2],
            ],
        ]);

        $guestCart = Cart::where('is_guest', true)->firstOrFail();
        $res->assertRedirect(route('checkout.guest.show', ['uid' => $guestCart->uid]));

        $line = HargaCart::where('uid', $guestCart->uid)->firstOrFail();
        $this->assertSame(4, (int) $line->bundle_size);
        $this->assertSame(8, $line->totalTicketEntries());
        $this->assertSame(720000, app(TicketPricingService::class)->calculateCart($guestCart)['ticket_total']);

        $this->get(route('checkout.guest.show', ['uid' => $guestCart->uid]))
            ->assertOk()
            ->assertSee('PAKET 4 TIKET');

        $guestCart->ticket_holder_name = 'Ketua Squad';
        $guestCart->ticket_recipient_email = 'squad@example.com';
        $guestCart->save();

        $reservationService = app(TicketReservationService::class);
        DB::transaction(function () use ($guestCart, $reservationService) {
            $locked = Cart::whereKey($guestCart->id)->lockForUpdate()->firstOrFail();
            $reservationService->settleLockedCart($locked, 'qris', 'MID-BND-1');
        });
        $guestCart->refresh();

        $this->get(route('checkout.guest.finish', ['uid' => $guestCart->uid]))
            ->assertOk()
            ->assertSee('Total 8 akses');

        $signedTicketUrl = URL::temporarySignedRoute(
            'online.ticket.show',
            now()->addHour(),
            [
                'uid' => $guestCart->uid,
                'gate_access' => app(GateTokenService::class)->ticketAccessProof($guestCart),
            ]
        );
        $this->get($signedTicketUrl)
            ->assertOk()
            ->assertSee('Paket 4 Tiket (Total 8 Orang)');
    }

    private function createUser(string $role = 'user', array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Campaign Test User',
            'email' => fake()->unique()->safeEmail(),
            'role' => $role,
            'gambar' => 'default.jpg',
            'nomor' => '081234567890',
            'birthday' => '1999-05-05',
            'alamat' => 'Jakarta',
            'kota' => 'Jakarta',
            'gender' => 'pria',
            'password' => Hash::make('Password123'),
        ], $overrides));
    }

    private function createEvent(User $owner, array $overrides = []): Event
    {
        $category = Category::first() ?? Category::forceCreate([
            'name' => 'Musik',
            'slug' => 'musik',
        ]);

        return Event::forceCreate(array_merge([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event' => 'Event Test '.Str::random(5),
            'alamat' => 'Istora Senayan',
            'slug' => 'event-campaign-'.Str::lower(Str::random(6)),
            'tanggal' => '2026-12-28',
            'cover' => 'cover.jpg',
            'deskripsi' => 'Deskripsi event test',
            'map' => 'https://maps.google.com',
            'fee' => 0,
            'status' => 'active',
            'konfirmasi' => '1',
            'registration_mode' => Event::REGISTRATION_MODE_TICKETING,
        ], $overrides));
    }

    private function createHarga(Event $event, int $qty, int $price, string $kategori = 'Reguler', array $overrides = []): Harga
    {
        return Harga::forceCreate(array_merge([
            'uid' => $event->uid,
            'kategori' => $kategori,
            'harga' => $price,
            'qty' => $qty,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'status' => 'active',
            'max_order_qty' => 5,
        ], $overrides));
    }
}

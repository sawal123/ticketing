<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Models\Cart;
use App\Models\CartVoucher;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventPaymentGateway;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\Landing;
use App\Models\Partner;
use App\Models\PaymentGateway;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherReservation;
use App\Services\Payments\MidtransPaymentLinkService;
use App\Services\Tickets\TicketReservationService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class TicketPurchaseMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('cache.default', 'array');
        Config::set('queue.default', 'sync');
        Config::set('services.midtrans.serverKey', 'test-server-key');
        Config::set('services.midtrans.clientKey', 'test-client-key');
        Config::set('services.midtrans.isProduction', false);
        Config::set('services.midtrans.isSanitized', true);
        Config::set('services.midtrans.is3ds', true);

        Landing::create([
            'description' => 'Gotik Ticketing',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.png',
            'icon' => 'icon.png',
        ]);

        Storage::fake('public');
        $this->withoutMiddleware([GlobalDataMiddleware::class, LogActivityMiddleware::class]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_paynow_recalculates_fee_and_gross_amount_when_switching_payment_gateway(): void
    {
        $user = $this->user(['role' => 'user']);
        $event = $this->event();
        $harga = $this->harga($event, ['harga' => 100000]);
        $cart = $this->cart($user, $event);
        $this->hargaCart($cart, $harga, 1);

        $bri = $this->gateway([
            'payment' => 'BRI VA',
            'slug' => 'bri_va',
            'midtrans_code' => 'bri_va',
            'default_fee_fixed' => 5000,
            'default_fee_percent' => 0,
        ]);
        $qris = $this->gateway([
            'payment' => 'QRIS',
            'category' => 'qris',
            'slug' => 'qris',
            'midtrans_code' => 'other_qris',
            'default_fee_fixed' => 1500,
            'default_fee_percent' => 0,
        ]);
        $this->eventGateway($event, $bri);
        $this->eventGateway($event, $qris);

        $snapMock = Mockery::mock('alias:Midtrans\Snap');
        $snapMock->shouldReceive('createTransaction')
            ->once()
            ->withArgs(function (array $payload): bool {
                return (int) ($payload['transaction_details']['gross_amount'] ?? 0) === 105000;
            })
            ->andReturn((object) ['redirect_url' => 'https://pay.example.test/bri']);

        $this->actingAs($user)
            ->post('/paynow', [
                'cart_uid' => $cart->uid,
                'payment_gateway_id' => $bri->id,
            ])
            ->assertRedirect('https://pay.example.test/bri');

        $cart->refresh();
        $this->assertSame(5000, (int) $cart->internet_fee);
        $this->assertSame(105000, (int) $cart->gross_amount);

        $paymentLinkService = Mockery::mock(MidtransPaymentLinkService::class);
        $paymentLinkService->shouldReceive('expire')->once()->with($cart->invoice);
        $this->app->instance(MidtransPaymentLinkService::class, $paymentLinkService);

        $snapMock->shouldReceive('createTransaction')
            ->once()
            ->withArgs(function (array $payload): bool {
                return (int) ($payload['transaction_details']['gross_amount'] ?? 0) === 101500;
            })
            ->andReturn((object) ['redirect_url' => 'https://pay.example.test/qris']);

        $this->actingAs($user)
            ->post('/paynow', [
                'cart_uid' => $cart->uid,
                'payment_gateway_id' => $qris->id,
            ])
            ->assertRedirect('https://pay.example.test/qris');

        $cart->refresh();
        $this->assertSame($qris->id, (int) $cart->payment_gateway_id);
        $this->assertSame('qris', $cart->payment_type);
        $this->assertSame(1500, (int) $cart->internet_fee);
        $this->assertSame(101500, (int) $cart->gross_amount);
        $this->assertSame(101500, (int) Transaction::where('invoice', $cart->invoice)->value('gross_amount'));
    }

    public function test_paynow_clears_stale_fee_snapshot_when_midtrans_fails_so_retry_with_another_gateway_succeeds(): void
    {
        $user = $this->user(['role' => 'user']);
        $event = $this->event();
        $harga = $this->harga($event, ['harga' => 100000]);
        $cart = $this->cart($user, $event);
        $this->hargaCart($cart, $harga, 1);

        $bri = $this->gateway([
            'payment' => 'BRI VA',
            'slug' => 'bri_va',
            'midtrans_code' => 'bri_va',
            'default_fee_fixed' => 5000,
            'default_fee_percent' => 0,
        ]);
        $qris = $this->gateway([
            'payment' => 'QRIS',
            'category' => 'qris',
            'slug' => 'qris',
            'midtrans_code' => 'other_qris',
            'default_fee_fixed' => 1500,
            'default_fee_percent' => 0,
        ]);
        $this->eventGateway($event, $bri);
        $this->eventGateway($event, $qris);

        $snapMock = Mockery::mock('alias:Midtrans\Snap');
        $snapMock->shouldReceive('createTransaction')
            ->once()
            ->andThrow(new Exception('Midtrans temporary error'));

        $this->actingAs($user)
            ->from('/detail-ticket/'.$cart->uid.'/'.$user->uid)
            ->post('/paynow', [
                'cart_uid' => $cart->uid,
                'payment_gateway_id' => $bri->id,
            ])
            ->assertRedirect('/detail-ticket/'.$cart->uid.'/'.$user->uid)
            ->assertSessionHasErrors('msg');

        $cart->refresh();
        $this->assertNull($cart->gross_amount);
        $this->assertSame(0, (int) $cart->internet_fee);

        $snapMock->shouldReceive('createTransaction')
            ->once()
            ->withArgs(function (array $payload): bool {
                return (int) ($payload['transaction_details']['gross_amount'] ?? 0) === 101500;
            })
            ->andReturn((object) ['redirect_url' => 'https://pay.example.test/qris-retry']);

        $this->actingAs($user)
            ->post('/paynow', [
                'cart_uid' => $cart->uid,
                'payment_gateway_id' => $qris->id,
            ])
            ->assertRedirect('https://pay.example.test/qris-retry');

        $cart->refresh();
        $this->assertSame(1500, (int) $cart->internet_fee);
        $this->assertSame(101500, (int) $cart->gross_amount);
    }

    public function test_paynow_rejects_inactive_or_ended_event_even_with_reserved_cart(): void
    {
        Mockery::mock('alias:Midtrans\Snap')->shouldNotReceive('createTransaction');

        $user = $this->user(['role' => 'user']);
        $event = $this->event();
        $harga = $this->harga($event, ['harga' => 100000]);
        $cart = $this->cart($user, $event);
        $this->hargaCart($cart, $harga, 1);

        $gateway = $this->gateway();
        $this->eventGateway($event, $gateway);

        $event->update(['status' => 'close']);

        $this->actingAs($user)
            ->from('/detail-ticket/'.$cart->uid.'/'.$user->uid)
            ->post('/paynow', [
                'cart_uid' => $cart->uid,
                'payment_gateway_id' => $gateway->id,
            ])
            ->assertRedirect('/detail-ticket/'.$cart->uid.'/'.$user->uid)
            ->assertSessionHasErrors('msg');

        $event->update([
            'status' => 'active',
            'konfirmasi' => '1',
            'event_end' => now()->subMinute()->format('Y-m-d H:i:s'),
        ]);

        $this->actingAs($user)
            ->from('/detail-ticket/'.$cart->uid.'/'.$user->uid)
            ->post('/paynow', [
                'cart_uid' => $cart->uid,
                'payment_gateway_id' => $gateway->id,
            ])
            ->assertRedirect('/detail-ticket/'.$cart->uid.'/'.$user->uid)
            ->assertSessionHasErrors('msg');

        $this->assertNull($cart->fresh()->link);
    }

    public function test_voucher_cannot_be_applied_or_removed_when_cart_has_active_payment_link_and_clears_stale_snapshot_otherwise(): void
    {
        $user = $this->user(['role' => 'user']);
        $event = $this->event();
        $harga = $this->harga($event, ['harga' => 100000]);
        $voucher = Voucher::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $event->user_uid,
            'event_uid' => $event->uid,
            'code' => 'HEMAT20',
            'unit' => 'rupiah',
            'nominal' => 20000,
            'min_beli' => 50000,
            'max_disc' => 20000,
            'digunakan' => 0,
            'limit' => 10,
            'status' => 'active',
        ]);

        $cart = $this->cart($user, $event, [
            'status' => Cart::STATUS_PENDING,
            'link' => 'https://pay.example.test/active-link',
            'payment_link_expires_at' => now()->addMinutes(10),
            'gross_amount' => 105000,
            'internet_fee' => 5000,
        ]);
        $this->hargaCart($cart, $harga, 1);

        $service = app(TicketReservationService::class);

        try {
            $service->reserveVoucherForCart($cart->uid, $user->uid, 'HEMAT20');
            $this->fail('Expected ValidationException when applying voucher with active payment link.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('voucher', $exception->errors());
        }

        try {
            $service->releaseVoucherForCart($cart->uid, $user->uid);
            $this->fail('Expected ValidationException when removing voucher with active payment link.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('voucher', $exception->errors());
        }

        // Before an active payment link exists, voucher changes must reset stale payment fee snapshots.
        $cart->update([
            'status' => Cart::STATUS_RESERVED,
            'link' => null,
            'payment_link_expires_at' => null,
            'gross_amount' => 105000,
            'internet_fee' => 5000,
        ]);

        $applied = $service->reserveVoucherForCart($cart->uid, $user->uid, 'HEMAT20');
        $this->assertSame(20000, $applied['discount']);

        $cart->refresh();
        $this->assertNull($cart->gross_amount);
        $this->assertSame(0, (int) $cart->internet_fee);
        $this->assertDatabaseHas('voucher_reservations', [
            'cart_uid' => $cart->uid,
            'voucher_id' => $voucher->id,
            'status' => VoucherReservation::STATUS_ACTIVE,
        ]);

        $cart->update([
            'gross_amount' => 85000,
            'internet_fee' => 5000,
        ]);
        $service->releaseVoucherForCart($cart->uid, $user->uid);

        $cart->refresh();
        $this->assertNull($cart->gross_amount);
        $this->assertSame(0, (int) $cart->internet_fee);
        $this->assertSame('', (string) CartVoucher::where('uid', $cart->uid)->value('code'));
    }

    public function test_checkout_persists_partner_referral_discount_and_commission_atomically(): void
    {
        $user = $this->user(['role' => 'user']);
        $event = $this->event();
        $harga = $this->harga($event, ['harga' => 100000, 'qty' => 10]);

        $partner = Partner::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $event->user_uid,
            'event_uid' => $event->uid,
            'referensi' => 'PARTNER10',
            'name' => 'Partner Promo',
            'email' => 'partner@example.test',
            'hp' => '081234567890',
            'alamat' => 'Medan',
            'city' => 'Medan',
            'status' => 'active',
            'discount_type' => Partner::TYPE_PERSEN,
            'discount_value' => 10,
            'discount_max' => 25000,
            'commission_type' => Partner::TYPE_RUPIAH,
            'commission_value' => 5000,
        ]);

        $this->actingAs($user)
            ->get('/ticket/'.$event->slug.'?ref=PARTNER10')
            ->assertOk();

        $this->actingAs($user)
            ->post('/checkout', [
                'event_uid' => $event->uid,
                'tickets' => [
                    ['harga_id' => $harga->id, 'quantity' => 2],
                ],
            ])
            ->assertRedirect();

        $cart = Cart::where('event_uid', $event->uid)
            ->where('user_uid', $user->uid)
            ->firstOrFail();

        $this->assertSame($partner->uid, $cart->partner_uid);
        $this->assertSame(20000, (int) $cart->partner_discount_amount);
        $this->assertSame(Partner::TYPE_RUPIAH, $cart->partner_commission_type);
        $this->assertSame(5000, (int) $cart->partner_commission_value);
        $this->assertSame(10000, (int) $cart->partner_commission_amount);
    }

    private function user(array $overrides = []): User
    {
        return User::forceCreate(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Test Buyer',
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'role' => 'user',
            'gambar' => '-',
            'nomor' => '08123456789',
            'birthday' => '2000-01-01',
            'alamat' => 'Jl. Sudirman',
            'kota' => 'Medan',
            'gender' => 'pria',
            'password' => Hash::make('Password123'),
        ], $overrides));
    }

    private function event(array $overrides = []): Event
    {
        $owner = $this->user(['role' => 'penyewa']);
        $category = Category::create([
            'name' => 'Konser '.Str::random(4),
            'slug' => 'konser-'.Str::lower(Str::random(6)),
        ]);

        return Event::forceCreate(array_merge([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event' => 'Maintenance Test Event',
            'alamat' => 'Medan',
            'tanggal' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'start_sale' => now()->subDay()->format('Y-m-d H:i:s'),
            'event_end' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'status' => 'active',
            'cover' => 'cover.jpg',
            'fee' => 0,
            'pajak' => 0,
            'deskripsi' => 'Test event',
            'map' => 'https://maps.google.com',
            'slug' => 'maintenance-test-'.Str::lower(Str::random(6)),
            'konfirmasi' => '1',
            'payment_otp_enabled' => false,
        ], $overrides));
    }

    private function harga(Event $event, array $overrides = []): Harga
    {
        return Harga::create(array_merge([
            'uid' => $event->uid,
            'kategori' => 'Reguler',
            'qty' => 20,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'harga' => 100000,
            'status' => 'active',
        ], $overrides));
    }

    private function cart(User $user, Event $event, array $overrides = []): Cart
    {
        return Cart::create(array_merge([
            'uid' => (string) Str::uuid(),
            'user_uid' => $user->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-'.Str::upper(Str::random(8)),
            'ticket_holder_name' => $user->name,
            'ticket_recipient_email' => $user->email,
            'status' => Cart::STATUS_RESERVED,
            'expires_at' => now()->addMinutes(15),
        ], $overrides));
    }

    private function hargaCart(Cart $cart, Harga $harga, int $quantity): void
    {
        HargaCart::create([
            'uid' => $cart->uid,
            'orderBy' => 1,
            'event_uid' => $cart->event_uid,
            'harga_id' => $harga->id,
            'quantity' => $quantity,
            'harga_ticket' => $harga->harga,
            'kategori_harga' => $harga->kategori,
            'voucher' => null,
            'disc' => 0,
        ]);
    }

    private function gateway(array $overrides = []): PaymentGateway
    {
        return PaymentGateway::create(array_merge([
            'payment' => 'Bank Test',
            'category' => 'bank',
            'biaya' => 0,
            'biaya_type' => 'rupiah',
            'default_fee_fixed' => 0,
            'default_fee_percent' => 0,
            'midtrans_code' => 'bri_va',
            'is_active' => true,
            'slug' => 'bri_va',
        ], $overrides));
    }

    private function eventGateway(Event $event, PaymentGateway $gateway): EventPaymentGateway
    {
        return EventPaymentGateway::create([
            'event_id' => $event->id,
            'payment_gateway_id' => $gateway->id,
            'is_active' => true,
            'fee_mode' => EventPaymentGateway::FEE_MODE_GLOBAL,
            'fee_fixed' => null,
            'fee_percent' => null,
        ]);
    }
}

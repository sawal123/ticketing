<?php

namespace Tests\Feature;

use App\Exceptions\GateTokenException;
use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Admin\EventDetail as AdminEventDetail;
use App\Livewire\Dashboard\DemoIndex;
use App\Livewire\Dashboard\EventDetail as DashboardEventDetail;
use App\Models\Cart;
use App\Models\Cash;
use App\Models\Event;
use App\Models\Harga;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Tickets\GateCheckInService;
use App\Services\Tickets\GateTokenService;
use App\Services\Tutorials\GettingStartedChecklistService;
use App\Services\Tutorials\TutorialProgressService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CashPosFeeAndPromoScanGuardTest extends TestCase
{
    protected string $originalDatabaseDefault;

    protected mixed $originalSqliteDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalDatabaseDefault = (string) Config::get('database.default');
        $this->originalSqliteDatabase = Config::get('database.connections.sqlite.database');

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        Config::set('queue.default', 'sync');
        Config::set('gate-tokens.key', 'base64:'.base64_encode(str_repeat('c', 32)));

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createSchema();
        $this->withoutMiddleware([GlobalDataMiddleware::class, LogActivityMiddleware::class]);

        $defaultLanding = [(object) ['logo' => '', 'icon' => '', 'keyword' => '', 'description' => '']];
        View::share([
            'user' => null,
            'csrfToken' => 'test-csrf',
            'cari' => null,
            'logo' => $defaultLanding,
            'seo' => $defaultLanding,
            'contact' => collect(),
            'contactus' => collect(),
        ]);

        $this->mock(GettingStartedChecklistService::class, function ($mock) {
            $mock->shouldReceive('buildForUser')->andReturn([
                'visible' => false,
                'dismissed' => false,
                'completed' => false,
                'tutorial_key' => GettingStartedChecklistService::TUTORIAL_KEY,
                'completed_count' => 0,
                'total_steps' => 6,
                'progress_percentage' => 0,
                'steps' => [],
                'next_step' => null,
                'primary_url' => null,
                'event_uid' => null,
                'event_name' => null,
            ]);
        });

        $this->mock(TutorialProgressService::class, function ($mock) {
            $mock->shouldReceive('isCompleted')->andReturnFalse();
            $mock->shouldReceive('isDismissed')->andReturnFalse();
        });
    }

    protected function tearDown(): void
    {
        Config::set('database.default', $this->originalDatabaseDefault);
        Config::set('database.connections.sqlite.database', $this->originalSqliteDatabase);
        DB::purge('sqlite');

        parent::tearDown();
    }

    public function test_admin_can_set_cash_fee_and_penyewa_is_forbidden(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $penyewa = $this->createUser(['role' => 'penyewa']);
        $event = $this->createEvent(['user_uid' => $penyewa->uid, 'cash_fee_fixed' => 0, 'cash_fee_percent' => 0]);

        // Admin can set cash fee
        $this->actingAs($admin);
        Livewire::test(AdminEventDetail::class, ['uid' => $event->uid])
            ->set('cashFeeFixed', '5000')
            ->set('cashFeePercent', '2.5')
            ->call('saveCashFeeConfig')
            ->assertHasNoErrors();

        $event->refresh();
        $this->assertSame(5000, (int) $event->cash_fee_fixed);
        $this->assertSame('2.50', number_format((float) $event->cash_fee_percent, 2));

        // Penyewa is forbidden (403)
        $this->actingAs($penyewa);
        Livewire::test(AdminEventDetail::class, ['uid' => $event->uid])
            ->set('cashFeeFixed', '10000')
            ->call('saveCashFeeConfig')
            ->assertStatus(403);
    }

    public function test_pos_cash_checkout_calculates_cash_fee_fixed_and_percent(): void
    {
        $penyewa = $this->createUser(['role' => 'penyewa']);
        $event = $this->createEvent([
            'user_uid' => $penyewa->uid,
            'fee' => 10, // Tax 10%
            'cash_fee_fixed' => 3000,
            'cash_fee_percent' => 5.0, // 5%
        ]);
        $ticket = $this->createHarga($event, ['harga' => 50000, 'qty' => 10]);

        $this->actingAs($penyewa);

        // Subtotal: 2 x 50,000 = 100,000
        // Tax 10% = 10,000
        // Cash Fee: 3,000 (fixed) + 5,000 (5% of 100,000) = 8,000
        // Total Bayar: 100,000 + 10,000 + 8,000 = 118,000
        Livewire::test(DemoIndex::class)
            ->call('submitCashPos', [
                'event_uid' => $event->uid,
                'selected_tickets' => [
                    ['id' => $ticket->id, 'qty' => 2],
                ],
                'buyer_name' => 'John Doe',
                'buyer_email' => 'john@example.com',
                'buyer_birthday' => '1995-05-15',
                'buyer_gender' => 'pria',
                'is_direct_entry' => true, // should be force disabled because cash fee > 0
            ])
            ->assertHasNoErrors();

        $cart = Cart::where('event_uid', $event->uid)->latest()->first();
        $this->assertNotNull($cart);
        $this->assertSame(118000, (int) $cart->gross_amount);
        $this->assertSame(8000, (int) $cart->cash_fee_amount);
        $this->assertSame(8000, (int) $cart->internet_fee);
        $this->assertFalse((bool) $cart->cash_fee_settled);
        $this->assertNull($cart->cash_scan_allowed_at);
        $this->assertNull($cart->konfirmasi); // Direct entry forced off
        $this->assertFalse($cart->isCashScanAllowed());
    }

    public function test_pos_cash_checkout_with_voucher_applies_discount_and_updates_usage(): void
    {
        $penyewa = $this->createUser(['role' => 'penyewa']);
        $event = $this->createEvent([
            'user_uid' => $penyewa->uid,
            'fee' => 10, // Tax 10%
            'cash_fee_fixed' => 2000,
            'cash_fee_percent' => 5.0,
        ]);
        $ticket = $this->createHarga($event, ['harga' => 50000, 'qty' => 10]);

        $voucher = Voucher::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $penyewa->uid,
            'event_uid' => $event->uid,
            'code' => 'HEMAT10',
            'unit' => 'persen',
            'nominal' => 10, // 10%
            'min_beli' => 50000,
            'max_disc' => 10000,
            'limit' => 5,
            'digunakan' => 0,
            'status' => 'active',
            'allow_promo_tickets' => true,
        ]);

        $this->actingAs($penyewa);

        // Subtotal: 2 x 50,000 = 100,000
        // Discount 10% = 10,000 (Net subtotal: 90,000)
        // Tax 10% of 90,000 = 9,000
        // Cash Fee: 2,000 + (5% of 90,000 = 4,500) = 6,500
        // Total: 90,000 + 9,000 + 6,500 = 105,500
        Livewire::test(DemoIndex::class)
            ->call('submitCashPos', [
                'event_uid' => $event->uid,
                'selected_tickets' => [
                    ['id' => $ticket->id, 'qty' => 2],
                ],
                'buyer_name' => 'Jane Promo',
                'buyer_email' => 'jane@example.com',
                'buyer_birthday' => '1998-08-20',
                'buyer_gender' => 'wanita',
                'voucher_code' => 'HEMAT10',
            ])
            ->assertHasNoErrors();

        $cart = Cart::where('event_uid', $event->uid)->latest()->first();
        $this->assertNotNull($cart);
        $this->assertSame(105500, (int) $cart->gross_amount);
        $this->assertSame(6500, (int) $cart->cash_fee_amount);

        $voucher->refresh();
        $this->assertSame(1, (int) $voucher->digunakan);

        $this->assertDatabaseHas('cart_vouchers', [
            'uid' => $cart->uid,
            'code' => 'HEMAT10',
        ]);
        $this->assertDatabaseHas('voucher_usages', [
            'cart_uid' => $cart->uid,
            'code' => 'HEMAT10',
            'discount_amount' => 10000,
        ]);
        $this->assertDatabaseHas('harga_carts', [
            'uid' => $cart->uid,
            'voucher' => 'HEMAT10',
            'disc' => 10000,
        ]);
    }

    public function test_gate_scan_is_rejected_until_admin_approves_cash_fee(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $penyewa = $this->createUser(['role' => 'penyewa']);
        $event = $this->createEvent([
            'user_uid' => $penyewa->uid,
            'cash_fee_fixed' => 5000,
        ]);
        $ticket = $this->createHarga($event, ['harga' => 50000, 'qty' => 5]);

        $this->actingAs($penyewa);
        Livewire::test(DemoIndex::class)
            ->call('submitCashPos', [
                'event_uid' => $event->uid,
                'selected_tickets' => [
                    ['id' => $ticket->id, 'qty' => 1],
                ],
                'buyer_name' => 'Gate User',
                'buyer_email' => 'gate@example.com',
                'buyer_birthday' => '2000-01-01',
                'buyer_gender' => 'pria',
            ]);

        $cart = Cart::where('event_uid', $event->uid)->latest()->first();
        $this->assertNotNull($cart);
        $this->assertFalse($cart->isCashScanAllowed());

        $tokenService = app(GateTokenService::class);
        $token = $tokenService->issueIfEnabled($cart);
        if (! $token) {
            $token = $tokenService->issue($cart);
        }

        $gateCheckIn = app(GateCheckInService::class);

        // Attempt scan while fee is unsettled -> Expect 403 GateTokenException
        try {
            $gateCheckIn->checkIn($token, $penyewa->uid, $penyewa->uid);
            $this->fail('Harusnya ditolak karena fee cash belum disetujui admin.');
        } catch (GateTokenException $e) {
            $this->assertSame(403, $e->status);
            $this->assertStringContainsString('belum diizinkan untuk dipindai', $e->getMessage());
        }

        // Admin approves scan in EventDetail
        $this->actingAs($admin);
        Livewire::test(AdminEventDetail::class, ['uid' => $event->uid])
            ->call('allowCashScan', $cart->uid)
            ->assertHasNoErrors();

        $cart->refresh();
        $this->assertTrue($cart->isCashScanAllowed());
        $this->assertTrue((bool) $cart->cash_fee_settled);

        // Gate scan succeeds now!
        $this->actingAs($penyewa);
        $checkedCart = $gateCheckIn->checkIn($token, $penyewa->uid, $penyewa->uid);
        $this->assertSame('1', (string) $checkedCart->konfirmasi);
        $this->assertNotNull($checkedCart->scanned_at);
    }

    public function test_pos_cash_checkout_with_zero_fee_allows_immediate_scan_and_direct_entry(): void
    {
        $penyewa = $this->createUser(['role' => 'penyewa']);
        $event = $this->createEvent([
            'user_uid' => $penyewa->uid,
            'cash_fee_fixed' => 0,
            'cash_fee_percent' => 0,
            'fee' => 0,
        ]);
        $ticket = $this->createHarga($event, ['harga' => 25000, 'qty' => 5]);

        $this->actingAs($penyewa);
        Livewire::test(DemoIndex::class)
            ->call('submitCashPos', [
                'event_uid' => $event->uid,
                'selected_tickets' => [
                    ['id' => $ticket->id, 'qty' => 1],
                ],
                'buyer_name' => 'Zero Fee Buyer',
                'buyer_email' => 'zero@example.com',
                'buyer_birthday' => '1999-09-09',
                'buyer_gender' => 'wanita',
                'is_direct_entry' => true,
            ])
            ->assertHasNoErrors();

        $cart = Cart::where('event_uid', $event->uid)->latest()->first();
        $this->assertNotNull($cart);
        $this->assertSame(0, (int) $cart->cash_fee_amount);
        $this->assertTrue((bool) $cart->cash_fee_settled);
        $this->assertTrue($cart->isCashScanAllowed());
        $this->assertSame('1', (string) $cart->konfirmasi); // Direct entry works when fee is 0
    }

    public function test_admin_event_detail_metrics_separates_online_fee_and_cash_fee(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $penyewa = $this->createUser(['role' => 'penyewa']);
        $event = $this->createEvent(['user_uid' => $penyewa->uid]);
        $ticket = $this->createHarga($event, ['harga' => 50000, 'qty' => 20]);

        $onlineCart = Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $penyewa->uid,
            'event_uid' => $event->uid,
            'status' => 'SUCCESS',
            'payment_type' => 'qris',
            'internet_fee' => 5000,
            'cash_fee_amount' => 0,
            'invoice' => 'INV-ONLINE-001',
            'gross_amount' => 55000,
        ]);
        DB::table('harga_carts')->insert([
            'uid' => $onlineCart->uid,
            'harga_id' => $ticket->id,
            'quantity' => 1,
            'harga_ticket' => 50000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cashCartUnsettled = Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $penyewa->uid,
            'event_uid' => $event->uid,
            'status' => 'SUCCESS',
            'payment_type' => 'cash',
            'internet_fee' => 0,
            'cash_fee_amount' => 3000,
            'cash_fee_settled' => false,
            'cash_scan_allowed_at' => null,
            'invoice' => 'CASH-UNSETTLED-001',
            'gross_amount' => 53000,
        ]);
        Cash::create([
            'uid' => (string) Str::uuid(),
            'cart_uid' => $cashCartUnsettled->uid,
            'name' => 'Cash Buyer 1',
            'email' => 'buyer1@example.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('harga_carts')->insert([
            'uid' => $cashCartUnsettled->uid,
            'harga_id' => $ticket->id,
            'quantity' => 1,
            'harga_ticket' => 50000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cashCartSettled = Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $penyewa->uid,
            'event_uid' => $event->uid,
            'status' => 'SUCCESS',
            'payment_type' => 'cash',
            'internet_fee' => 0,
            'cash_fee_amount' => 2000,
            'cash_fee_settled' => true,
            'cash_scan_allowed_at' => now(),
            'invoice' => 'CASH-SETTLED-002',
            'gross_amount' => 52000,
        ]);
        Cash::create([
            'uid' => (string) Str::uuid(),
            'cart_uid' => $cashCartSettled->uid,
            'name' => 'Cash Buyer 2',
            'email' => 'buyer2@example.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('harga_carts')->insert([
            'uid' => $cashCartSettled->uid,
            'harga_id' => $ticket->id,
            'quantity' => 1,
            'harga_ticket' => 50000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin);
        $component = Livewire::test(AdminEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'transaksi')
            ->assertSee('Fee Online (Int. Fee)')
            ->assertSee('Fee Tunai (Cash POS)')
            ->assertSee('Rp 5.000')
            ->assertSee('Rp 3.000')
            ->assertSee('Rp 2.000');

        $metrics = $component->viewData('metrics');
        $this->assertSame(5000, (int) $metrics['total_internet_fee']);
        $this->assertSame(5000, (int) $metrics['total_cash_fee']);
        $this->assertSame(3000, (int) $metrics['total_cash_fee_unsettled']);
        $this->assertSame(2000, (int) $metrics['total_cash_fee_settled']);
    }

    public function test_penyewa_dashboard_event_detail_displays_cash_fee_harus_dibayar(): void
    {
        $penyewa = $this->createUser(['role' => 'penyewa']);
        $event = $this->createEvent(['user_uid' => $penyewa->uid]);
        $ticket = $this->createHarga($event, ['harga' => 50000, 'qty' => 20]);

        $cashCartUnsettled = Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $penyewa->uid,
            'event_uid' => $event->uid,
            'status' => 'SUCCESS',
            'payment_type' => 'cash',
            'internet_fee' => 0,
            'cash_fee_amount' => 4500,
            'cash_fee_settled' => false,
            'cash_scan_allowed_at' => null,
            'invoice' => 'CASH-UNSETTLED-003',
            'gross_amount' => 54500,
        ]);
        Cash::create([
            'uid' => (string) Str::uuid(),
            'cart_uid' => $cashCartUnsettled->uid,
            'name' => 'Cash Buyer 3',
            'email' => 'buyer3@example.com',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('harga_carts')->insert([
            'uid' => $cashCartUnsettled->uid,
            'harga_id' => $ticket->id,
            'quantity' => 1,
            'harga_ticket' => 50000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($penyewa);
        $component = Livewire::test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->set('activeTab', 'transaksi')
            ->assertSee('Fee Cash Harus Dibayar')
            ->assertSee('Rp 4.500')
            ->assertSee('Kewajiban Pembayaran Biaya Layanan Tunai (Cash Fee) ke Admin');

        $metrics = $component->viewData('metrics');
        $this->assertSame(4500, (int) $metrics['total_cash_fee_unsettled']);
        $this->assertSame(4500, (int) $metrics['total_cash_fee']);
    }

    protected function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'User '.Str::random(5),
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'role' => 'penyewa',
        ], $overrides));
    }

    protected function createEvent(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'uid' => (string) Str::uuid(),
            'user_uid' => (string) Str::uuid(),
            'event' => 'Konser Test '.Str::random(4),
            'alamat' => 'Jakarta',
            'tanggal' => '2026-12-31',
            'status' => 'active',
            'fee' => 0,
            'konfirmasi' => '1',
            'cash_fee_fixed' => 0,
            'cash_fee_percent' => 0,
        ], $overrides));
    }

    protected function createHarga(Event $event, array $overrides = []): Harga
    {
        return Harga::create(array_merge([
            'uid' => $event->uid,
            'kategori' => 'Regular Ticket',
            'harga' => 50000,
            'qty' => 10,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'status' => 'active',
        ], $overrides));
    }

    protected function createSchema(): void
    {
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('user_uid')->nullable();
            $table->string('parent_uid')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->string('nomor')->nullable();
            $table->string('birthday')->nullable();
            $table->string('alamat')->nullable();
            $table->string('kota')->nullable();
            $table->string('gender')->nullable();
            $table->string('gambar')->nullable();
            $table->string('role')->default('user');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('categories', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function ($table) {
            $table->id();
            $table->string('category_id')->nullable();
            $table->string('uid');
            $table->string('user_uid')->nullable();
            $table->string('event');
            $table->string('alamat')->nullable();
            $table->string('tanggal')->nullable();
            $table->string('status')->default('active');
            $table->integer('fee')->default(0);
            $table->string('cover')->nullable();
            $table->string('slug')->nullable();
            $table->string('konfirmasi')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('map')->nullable();
            $table->boolean('payment_otp_enabled')->default(false);
            $table->string('registration_mode')->default('ticket_only');
            $table->integer('team_min_members')->nullable();
            $table->integer('team_max_members')->nullable();
            $table->unsignedBigInteger('cash_fee_fixed')->default(0);
            $table->decimal('cash_fee_percent', 5, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('talent', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('talent')->nullable();
            $table->string('gambar')->nullable();
            $table->string('link')->nullable();
            $table->timestamps();
        });

        Schema::create('fasilitas', function ($table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });

        Schema::create('event_fasilitas', function ($table) {
            $table->id();
            $table->string('event_uid')->nullable();
            $table->string('fasilitas_id')->nullable();
            $table->timestamps();
        });

        Schema::create('organizers', function ($table) {
            $table->id();
            $table->string('event_id')->nullable();
            $table->string('nama')->nullable();
            $table->string('email')->nullable();
            $table->string('nomor')->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();
        });

        Schema::create('organizer_letters', function ($table) {
            $table->id();
            $table->string('event_id')->nullable();
            $table->string('file')->nullable();
            $table->timestamps();
        });

        Schema::create('bank_accounts', function ($table) {
            $table->id();
            $table->string('event_id')->nullable();
            $table->string('bank')->nullable();
            $table->string('nomor_rekening')->nullable();
            $table->string('atas_nama')->nullable();
            $table->timestamps();
        });

        Schema::create('agreements', function ($table) {
            $table->id();
            $table->string('event_id')->nullable();
            $table->string('type')->nullable();
            $table->string('file')->nullable();
            $table->timestamps();
        });

        Schema::create('responsible_identity_documents', function ($table) {
            $table->id();
            $table->string('event_id')->nullable();
            $table->string('file')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_gateways', function ($table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('event_payment_gateways', function ($table) {
            $table->id();
            $table->unsignedBigInteger('event_id')->nullable();
            $table->unsignedBigInteger('payment_gateway_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('fee_mode')->nullable();
            $table->unsignedBigInteger('fee_fixed')->nullable();
            $table->decimal('fee_percent', 5, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('hargas', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('kategori')->nullable();
            $table->unsignedBigInteger('harga')->default(0);
            $table->integer('qty')->default(0);
            $table->integer('sold_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->string('status')->default('active');
            $table->boolean('is_promo')->default(false);
            $table->unsignedBigInteger('promo_price')->nullable();
            $table->timestamp('promo_start_at')->nullable();
            $table->timestamp('promo_end_at')->nullable();
            $table->integer('max_purchase_per_transaction')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('carts', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('user_uid')->nullable();
            $table->string('event_uid')->nullable();
            $table->string('invoice')->nullable();
            $table->string('status')->nullable();
            $table->string('konfirmasi')->nullable();
            $table->string('payment_type')->nullable();
            $table->unsignedBigInteger('gross_amount')->default(0);
            $table->unsignedBigInteger('internet_fee')->default(0);
            $table->unsignedBigInteger('cash_fee_amount')->default(0);
            $table->boolean('cash_fee_settled')->default(false);
            $table->timestamp('cash_scan_allowed_at')->nullable();
            $table->string('cash_scan_allowed_by')->nullable();
            $table->unsignedBigInteger('pajak')->default(0);
            $table->integer('pajak_persen')->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('reservation_released_at')->nullable();
            $table->string('midtrans_status')->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->string('scanned_by')->nullable();
            $table->string('scan_device_id')->nullable();
            $table->string('partner_uid')->nullable();
            $table->char('gate_token_hash', 64)->nullable()->unique();
            $table->text('gate_token_encrypted')->nullable();
            $table->char('gate_manual_code_hash', 64)->nullable()->unique();
            $table->text('gate_manual_code_encrypted')->nullable();
            $table->timestamp('gate_token_issued_at')->nullable();
            $table->unsignedInteger('gate_token_version')->default(1);
            $table->boolean('is_guest')->default(false);
            $table->string('guest_token_hash')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('harga_carts', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('orderBy')->nullable();
            $table->unsignedBigInteger('harga_id')->nullable();
            $table->string('event_uid')->nullable();
            $table->integer('quantity')->default(0);
            $table->unsignedBigInteger('harga_ticket')->default(0);
            $table->string('kategori_harga')->nullable();
            $table->string('voucher')->nullable();
            $table->unsignedBigInteger('disc')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('transactions', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('user_uid')->nullable();
            $table->string('event_uid')->nullable();
            $table->string('amount')->nullable();
            $table->unsignedBigInteger('gross_amount')->default(0);
            $table->string('invoice')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('status_transaksi')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cashes', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('uid_partner')->nullable();
            $table->string('uid_user')->nullable();
            $table->string('uid_event')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('nomor')->nullable();
            $table->string('alamat')->nullable();
            $table->string('lahir')->nullable();
            $table->string('gender')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vouchers', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('user_uid')->nullable();
            $table->string('event_uid')->nullable();
            $table->string('code');
            $table->string('unit')->default('rupiah');
            $table->unsignedBigInteger('nominal')->default(0);
            $table->unsignedBigInteger('min_beli')->default(0);
            $table->unsignedBigInteger('max_disc')->default(0);
            $table->integer('limit')->default(0);
            $table->integer('digunakan')->default(0);
            $table->string('status')->default('active');
            $table->boolean('allow_promo_tickets')->default(false);
            $table->timestamps();
        });

        Schema::create('cart_vouchers', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('event_uid')->nullable();
            $table->string('uid_vouchers')->nullable();
            $table->string('user_uid')->nullable();
            $table->string('code')->nullable();
            $table->timestamps();
        });

        Schema::create('voucher_usages', function ($table) {
            $table->id();
            $table->unsignedBigInteger('voucher_id');
            $table->string('voucher_uid')->nullable();
            $table->string('cart_uid');
            $table->string('invoice')->nullable();
            $table->string('code')->nullable();
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('partners', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('user_uid');
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('qr_scans', function ($table) {
            $table->id();
            $table->string('event_uid');
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('gate_tokens', function ($table) {
            $table->id();
            $table->string('cart_uid');
            $table->string('token_hash')->unique();
            $table->string('manual_code')->nullable();
            $table->string('manual_code_hash')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }
}

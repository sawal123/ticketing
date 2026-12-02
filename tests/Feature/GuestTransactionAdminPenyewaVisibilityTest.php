<?php

namespace Tests\Feature;

use App\Http\Controllers\Dashboard\EventTransactionPdfController;
use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Admin\EventDetail as AdminEventDetail;
use App\Livewire\Admin\TransaksiIndex as AdminTransaksiIndex;
use App\Livewire\Dashboard\EventDetail as DashboardEventDetail;
use App\Models\Cart;
use App\Models\Cash;
use App\Models\Event;
use App\Models\HargaCart;
use App\Models\User;
use App\Services\Tutorials\GettingStartedChecklistService;
use App\Services\Tutorials\TutorialProgressService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use ReflectionClass;
use Tests\TestCase;

class GuestTransactionAdminPenyewaVisibilityTest extends TestCase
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

        Schema::create('events', function ($table) {
            $table->id();
            $table->string('category_id')->nullable();
            $table->string('uid');
            $table->string('user_uid')->nullable();
            $table->string('event');
            $table->string('alamat');
            $table->string('tanggal');
            $table->string('status');
            $table->integer('fee')->default(0);
            $table->string('cover')->nullable();
            $table->string('slug')->nullable();
            $table->string('konfirmasi')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('map')->nullable();
            $table->unsignedBigInteger('pajak')->default(0);
            $table->string('start_sale')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('talent', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('talent');
            $table->string('gambar')->nullable();
            $table->string('link')->nullable();
            $table->timestamps();
        });

        Schema::create('hargas', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('kategori')->nullable();
            $table->unsignedInteger('qty')->default(0);
            $table->unsignedInteger('sold_qty')->default(0);
            $table->unsignedInteger('reserved_qty')->default(0);
            $table->unsignedBigInteger('harga')->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('carts', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('user_uid')->nullable();
            $table->string('event_uid');
            $table->string('partner_uid')->nullable();
            $table->string('invoice')->nullable();
            $table->string('status');
            $table->string('payment_type')->nullable();
            $table->unsignedBigInteger('gross_amount')->default(0);
            $table->unsignedBigInteger('internet_fee')->default(0);
            $table->unsignedBigInteger('cash_fee_amount')->default(0);
            $table->boolean('cash_fee_settled')->default(false);
            $table->timestamp('cash_scan_allowed_at')->nullable();
            $table->unsignedBigInteger('pajak')->default(0);
            $table->unsignedInteger('pajak_persen')->default(0);
            $table->string('konfirmasi')->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->string('ticket_holder_name')->nullable();
            $table->string('ticket_recipient_email')->nullable();
            $table->string('ticket_holder_phone')->nullable();
            $table->string('ticket_holder_gender')->nullable();
            $table->boolean('is_guest')->default(false);
            $table->timestamp('expires_at')->nullable();
            $table->string('link')->nullable();
            $table->timestamp('payment_link_expires_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('harga_carts', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('kategori_harga')->nullable();
            $table->unsignedBigInteger('harga_ticket')->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('disc')->default(0);
            $table->string('voucher')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cashes', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('uid_partner')->nullable();
            $table->string('uid_user')->nullable();
            $table->string('uid_event')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('nomor')->nullable();
            $table->string('alamat')->nullable();
            $table->string('lahir')->nullable();
            $table->string('gender')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function makeUser(array $attrs = []): User
    {
        return User::create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Test User',
            'email' => Str::random(8).'@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'user',
        ], $attrs));
    }

    protected function makeEvent(array $attrs = []): Event
    {
        return Event::create(array_merge([
            'uid' => (string) Str::uuid(),
            'user_uid' => (string) Str::uuid(),
            'event' => 'Konser Musik Gotik',
            'alamat' => 'Medan',
            'tanggal' => '2026-12-31',
            'status' => 'active',
            'fee' => 0,
            'pajak' => 0,
            'deskripsi' => 'Deskripsi event',
            'map' => 'https://maps.google.com',
            'start_sale' => '2026-01-01',
            'slug' => 'konser-musik-gotik',
        ], $attrs));
    }

    public function test_admin_can_see_guest_name_and_email_in_event_detail(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'name' => 'Admin User', 'email' => 'admin@gotik.test']);
        $penyewa = $this->makeUser(['role' => 'penyewa', 'name' => 'Penyewa Organizer', 'email' => 'penyewa@gotik.test']);
        $event = $this->makeEvent(['user_uid' => $penyewa->uid]);

        // 1. Guest transaction
        $guestCart = Cart::create([
            'uid' => 'cart-guest-001',
            'user_uid' => null,
            'event_uid' => $event->uid,
            'invoice' => 'INV-261125-GUEST1',
            'status' => 'SUCCESS',
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Budi Santoso Guest',
            'ticket_recipient_email' => 'budisantoso@guest.test',
            'ticket_holder_phone' => '081234567890',
            'ticket_holder_gender' => 'pria',
            'is_guest' => true,
        ]);
        HargaCart::create([
            'uid' => $guestCart->uid,
            'kategori_harga' => 'VIP',
            'harga_ticket' => 150000,
            'quantity' => 1,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(AdminEventDetail::class, ['uid' => $event->uid])
            ->set('activeTab', 'transaksi')
            ->assertSee('Budi Santoso Guest')
            ->assertSee('budisantoso@guest.test')
            ->assertSee('INV-261125-GUEST1');

        $html = $component->html();
        $this->assertStringContainsString('Budi Santoso Guest', $html);
        $this->assertStringContainsString('budisantoso@guest.test', $html);
    }

    public function test_penyewa_can_see_guest_name_and_email_in_dashboard_event_detail(): void
    {
        $penyewa = $this->makeUser(['role' => 'penyewa', 'name' => 'Penyewa Organizer', 'email' => 'penyewa@gotik.test']);
        $event = $this->makeEvent(['user_uid' => $penyewa->uid]);

        $guestCart = Cart::create([
            'uid' => 'cart-guest-002',
            'user_uid' => null,
            'event_uid' => $event->uid,
            'invoice' => 'INV-261125-GUEST2',
            'status' => 'SUCCESS',
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Siti Aminah Guest',
            'ticket_recipient_email' => 'sitiaminah@guest.test',
            'ticket_holder_phone' => '089876543210',
            'ticket_holder_gender' => 'wanita',
            'is_guest' => true,
        ]);
        HargaCart::create([
            'uid' => $guestCart->uid,
            'kategori_harga' => 'Festival',
            'harga_ticket' => 75000,
            'quantity' => 2,
        ]);

        $component = Livewire::actingAs($penyewa)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->set('activeTab', 'transaksi')
            ->assertSee('Siti Aminah Guest')
            ->assertSee('sitiaminah@guest.test')
            ->assertSee('INV-261125-GUEST2');

        $html = $component->html();
        $this->assertStringContainsString('Siti Aminah Guest', $html);
        $this->assertStringContainsString('sitiaminah@guest.test', $html);
    }

    public function test_cart_model_buyer_methods_work_across_guest_registered_and_cash(): void
    {
        $regUser = $this->makeUser(['name' => 'Registered Buyer', 'email' => 'regbuyer@gotik.test', 'nomor' => '0811111111']);
        $event = $this->makeEvent();

        // Guest Cart
        $guestCart = Cart::create([
            'uid' => 'cart-g-test',
            'user_uid' => null,
            'event_uid' => $event->uid,
            'payment_type' => 'qris',
            'status' => 'SUCCESS',
            'ticket_holder_name' => 'Guest Person',
            'ticket_recipient_email' => 'guest@test.id',
            'ticket_holder_phone' => '0822222222',
            'ticket_holder_gender' => 'pria',
            'is_guest' => true,
        ]);

        $this->assertTrue($guestCart->isGuest());
        $this->assertSame('Guest Person', $guestCart->buyerName());
        $this->assertSame('guest@test.id', $guestCart->buyerEmail());
        $this->assertSame('0822222222', $guestCart->buyerPhone());
        $this->assertSame('pria', $guestCart->buyerGender());

        // Registered User Cart
        $userCart = Cart::create([
            'uid' => 'cart-u-test',
            'user_uid' => $regUser->uid,
            'event_uid' => $event->uid,
            'payment_type' => 'qris',
            'status' => 'SUCCESS',
            'is_guest' => false,
        ]);

        $this->assertFalse($userCart->isGuest());
        $this->assertSame('Registered Buyer', $userCart->buyerName());
        $this->assertSame('regbuyer@gotik.test', $userCart->buyerEmail());
        $this->assertSame('0811111111', $userCart->buyerPhone());

        // Cash Cart
        $cashCart = Cart::create([
            'uid' => 'cart-c-test',
            'user_uid' => $regUser->uid, // Cashier
            'event_uid' => $event->uid,
            'payment_type' => 'cash',
            'status' => 'SUCCESS',
            'is_guest' => false,
        ]);
        Cash::create([
            'uid' => $cashCart->uid,
            'name' => 'Cash Customer',
            'email' => 'cash@offline.test',
            'nomor' => '0833333333',
            'gender' => 'wanita',
        ]);

        $this->assertSame('Cash Customer', $cashCart->buyerName());
        $this->assertSame('cash@offline.test', $cashCart->buyerEmail());
        $this->assertSame('0833333333', $cashCart->buyerPhone());
        $this->assertSame('wanita', $cashCart->buyerGender());
    }

    public function test_admin_transaksi_index_displays_guest_name_and_email(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'name' => 'Admin User', 'email' => 'admin@gotik.test']);
        $event = $this->makeEvent();

        $guestCart = Cart::create([
            'uid' => 'cart-guest-index',
            'user_uid' => null,
            'event_uid' => $event->uid,
            'invoice' => 'INV-261125-INDEX1',
            'status' => 'SUCCESS',
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Index Guest User',
            'ticket_recipient_email' => 'indexguest@gotik.test',
            'is_guest' => true,
        ]);
        HargaCart::create([
            'uid' => $guestCart->uid,
            'kategori_harga' => 'Reguler',
            'harga_ticket' => 50000,
            'quantity' => 1,
        ]);

        $component = Livewire::actingAs($admin)
            ->test(AdminTransaksiIndex::class)
            ->assertSee('Index Guest User')
            ->assertSee('indexguest@gotik.test')
            ->assertSee('INV-261125-INDEX1');

        $html = $component->html();
        $this->assertStringContainsString('Index Guest User', $html);
        $this->assertStringContainsString('indexguest@gotik.test', $html);
    }

    public function test_transaction_tab_separates_online_and_cash_omzet_and_respects_payment_filters(): void
    {
        $penyewa = $this->makeUser(['role' => 'penyewa', 'name' => 'EO Omzet', 'email' => 'eo-omzet@gotik.test']);
        $registeredBuyer = $this->makeUser(['role' => 'user', 'name' => 'Member Online', 'email' => 'member@gotik.test']);
        $event = $this->makeEvent(['user_uid' => $penyewa->uid]);

        // 1. Registered Online Transaction: Rp 100.000
        $userCart = Cart::create([
            'uid' => 'cart-online-user',
            'user_uid' => $registeredBuyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-ONLINE-USER',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'bank_transfer',
            'gross_amount' => 104000,
            'internet_fee' => 4000,
            'pajak' => 0,
            'is_guest' => false,
        ]);
        HargaCart::create([
            'uid' => $userCart->uid,
            'kategori_harga' => 'Reguler',
            'harga_ticket' => 100000,
            'quantity' => 1,
            'disc' => 0,
        ]);

        // 2. Guest Online Transaction (user_uid = null, payment_type = null): Rp 150.000
        $guestCart = Cart::create([
            'uid' => 'cart-online-guest',
            'user_uid' => null,
            'event_uid' => $event->uid,
            'invoice' => 'INV-ONLINE-GUEST',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => null,
            'gross_amount' => 150000,
            'internet_fee' => 0,
            'pajak' => 0,
            'ticket_holder_name' => 'Rina Guest Runner',
            'ticket_recipient_email' => 'rina@guest.test',
            'is_guest' => true,
        ]);
        HargaCart::create([
            'uid' => $guestCart->uid,
            'kategori_harga' => 'Size L',
            'harga_ticket' => 75000,
            'quantity' => 2,
            'disc' => 0,
        ]);

        // 3. Cash POS Transaction: Rp 80.000
        $cashCart = Cart::create([
            'uid' => 'cart-pos-cash',
            'user_uid' => $penyewa->uid,
            'event_uid' => $event->uid,
            'invoice' => 'CASH-POS-001',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'cash',
            'gross_amount' => 81000,
            'internet_fee' => 1000,
            'cash_fee_amount' => 1000,
            'pajak' => 0,
            'is_guest' => false,
        ]);
        HargaCart::create([
            'uid' => $cashCart->uid,
            'kategori_harga' => 'OTS',
            'harga_ticket' => 80000,
            'quantity' => 1,
            'disc' => 0,
        ]);
        Cash::create([
            'uid' => $cashCart->uid,
            'uid_user' => $penyewa->uid,
            'uid_event' => $event->uid,
            'name' => 'Andi Tunai',
            'email' => 'andi@cash.test',
        ]);

        $component = Livewire::actingAs($penyewa)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->set('activeTab', 'transaksi')
            ->assertSee('Total Omzet')
            ->assertSee('Omzet Online')
            ->assertSee('Omzet Cash')
            ->assertSee('330.000')
            ->assertSee('250.000')
            ->assertSee('80.000');

        $metricsAll = $component->viewData('metrics');
        $this->assertSame(330000, $metricsAll['total_revenue']);
        $this->assertSame(250000, $metricsAll['online_revenue']);
        $this->assertSame(80000, $metricsAll['cash_revenue']);

        // Filter Non-Tunai (Online) keeps guest cart with null payment_type
        $component->set('filterPayment', 'non-cash');
        $metricsOnline = $component->viewData('metrics');
        $this->assertSame(250000, $metricsOnline['total_revenue']);
        $this->assertSame(250000, $metricsOnline['online_revenue']);
        $this->assertSame(0, $metricsOnline['cash_revenue']);

        // Filter Tunai (Cash)
        $component->set('filterPayment', 'cash');
        $metricsCash = $component->viewData('metrics');
        $this->assertSame(80000, $metricsCash['total_revenue']);
        $this->assertSame(0, $metricsCash['online_revenue']);
        $this->assertSame(80000, $metricsCash['cash_revenue']);
    }

    public function test_export_pdf_and_excel_include_guest_transactions_and_match_dashboard_omzet_totals(): void
    {
        $penyewa = $this->makeUser(['role' => 'penyewa', 'name' => 'Fun Run 2026', 'email' => 'funrun@gotik.test']);
        $member = $this->makeUser(['role' => 'user', 'name' => 'Member Satu', 'email' => 'member1@gotik.test']);
        $event = $this->makeEvent(['user_uid' => $penyewa->uid, 'event' => 'Fun Run 2026']);

        // Registered user online: Rp 120.000
        $memberCart = Cart::create([
            'uid' => 'cart-exp-member',
            'user_uid' => $member->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-EXP-MEMBER',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'gross_amount' => 120000,
            'internet_fee' => 0,
            'pajak' => 0,
            'is_guest' => false,
        ]);
        HargaCart::create([
            'uid' => $memberCart->uid,
            'kategori_harga' => '5K Early Bird',
            'harga_ticket' => 120000,
            'quantity' => 1,
            'disc' => 0,
        ]);

        // Guest online (user_uid = null): Rp 300.000 after Rp 20.000 discount
        $guestCart = Cart::create([
            'uid' => 'cart-exp-guest',
            'user_uid' => null,
            'event_uid' => $event->uid,
            'invoice' => 'INV-EXP-GUEST',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'gross_amount' => 300000,
            'internet_fee' => 0,
            'pajak' => 0,
            'ticket_holder_name' => 'Dimas Guest Pelari',
            'ticket_recipient_email' => 'dimas@guest.test',
            'is_guest' => true,
        ]);
        HargaCart::create([
            'uid' => $guestCart->uid,
            'kategori_harga' => '10K Reguler',
            'harga_ticket' => 160000,
            'quantity' => 2,
            'disc' => 20000,
        ]);

        // Cash POS: Rp 90.000
        $cashCart = Cart::create([
            'uid' => 'cart-exp-cash',
            'user_uid' => $penyewa->uid,
            'event_uid' => $event->uid,
            'invoice' => 'CASH-EXP-001',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'cash',
            'gross_amount' => 90000,
            'internet_fee' => 0,
            'pajak' => 0,
            'is_guest' => false,
        ]);
        HargaCart::create([
            'uid' => $cashCart->uid,
            'kategori_harga' => '5K On The Spot',
            'harga_ticket' => 90000,
            'quantity' => 1,
            'disc' => 0,
        ]);
        Cash::create([
            'uid' => $cashCart->uid,
            'uid_user' => $penyewa->uid,
            'uid_event' => $event->uid,
            'name' => 'Pembeli Loket',
            'email' => 'loket@cash.test',
        ]);

        $dashboardMetrics = Livewire::actingAs($penyewa)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->set('activeTab', 'transaksi')
            ->viewData('metrics');

        // Dashboard metrics: Online = 120k + 300k = 420k, Cash = 90k, Total = 510k
        $this->assertSame(420000, $dashboardMetrics['online_revenue']);
        $this->assertSame(90000, $dashboardMetrics['cash_revenue']);
        $this->assertSame(510000, $dashboardMetrics['total_revenue']);

        // PDF export query & totals must include Guest transaction and match Dashboard 100%
        $pdfController = app(EventTransactionPdfController::class);
        $exportQueryMethod = (new ReflectionClass($pdfController))->getMethod('exportQuery');
        $exportQueryMethod->setAccessible(true);
        $totalsMethod = (new ReflectionClass($pdfController))->getMethod('exportSnapshotTotalsFromRows');
        $totalsMethod->setAccessible(true);

        $pdfRows = $exportQueryMethod->invoke($pdfController, $event->uid, [
            'payment' => 'all',
            'search' => '',
            'range' => null,
            'dateRange' => null,
        ])->get();

        $this->assertCount(3, $pdfRows);
        $this->assertTrue($pdfRows->contains(fn ($r) => $r->invoice === 'INV-EXP-GUEST' && $r->buyer_name === 'Dimas Guest Pelari'));

        $pdfTotals = $totalsMethod->invoke($pdfController, $pdfRows);
        $this->assertSame($dashboardMetrics['total_revenue'], $pdfTotals['owner_revenue']);
        $this->assertSame($dashboardMetrics['online_revenue'], $pdfTotals['online_revenue']);
        $this->assertSame($dashboardMetrics['cash_revenue'], $pdfTotals['cash_revenue']);

        $pdfHtml = view('exports.transactions-print', [
            'event' => $event,
            'transactions' => $pdfRows,
            'filter_info' => 'Semua Data',
            'exportTotals' => $pdfTotals,
        ])->render();

        $this->assertStringContainsString('Dimas Guest Pelari', $pdfHtml);
        $this->assertStringContainsString('OMZET ONLINE', $pdfHtml);
        $this->assertStringContainsString('Rp 420.000', $pdfHtml);
        $this->assertStringContainsString('OMZET CASH', $pdfHtml);
        $this->assertStringContainsString('Rp 90.000', $pdfHtml);
        $this->assertStringContainsString('Rp 510.000', $pdfHtml);

        // Search by Guest name in PDF export query works too
        $guestSearchRows = $exportQueryMethod->invoke($pdfController, $event->uid, [
            'payment' => 'all',
            'search' => 'Dimas Guest',
            'range' => null,
            'dateRange' => null,
        ])->get();
        $this->assertCount(1, $guestSearchRows);
        $this->assertSame('INV-EXP-GUEST', $guestSearchRows->first()->invoice);

        // Excel/CSV export from DashboardEventDetail also matches Dashboard totals 100%
        $this->actingAs($penyewa);
        $detailComponent = new DashboardEventDetail;
        $detailComponent->eventUid = $event->uid;

        ob_start();
        $detailComponent->exportExcel()->sendContent();
        $csv = ob_get_clean();

        $this->assertStringContainsString('Dimas Guest Pelari', $csv);
        $this->assertStringContainsString('"OMZET ONLINE";420000', $csv);
        $this->assertStringContainsString('"OMZET CASH";90000', $csv);
        $this->assertStringContainsString('"TOTAL OMZET SELURUH DATA";510000', $csv);
    }
}

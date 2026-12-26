<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Jobs\sendEmailETransaksi;
use App\Livewire\Admin\EventIndex;
use App\Mail\OrderLookupOtpMail;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventWaitlist;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\Term;
use App\Models\TermAcceptance;
use App\Models\User;
use App\Services\Tickets\GateTokenService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class LandingBuyerServicesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        Config::set('queue.default', 'sync');
        Config::set('gate-tokens.key', 'base64:'.base64_encode(str_repeat('g', 32)));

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
    }

    public function test_landing_filters_by_category_promo_and_shows_pending_payment_banner(): void
    {
        $organizer = $this->createUser();
        $buyer = $this->createUser(['email' => 'buyer@example.com', 'role' => 'user']);

        $musicCat = Category::create(['name' => 'Konser Musik', 'slug' => 'konser-musik']);
        $sportCat = Category::create(['name' => 'Olahraga', 'slug' => 'olahraga']);

        $promoEvent = $this->createEvent($organizer, [
            'event' => 'Konser Promo Malam',
            'slug' => 'konser-promo-malam',
            'category_id' => $musicCat->id,
            'tanggal' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);
        Harga::forceCreate([
            'uid' => $promoEvent->uid,
            'event_uid' => $promoEvent->uid,
            'kategori' => 'VIP',
            'harga' => '200000',
            'qty' => 20,
            'status' => 'active',
            'is_promo' => true,
            'promo_type' => 'persen',
            'promo_value' => 25,
        ]);

        $normalEvent = $this->createEvent($organizer, [
            'event' => 'Lari Pagi',
            'slug' => 'lari-pagi',
            'category_id' => $sportCat->id,
            'tanggal' => now()->addDays(10)->format('Y-m-d H:i:s'),
        ]);
        Harga::forceCreate([
            'uid' => $normalEvent->uid,
            'event_uid' => $normalEvent->uid,
            'kategori' => 'Reguler',
            'harga' => '100000',
            'qty' => 50,
            'status' => 'active',
        ]);

        Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'is_guest' => false,
            'event_uid' => $promoEvent->uid,
            'invoice' => 'INV-PENDING-1',
            'status' => Cart::STATUS_UNPAID,
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($buyer);
        View::share('user', $buyer);

        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $homeResponse->assertSee('Pembayaran Tertunda');
        $homeResponse->assertSee('INV-PENDING-1');
        $homeResponse->assertSee('Konser Promo Malam');
        $homeResponse->assertSee('Lari Pagi');
        $homeResponse->assertSee('landing-filter-panel');
        $homeResponse->assertSee('id="temukan-acaramu"', false);
        $homeResponse->assertDontSeeHtml('class="btn-viewall"');
        $homeResponse->assertDontSeeHtml('class="section-label"');
        $homeResponse->assertDontSeeHtml('class="lf-group-label"');

        auth()->logout();
        View::share('user', null);

        $promoResponse = $this->get('/?filter=promo');
        $promoResponse->assertOk();
        $promoResponse->assertSee('Konser Promo Malam');
        $promoResponse->assertDontSee('Lari Pagi');

        $categoryResponse = $this->get('/?kategori=olahraga');
        $categoryResponse->assertOk();
        $categoryResponse->assertSee('Lari Pagi');
        $categoryResponse->assertDontSee('Konser Promo Malam');
        $categoryResponse->assertSeeHtml('href="'.url('/?kategori=olahraga#temukan-acaramu').'"');
        $categoryResponse->assertSeeHtml('lf-chip lf-chip--cat active');
        $this->assertSame(1, substr_count($categoryResponse->getContent(), 'class="lf-chip lf-chip--cat active"'));

        $ajaxPromoResponse = $this->getJson('/?filter=promo&ajax_events=1');
        $ajaxPromoResponse->assertOk()
            ->assertJsonPath('activeFilter', 'promo')
            ->assertJsonPath('activeCategory', '');
        $this->assertStringContainsString('Konser Promo Malam', $ajaxPromoResponse->json('html'));
        $this->assertStringNotContainsString('Lari Pagi', $ajaxPromoResponse->json('html'));

        $ajaxCategoryResponse = $this->getJson('/?kategori=olahraga&ajax_events=1');
        $ajaxCategoryResponse->assertOk()
            ->assertJsonPath('activeCategory', 'olahraga');
        $this->assertStringContainsString('Lari Pagi', $ajaxCategoryResponse->json('html'));
        $this->assertStringNotContainsString('Konser Promo Malam', $ajaxCategoryResponse->json('html'));
    }

    public function test_order_lookup_requires_otp_and_allows_resending_own_ticket_only(): void
    {
        Mail::fake();
        Bus::fake([sendEmailETransaksi::class]);

        $organizer = $this->createUser();
        $event = $this->createEvent($organizer, ['event' => 'Festival Nusantara', 'slug' => 'festival-nusantara']);
        $harga = Harga::forceCreate([
            'uid' => $event->uid,
            'event_uid' => $event->uid,
            'kategori' => 'Festival',
            'harga' => '150000',
            'qty' => 30,
            'status' => 'active',
        ]);

        $myCart = Cart::create([
            'uid' => (string) Str::uuid(),
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-MY-TICKET',
            'ticket_holder_name' => 'Budi',
            'ticket_recipient_email' => 'budi@example.com',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'gross_amount' => 150000,
        ]);
        HargaCart::forceCreate([
            'uid' => $myCart->uid,
            'harga_id' => $harga->id,
            'kategori' => 'Festival',
            'quantity' => 1,
            'harga_ticket' => 150000,
        ]);

        $otherCart = Cart::create([
            'uid' => (string) Str::uuid(),
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-OTHER-USER',
            'ticket_holder_name' => 'Siti',
            'ticket_recipient_email' => 'siti@example.com',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'gross_amount' => 150000,
        ]);

        $sentOtp = null;
        $this->post('/cek-pesanan/send-otp', ['email' => 'budi@example.com'])
            ->assertRedirect('/cek-pesanan');

        Mail::assertSent(OrderLookupOtpMail::class, function (OrderLookupOtpMail $mail) use (&$sentOtp) {
            $sentOtp = $mail->otp;

            return true;
        });

        $this->assertNotNull($sentOtp);

        // Wrong OTP must fail
        $this->post('/cek-pesanan/verify-otp', [
            'email' => 'budi@example.com',
            'otp' => '000000',
        ])->assertSessionHas('lookup_error');

        // Valid OTP must unlock Budi's order only
        $this->post('/cek-pesanan/verify-otp', [
            'email' => 'budi@example.com',
            'otp' => $sentOtp,
        ])->assertRedirect('/cek-pesanan');

        $lookupPage = $this->get('/cek-pesanan');
        $lookupPage->assertOk();
        $lookupPage->assertSee('INV-MY-TICKET');
        $lookupPage->assertDontSee('INV-OTHER-USER');

        // Resend own ticket succeeds
        $this->post('/cek-pesanan/'.$myCart->uid.'/resend-ticket')
            ->assertSessionHas('lookup_success');

        Bus::assertDispatched(sendEmailETransaksi::class, function (sendEmailETransaksi $job) use ($myCart) {
            return $job->cartUid === $myCart->uid && $job->isResend === true;
        });

        // Cannot resend another user's ticket
        $this->post('/cek-pesanan/'.$otherCart->uid.'/resend-ticket')
            ->assertSessionHas('lookup_error');
    }

    public function test_help_verify_event_waitlist_and_my_tickets(): void
    {
        $organizer = $this->createUser(['name' => 'Promotor Resmi']);
        $buyer = $this->createUser(['email' => 'tiketku@example.com', 'role' => 'user']);

        $confirmed = $this->createEvent($organizer, [
            'event' => 'Konser Resmi 2026',
            'slug' => 'konser-resmi-2026',
            'konfirmasi' => '1',
            'tanggal' => now()->addDays(7)->format('Y-m-d H:i:s'),
        ]);
        $unconfirmed = $this->createEvent($organizer, [
            'event' => 'Konser Palsu Draft',
            'slug' => 'konser-palsu-draft',
            'konfirmasi' => '0',
        ]);

        $this->get('/bantuan')->assertOk()->assertSee('Kebijakan Refund');

        $verifyRes = $this->get('/verifikasi-event?q=Konser');
        $verifyRes->assertOk();
        $verifyRes->assertSee('Konser Resmi 2026');
        $verifyRes->assertDontSee('Konser Palsu Draft');

        // Waitlist stores once without duplicate error
        $this->post('/event/'.$confirmed->slug.'/waitlist', ['email' => 'waiter@example.com'])
            ->assertSessionHas('waitlist_success');
        $this->post('/event/'.$confirmed->slug.'/waitlist', ['email' => 'WAITER@example.com'])
            ->assertSessionHas('waitlist_success');
        $this->assertSame(1, EventWaitlist::where('event_uid', $confirmed->uid)->count());

        // My tickets requires auth
        $this->get('/tiket-saya')->assertRedirect('/');

        Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'is_guest' => false,
            'event_uid' => $confirmed->uid,
            'invoice' => 'INV-ACTIVE-TICKET',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
        ]);

        $this->actingAs($buyer);
        View::share('user', $buyer);

        $this->get('/tiket-saya')
            ->assertOk()
            ->assertSee('INV-ACTIVE-TICKET')
            ->assertSee('Konser Resmi 2026');
    }

    public function test_ticket_authenticity_check_verifies_qr_and_manual_code_without_exposing_pii(): void
    {
        $organizer = $this->createUser(['name' => 'Promotor Aman']);
        $event = $this->createEvent($organizer, [
            'event' => 'Konser Anti Calo',
            'slug' => 'konser-anti-calo',
        ]);

        $tokens = app(GateTokenService::class);
        $validQrToken = $tokens->generate();
        $validManualCode = $tokens->generateManualCode();

        $unusedCart = Cart::create([
            'uid' => (string) Str::uuid(),
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-SECRET-999',
            'ticket_holder_name' => 'Rahasia Pembeli',
            'ticket_recipient_email' => 'rahasia@example.com',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'gate_token_hash' => $tokens->hash($validQrToken),
            'gate_manual_code_hash' => $tokens->hashManualCode($validManualCode),
        ]);
        HargaCart::forceCreate([
            'uid' => $unusedCart->uid,
            'harga_id' => 1,
            'kategori' => 'VIP',
            'quantity' => 2,
            'harga_ticket' => 250000,
        ]);

        $usedQrToken = $tokens->generate();
        Cart::create([
            'uid' => (string) Str::uuid(),
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-USED-111',
            'ticket_holder_name' => 'Pemilik Lama',
            'ticket_recipient_email' => 'lama@example.com',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'gate_token_hash' => $tokens->hash($usedQrToken),
            'scanned_at' => now()->subHour(),
        ]);

        $this->get('/cek-tiket')->assertOk()->assertSee('Cek Keaslian QR Code');

        // 1. Valid QR token: shows valid status & event info, hides buyer PII
        $qrRes = $this->post('/cek-tiket', ['code' => $validQrToken]);
        $qrRes->assertOk();
        $qrRes->assertSee('Tiket Asli &amp; Belum Digunakan', false);
        $qrRes->assertSee('Konser Anti Calo');
        $qrRes->assertSee('VIP (2x)');
        $qrRes->assertDontSee('Rahasia Pembeli');
        $qrRes->assertDontSee('rahasia@example.com');
        $qrRes->assertDontSee('INV-SECRET-999');

        // 2. Valid formatted manual code (with hyphen & lowercase)
        $formattedManual = strtolower(substr($validManualCode, 0, 4).'-'.substr($validManualCode, 4, 4));
        $manualRes = $this->post('/cek-tiket', ['code' => $formattedManual]);
        $manualRes->assertOk();
        $manualRes->assertSee('Tiket Asli &amp; Belum Digunakan', false);
        $manualRes->assertSee('Konser Anti Calo');

        // 3. Already scanned ticket
        $usedRes = $this->post('/cek-tiket', ['code' => $usedQrToken]);
        $usedRes->assertOk();
        $usedRes->assertSee('Tiket Asli — Sudah Digunakan (Check-in)');

        // 4. Invalid / random code
        $invalidRes = $this->post('/cek-tiket', ['code' => 'INVALID-CODE']);
        $invalidRes->assertOk();
        $invalidRes->assertSee('Tiket Tidak Valid atau Tidak Ditemukan');
    }

    public function test_term_acceptance_requires_login_and_persists_to_database(): void
    {
        Term::forceCreate([
            'title' => 'Pendaftaran',
            'term' => '<p>Syarat dan ketentuan uji coba.</p>',
        ]);

        // Guest sees sign-in prompt and cannot submit acceptance
        $this->get('/term')
            ->assertOk()
            ->assertSee('Sign In untuk Menyetujui')
            ->assertDontSee(route('term.accept'));

        $this->post('/term/accept')->assertRedirect('/');
        $this->assertSame(0, TermAcceptance::count());

        // Logged-in user can accept and record is persisted in database
        $buyer = $this->createUser(['email' => 'pembeli-term@example.com', 'role' => 'user']);
        $this->actingAs($buyer);
        View::share('user', $buyer);

        $this->get('/term')
            ->assertOk()
            ->assertSee('Saya Setuju')
            ->assertSee(route('term.accept'));

        $this->post('/term/accept')
            ->assertRedirect('/term')
            ->assertSessionHas('term_success');

        $acceptance = TermAcceptance::where('user_uid', $buyer->uid)->first();
        $this->assertNotNull($acceptance);
        $this->assertNotNull($acceptance->accepted_at);

        $this->get('/term')
            ->assertOk()
            ->assertSee('Sudah Disetujui');
    }

    public function test_admin_can_hide_event_from_landing_while_keeping_direct_ticket_url_accessible(): void
    {
        $admin = $this->createUser(['email' => 'admin-hide@example.com', 'role' => 'admin']);
        $penyewa = $this->createUser(['email' => 'penyewa-hide@example.com', 'role' => 'penyewa']);

        $publicEvent = $this->createEvent($penyewa, [
            'event' => 'Konser Publik',
            'slug' => 'konser-publik',
            'show_on_landing' => true,
        ]);

        $testingEvent = $this->createEvent($penyewa, [
            'event' => 'Event Testing Prod',
            'slug' => 'event-testing-prod',
            'show_on_landing' => true,
        ]);

        // Non-admin cannot toggle show_on_landing
        $this->actingAs($penyewa);
        Livewire::test(EventIndex::class)
            ->call('toggleShowOnLanding', $testingEvent->uid)
            ->assertForbidden();

        // Admin hides testingEvent from landing
        $this->actingAs($admin);
        Livewire::test(EventIndex::class)
            ->call('toggleShowOnLanding', $testingEvent->uid)
            ->assertHasNoErrors()
            ->assertSee('Disembunyikan');

        $testingEvent->refresh();
        $this->assertFalse($testingEvent->isVisibleOnLanding());

        // Hidden event is excluded from /, /search, and /verifikasi-event
        $this->get('/')->assertOk()->assertSee('Konser Publik')->assertDontSee('Event Testing Prod');
        $this->get('/search')->assertOk()->assertSee('Konser Publik')->assertDontSee('Event Testing Prod');
        $this->get('/verifikasi-event?q=Testing')->assertOk()->assertDontSee('Event Testing Prod');

        // Direct URL /ticket/{slug} remains accessible!
        $this->get('/ticket/'.$testingEvent->slug)
            ->assertOk()
            ->assertSee('Event Testing Prod');

        // Admin can re-enable visibility
        Livewire::test(EventIndex::class)
            ->call('toggleShowOnLanding', $testingEvent->uid)
            ->assertHasNoErrors();

        $this->get('/')->assertOk()->assertSee('Event Testing Prod');
    }

    private function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'User '.Str::random(5),
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'role' => 'penyewa',
        ], $overrides));
    }

    private function createEvent(User $organizer, array $overrides = []): Event
    {
        return Event::create(array_merge([
            'uid' => (string) Str::uuid(),
            'user_uid' => $organizer->uid,
            'event' => 'Event '.Str::random(5),
            'alamat' => 'Jakarta Selatan',
            'tanggal' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'status' => 'active',
            'konfirmasi' => '1',
            'slug' => Str::slug('event-'.Str::random(6)),
        ], $overrides));
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('role')->default('user');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('landings', function (Blueprint $table) {
            $table->id();
            $table->string('description')->nullable();
            $table->string('keyword')->nullable();
            $table->string('logo')->nullable();
            $table->string('icon')->nullable();
            $table->timestamps();
        });

        Schema::create('sliders', function (Blueprint $table) {
            $table->id();
            $table->string('gambar')->nullable();
            $table->string('url')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('uid')->unique();
            $table->string('user_uid');
            $table->string('event');
            $table->string('alamat')->nullable();
            $table->string('tanggal')->nullable();
            $table->string('status')->default('active');
            $table->string('cover')->nullable();
            $table->string('slug')->unique();
            $table->string('konfirmasi')->default('1');
            $table->boolean('show_on_landing')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('talent', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->string('talent')->nullable();
            $table->timestamps();
        });

        Schema::create('fasilitas', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->string('fasilitas')->nullable();
            $table->timestamps();
        });

        Schema::create('event_fasilitas', function (Blueprint $table) {
            $table->id();
            $table->string('event_uid');
            $table->unsignedBigInteger('fasilitas_id');
            $table->timestamps();
        });

        Schema::create('hargas', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->string('event_uid');
            $table->string('kategori');
            $table->string('harga');
            $table->integer('qty')->default(0);
            $table->integer('sold_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->string('status')->default('active');
            $table->boolean('is_promo')->default(false);
            $table->string('promo_type')->nullable();
            $table->integer('promo_value')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('user_uid')->nullable();
            $table->boolean('is_guest')->default(false);
            $table->string('event_uid');
            $table->string('invoice')->nullable();
            $table->string('ticket_holder_name')->nullable();
            $table->string('ticket_recipient_email')->nullable();
            $table->string('guest_token_hash')->nullable();
            $table->string('guest_session_key')->nullable();
            $table->string('gate_token_hash')->nullable();
            $table->text('gate_token_encrypted')->nullable();
            $table->string('gate_manual_code_hash')->nullable();
            $table->text('gate_manual_code_encrypted')->nullable();
            $table->timestamp('gate_token_issued_at')->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->integer('gate_token_version')->default(1);
            $table->string('status')->default('UNPAID');
            $table->string('konfirmasi')->default('0');
            $table->string('link')->nullable();
            $table->string('payment_type')->nullable();
            $table->integer('gross_amount')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('harga_carts', function (Blueprint $table) {
            $table->id();
            $table->string('uid');
            $table->unsignedBigInteger('harga_id')->nullable();
            $table->string('kategori')->nullable();
            $table->integer('quantity')->default(1);
            $table->integer('harga_ticket')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('event_waitlists', function (Blueprint $table) {
            $table->id();
            $table->string('event_uid')->index();
            $table->string('email');
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['event_uid', 'email']);
        });

        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('term')->nullable();
            $table->timestamps();
        });

        Schema::create('term_acceptances', function (Blueprint $table) {
            $table->id();
            $table->string('user_uid')->unique();
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
        });
    }
}

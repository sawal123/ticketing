<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Dashboard\PartnerIndex;
use App\Models\Cart;
use App\Models\Event;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PartnerCommissionPortalAndPayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
    }

    public function test_partner_model_generates_access_token_and_portal_url(): void
    {
        $tenant = $this->user('penyewa');
        $event = $this->event($tenant);

        $partner = Partner::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event_uid' => $event->uid,
            'referensi' => 'PARTNER-TEST1',
            'name' => 'Influencer Music',
            'email' => 'partner1@example.test',
            'hp' => '08123456789',
            'alamat' => 'Jl. Partner No 1',
            'city' => 'Jakarta',
            'status' => 'active',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'PT Influencer',
        ]);

        $this->assertNotEmpty($partner->access_token);
        $this->assertStringContainsString('/partner/portal/'.$partner->access_token, $partner->portalUrl());
    }

    public function test_partner_portal_displays_partner_metrics_and_transactions(): void
    {
        $tenant = $this->user('penyewa');
        $event = $this->event($tenant);

        $partner = Partner::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event_uid' => $event->uid,
            'referensi' => 'PARTNER-PORTAL',
            'name' => 'Portal Partner VIP',
            'email' => 'portal@example.test',
            'hp' => '08123456789',
            'alamat' => 'Jakarta Selatan',
            'city' => 'Jakarta',
            'status' => 'active',
            'commission_type' => 'persen',
            'commission_value' => 10,
            'bank_name' => 'Bank Mandiri',
            'bank_account_number' => '9876543210',
            'bank_account_name' => 'Portal User',
        ]);

        $cart1 = $this->createCartWithCommission($tenant, $event, $partner, 150000, 15000, true);
        $cart2 = $this->createCartWithCommission($tenant, $event, $partner, 200000, 20000, false);

        $response = $this->get(route('partner.portal', ['token' => $partner->access_token]));

        $response->assertOk();
        $response->assertSee('Portal Partner VIP');
        $response->assertSee('PARTNER-PORTAL');
        $response->assertSee('Bank Mandiri');
        $response->assertSee('9876543210');
        $response->assertSee('Portal User');
        $response->assertSee($cart1->invoice);
        $response->assertSee($cart2->invoice);
        $response->assertSee('Lunas');
        $response->assertSee('Menunggu Transfer');
        $response->assertSee('partner-portal-hero');
        $response->assertSee('partner-portal-copy-btn');
        $response->assertSee('Salin Link Promosi');
        $response->assertDontSee('data-lucide=');
    }

    public function test_partner_portal_returns_404_for_invalid_token(): void
    {
        $response = $this->get('/partner/portal/invalid-token-123');

        $response->assertNotFound();
    }

    public function test_eo_can_mark_individual_commission_as_paid_and_unpaid_in_dashboard(): void
    {
        $tenant = $this->user('penyewa');
        $event = $this->event($tenant);

        $partner = Partner::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event_uid' => $event->uid,
            'referensi' => 'PARTNER-PAYOUT',
            'name' => 'Partner Payout',
            'email' => 'payout@example.test',
            'hp' => '08123456789',
            'alamat' => 'Jakarta',
            'city' => 'Jakarta',
            'status' => 'active',
        ]);

        $cart = $this->createCartWithCommission($tenant, $event, $partner, 100000, 10000, false);

        $component = Livewire::actingAs($tenant)
            ->test(PartnerIndex::class)
            ->call('openTransactionsModal', $partner->id);

        $component->assertSeeHtml('max-w-3xl')
            ->assertSeeHtml('p-4 rounded-xl border border-slate-200');

        $this->assertFalse((bool) $cart->fresh()->partner_commission_settled);

        // Mark Paid
        $component->call('markCommissionPaid', $cart->uid, 'TRF-BCA-001');

        $this->assertTrue((bool) $cart->fresh()->partner_commission_settled);
        $this->assertSame($tenant->uid, $cart->fresh()->partner_commission_settled_by);
        $this->assertSame('TRF-BCA-001', $cart->fresh()->partner_payout_reference);

        // Revert Unpaid
        $component->call('markCommissionUnpaid', $cart->uid);

        $this->assertFalse((bool) $cart->fresh()->partner_commission_settled);
        $this->assertNull($cart->fresh()->partner_commission_settled_at);
        $this->assertNull($cart->fresh()->partner_commission_settled_by);
    }

    public function test_eo_can_mark_all_commissions_as_paid_in_batch(): void
    {
        $tenant = $this->user('penyewa');
        $event = $this->event($tenant);

        $partner = Partner::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event_uid' => $event->uid,
            'referensi' => 'PARTNER-BATCH',
            'name' => 'Partner Batch',
            'email' => 'batch@example.test',
            'hp' => '08123456789',
            'alamat' => 'Jakarta',
            'city' => 'Jakarta',
            'status' => 'active',
        ]);

        $cart1 = $this->createCartWithCommission($tenant, $event, $partner, 100000, 10000, false);
        $cart2 = $this->createCartWithCommission($tenant, $event, $partner, 200000, 20000, false);

        Livewire::actingAs($tenant)
            ->test(PartnerIndex::class)
            ->call('markAllCommissionsPaid', $partner->id, 'BATCH-PAYOUT-NOV');

        $this->assertTrue((bool) $cart1->fresh()->partner_commission_settled);
        $this->assertTrue((bool) $cart2->fresh()->partner_commission_settled);
        $this->assertSame('BATCH-PAYOUT-NOV', $cart1->fresh()->partner_payout_reference);
        $this->assertSame('BATCH-PAYOUT-NOV', $cart2->fresh()->partner_payout_reference);
    }

    public function test_eo_cannot_manage_payouts_for_unauthorized_partner(): void
    {
        $tenant1 = $this->user('penyewa');
        $tenant2 = $this->user('penyewa');
        $event = $this->event($tenant1);

        $partner = Partner::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant1->uid,
            'event_uid' => $event->uid,
            'referensi' => 'PARTNER-TENANT1',
            'name' => 'Partner Tenant 1',
            'email' => 'p1@example.test',
            'hp' => '08123456789',
            'alamat' => 'Jakarta',
            'city' => 'Jakarta',
            'status' => 'active',
        ]);

        // Tenant 2 tries to call markAllCommissionsPaid on Tenant 1's partner
        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs($tenant2)
            ->test(PartnerIndex::class)
            ->call('markAllCommissionsPaid', $partner->id);
    }

    public function test_partner_form_saves_bank_account_info_for_payout(): void
    {
        $tenant = $this->user('penyewa');
        $event = $this->event($tenant);

        Livewire::actingAs($tenant)
            ->test(PartnerIndex::class)
            ->call('openCreateModal')
            ->set('name', 'Mitra Tiket Media')
            ->set('email', 'mitra@media.test')
            ->set('hp', '081999888777')
            ->set('city', 'Bandung')
            ->set('alamat', 'Jl. Asia Afrika')
            ->set('selected_event_uid', $event->uid)
            ->set('bank_name', 'Bank Central Asia')
            ->set('bank_account_number', '5544332211')
            ->set('bank_account_name', 'PT Media Tiket')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('partners', [
            'name' => 'Mitra Tiket Media',
            'email' => 'mitra@media.test',
            'bank_name' => 'Bank Central Asia',
            'bank_account_number' => '5544332211',
            'bank_account_name' => 'PT Media Tiket',
        ]);
    }

    private function createCartWithCommission(User $tenant, Event $event, Partner $partner, int $grossAmount, int $commission, bool $settled = false): Cart
    {
        $harga = Harga::create([
            'uid' => (string) Str::uuid(),
            'kategori' => 'VIP',
            'harga' => $grossAmount,
            'qty' => 10,
            'sold_qty' => 1,
            'reserved_qty' => 0,
            'max_order_qty' => 5,
            'status' => 'active',
        ]);

        $cart = Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event_uid' => $event->uid,
            'partner_uid' => $partner->uid,
            'partner_discount_amount' => 0,
            'partner_commission_type' => 'persen',
            'partner_commission_value' => 10,
            'partner_commission_amount' => $commission,
            'partner_commission_settled' => $settled,
            'partner_commission_settled_at' => $settled ? now() : null,
            'partner_commission_settled_by' => $settled ? $tenant->uid : null,
            'invoice' => 'INV-'.Str::upper(Str::random(8)),
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'gross_amount' => $grossAmount,
            'paid_at' => now(),
        ]);

        HargaCart::create([
            'uid' => $cart->uid,
            'orderBy' => '1',
            'event_uid' => $event->uid,
            'harga_id' => $harga->id,
            'quantity' => 1,
            'harga_ticket' => $grossAmount,
        ]);

        return $cart;
    }

    private function user(string $role = 'user'): User
    {
        return User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'User '.Str::random(4),
            'email' => Str::lower(Str::random(8)).'@example.test',
            'role' => $role,
            'password' => Hash::make('password'),
        ]);
    }

    private function event(User $owner): Event
    {
        return Event::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event' => 'Festival Musik Gotik',
            'slug' => 'festival-musik-gotik-'.Str::lower(Str::random(6)),
            'cover' => 'cover.jpg',
            'tanggal' => '2027-01-20',
            'alamat' => 'Jakarta',
            'status' => 'active',
            'konfirmasi' => '1',
            'fee' => 0,
            'pajak' => 0,
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('parent_uid')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('nomor')->default('-');
            $table->string('birthday')->default('2000-01-01');
            $table->string('alamat')->default('-');
            $table->string('kota')->default('-');
            $table->string('gender')->default('pria');
            $table->string('role')->default('user');
            $table->string('password');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('events', function ($table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('user_uid')->nullable();
            $table->string('event');
            $table->string('slug')->unique();
            $table->string('cover')->default('cover.jpg');
            $table->string('tanggal')->default('2027-01-20');
            $table->string('alamat')->default('Jakarta');
            $table->string('status')->default('active');
            $table->string('konfirmasi')->default('1');
            $table->integer('fee')->default(0);
            $table->unsignedBigInteger('cash_fee_fixed')->default(0);
            $table->decimal('cash_fee_percent', 5, 2)->default(0);
            $table->integer('pajak')->default(0);
            $table->text('deskripsi')->nullable();
            $table->string('registration_mode')->default('ticketing');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('hargas', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('kategori');
            $table->integer('harga');
            $table->boolean('is_promo')->default(false);
            $table->string('promo_type', 20)->nullable();
            $table->unsignedInteger('promo_value')->nullable();
            $table->integer('qty');
            $table->integer('sold_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->integer('max_order_qty')->default(5);
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('partners', function ($table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('user_uid');
            $table->string('event_uid')->nullable();
            $table->string('referensi');
            $table->string('name');
            $table->string('email');
            $table->string('hp');
            $table->text('alamat');
            $table->string('city');
            $table->string('status')->default('active');
            $table->string('access_token', 64)->nullable()->unique();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_name', 150)->nullable();
            $table->string('discount_type', 20)->nullable();
            $table->unsignedInteger('discount_value')->nullable();
            $table->unsignedInteger('discount_max')->nullable();
            $table->boolean('allow_promo_tickets')->default(false);
            $table->string('commission_type', 20)->nullable();
            $table->unsignedInteger('commission_value')->nullable();
            $table->timestamps();
        });

        Schema::create('carts', function ($table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('user_uid')->nullable();
            $table->boolean('is_guest')->default(false);
            $table->string('event_uid');
            $table->string('partner_uid', 100)->nullable();
            $table->unsignedInteger('partner_discount_amount')->default(0);
            $table->string('partner_commission_type', 20)->nullable();
            $table->unsignedInteger('partner_commission_value')->nullable();
            $table->unsignedInteger('partner_commission_amount')->default(0);
            $table->boolean('partner_commission_settled')->default(false);
            $table->timestamp('partner_commission_settled_at')->nullable();
            $table->string('partner_commission_settled_by', 100)->nullable();
            $table->string('partner_payout_reference', 150)->nullable();
            $table->string('invoice')->nullable()->unique();
            $table->string('ticket_holder_name')->nullable();
            $table->string('ticket_recipient_email')->nullable();
            $table->string('ticket_holder_gender', 20)->nullable();
            $table->string('ticket_holder_phone', 30)->nullable();
            $table->string('guest_token_hash', 64)->nullable();
            $table->string('guest_session_key', 64)->nullable();
            $table->string('status');
            $table->string('konfirmasi')->nullable();
            $table->text('link')->nullable();
            $table->string('payment_type')->nullable();
            $table->integer('internet_fee')->default(0);
            $table->unsignedBigInteger('cash_fee_amount')->default(0);
            $table->boolean('cash_fee_settled')->default(false);
            $table->timestamp('cash_scan_allowed_at')->nullable();
            $table->string('cash_scan_allowed_by')->nullable();
            $table->integer('pajak')->default(0);
            $table->integer('pajak_persen')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('reservation_released_at')->nullable();
            $table->timestamp('payment_link_expires_at')->nullable();
            $table->integer('gross_amount')->nullable();
            $table->unsignedBigInteger('payment_gateway_id')->nullable();
            $table->string('payment_fee_mode')->nullable();
            $table->decimal('payment_fee_fixed', 15, 2)->nullable();
            $table->decimal('payment_fee_percent', 8, 4)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('harga_carts', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('orderBy')->default('1');
            $table->string('event_uid');
            $table->unsignedBigInteger('harga_id');
            $table->integer('quantity');
            $table->integer('harga_ticket');
            $table->unsignedInteger('disc')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }
}

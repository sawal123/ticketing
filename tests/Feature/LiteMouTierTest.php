<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Admin\EventDetail as AdminEventDetail;
use App\Livewire\Admin\SettingIndex;
use App\Livewire\Dashboard\EventDetail as DashboardEventDetail;
use App\Models\Event;
use App\Models\EventBankAccount;
use App\Models\EventPaymentGateway;
use App\Models\Harga;
use App\Models\Landing;
use App\Models\PaymentGateway;
use App\Models\User;
use App\Services\Events\EventActivationGuardService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class LiteMouTierTest extends TestCase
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
    }

    public function test_lite_mou_event_can_pass_activation_guard_with_digital_consent_and_bank_account(): void
    {
        Landing::create([
            'description' => 'GoTik',
            'keyword' => 'tiket',
            'logo' => '',
            'icon' => '',
            'lite_mou_enabled' => true,
            'lite_mou_max_tickets' => 100,
        ]);

        $penyewa = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'EO Komunitas',
            'email' => 'eo-lite@example.com',
            'password' => Hash::make('password'),
            'role' => 'penyewa',
        ]);

        $event = Event::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $penyewa->uid,
            'event' => 'Workshop Musik Indie',
            'slug' => 'workshop-musik-indie',
            'status' => 'inactive',
            'mou_tier' => Event::MOU_TIER_LITE,
        ]);

        EventBankAccount::create([
            'event_uid' => $event->uid,
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'EO Komunitas',
            'status' => 'pending',
        ]);

        $gateway = PaymentGateway::create([
            'payment' => 'QRIS',
            'category' => 'QRIS',
            'midtrans_code' => 'other_qris',
            'is_active' => true,
        ]);
        EventPaymentGateway::create([
            'event_id' => $event->id,
            'payment_gateway_id' => $gateway->id,
            'is_active' => true,
            'fee_mode' => EventPaymentGateway::FEE_MODE_GLOBAL,
        ]);

        Harga::forceCreate([
            'uid' => $event->uid,
            'kategori' => 'Reguler',
            'harga' => '50000',
            'qty' => 80,
            'status' => 'active',
        ]);

        $guard = app(EventActivationGuardService::class);

        // Before digital consent -> blocked
        $before = $guard->evaluateForEvent($event->fresh());
        $this->assertFalse($before['can_activate']);

        // EO accepts 1-click digital agreement
        $this->actingAs($penyewa);
        Livewire::test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('acceptLiteAgreement')
            ->assertHasNoErrors();

        $event->refresh();
        $this->assertNotNull($event->lite_agreement_accepted_at);

        // Now passes activation guard without needing signed PDF or organizer letter
        $after = $guard->evaluateForEvent($event);
        $this->assertTrue($after['can_activate']);
    }

    public function test_lite_quota_limit_admin_override_and_inplace_upgrade_to_full_mou(): void
    {
        Landing::create([
            'description' => 'GoTik',
            'keyword' => 'tiket',
            'logo' => '',
            'icon' => '',
            'lite_mou_enabled' => true,
            'lite_mou_max_tickets' => 100,
        ]);

        $admin = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Admin',
            'email' => 'admin-lite@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $penyewa = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'EO Komunitas',
            'email' => 'eo-upgrade@example.com',
            'password' => Hash::make('password'),
            'role' => 'penyewa',
        ]);

        $event = Event::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $penyewa->uid,
            'event' => 'Gig Lokal',
            'slug' => 'gig-lokal',
            'status' => 'active',
            'konfirmasi' => '1',
            'mou_tier' => Event::MOU_TIER_LITE,
            'lite_agreement_accepted_at' => now(),
        ]);

        Harga::forceCreate([
            'uid' => $event->uid,
            'kategori' => 'Presale',
            'harga' => '75000',
            'qty' => 80,
            'status' => 'active',
        ]);

        // EO cannot add 30 more tickets (80 + 30 = 110 > 100)
        $this->actingAs($penyewa);
        Livewire::test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'OTS')
            ->set('newHarga.qty', 30)
            ->set('newHarga.harga', 100000)
            ->set('newHarga.max_order_qty', 5)
            ->call('addTicket')
            ->assertHasErrors(['newHarga.qty']);

        // Non-admin cannot set quota override
        Livewire::test(AdminEventDetail::class, ['uid' => $event->uid])
            ->set('liteMaxTicketsOverride', '150')
            ->call('saveLiteQuotaOverride')
            ->assertForbidden();

        // Admin grants per-event quota override to 150
        $this->actingAs($admin);
        Livewire::test(AdminEventDetail::class, ['uid' => $event->uid])
            ->set('liteMaxTicketsOverride', '150')
            ->set('liteQuotaOverrideReason', 'Lobi penambahan kuota 50 tiket')
            ->call('saveLiteQuotaOverride')
            ->assertHasNoErrors();

        $event->refresh();
        $this->assertSame(150, $event->effectiveLiteMaxTickets());

        // Now EO can add 30 more tickets (80 + 30 = 110 <= 150)
        $this->actingAs($penyewa);
        Livewire::test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'OTS')
            ->set('newHarga.qty', 30)
            ->set('newHarga.harga', 100000)
            ->set('newHarga.max_order_qty', 5)
            ->call('addTicket')
            ->assertHasNoErrors();

        // EO upgrades in-place to Full MoU without creating a new event
        Livewire::test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('upgradeToFullMou')
            ->assertHasNoErrors();

        $event->refresh();
        $this->assertSame(Event::MOU_TIER_FULL, $event->mou_tier);
        $this->assertSame('gig-lokal', $event->slug);
        $this->assertSame('active', $event->status);

        // Until Full MoU is verified, EO still cannot exceed the Lite cap (110 + 100 = 210 > 150)
        Livewire::test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->set('newHarga.kategori', 'VIP')
            ->set('newHarga.qty', 100)
            ->set('newHarga.harga', 200000)
            ->set('newHarga.max_order_qty', 5)
            ->call('addTicket')
            ->assertHasErrors(['newHarga.qty']);
    }

    public function test_admin_can_update_global_lite_mou_settings(): void
    {
        $admin = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Admin',
            'email' => 'admin-settings@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin);
        Livewire::test(SettingIndex::class)
            ->set('liteMouEnabled', true)
            ->set('liteMouMaxTickets', '75')
            ->call('updateLiteMouConfig')
            ->assertHasNoErrors();

        $config = Event::globalLiteMouConfig();
        $this->assertTrue($config['enabled']);
        $this->assertSame(75, $config['max_tickets']);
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

        Schema::create('landings', function (Blueprint $table) {
            $table->id();
            $table->string('description')->nullable();
            $table->string('keyword')->nullable();
            $table->string('logo')->nullable();
            $table->string('icon')->nullable();
            $table->string('nodata_image')->nullable();
            $table->string('nodata_title')->nullable();
            $table->string('nodata_subtitle')->nullable();
            $table->boolean('lite_mou_enabled')->default(true);
            $table->unsignedInteger('lite_mou_max_tickets')->default(100);
            $table->timestamps();
        });

        Schema::create('platform_legal_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('legal_id')->nullable();
            $table->string('address')->nullable();
            $table->string('representative_name')->nullable();
            $table->string('representative_position')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('website')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('uid')->unique();
            $table->string('user_uid');
            $table->string('event');
            $table->string('slug')->unique();
            $table->string('status')->default('inactive');
            $table->string('konfirmasi')->nullable();
            $table->boolean('payment_otp_enabled')->default(false);
            $table->string('cash_fee_mode', 20)->default('global');
            $table->integer('cash_fee_fixed')->default(0);
            $table->decimal('cash_fee_percent', 5, 2)->default(0);
            $table->string('mou_tier', 20)->default('full');
            $table->unsignedInteger('lite_max_tickets_override')->nullable();
            $table->string('lite_quota_override_reason', 500)->nullable();
            $table->timestamp('lite_agreement_accepted_at')->nullable();
            $table->string('lite_agreement_accepted_by')->nullable();
            $table->string('lite_agreement_ip', 45)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('event_organizers', function (Blueprint $table) {
            $table->id();
            $table->string('event_uid')->unique();
            $table->string('organizer_name')->nullable();
            $table->string('responsible_name')->nullable();
            $table->string('responsible_position')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::create('event_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('event_uid')->unique();
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_holder_name')->nullable();
            $table->string('bank_book_path')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('event_documents', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->string('event_uid');
            $table->string('document_type');
            $table->string('document_number')->nullable();
            $table->date('document_date')->nullable();
            $table->string('original_name')->nullable();
            $table->string('file_path')->nullable();
            $table->string('mime_type')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('agreements', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->string('event_uid');
            $table->string('type')->default('mou');
            $table->integer('version')->default(1);
            $table->string('status')->default('draft');
            $table->string('signed_review_status')->nullable();
            $table->string('signed_pdf_path')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('payment');
            $table->string('category')->nullable();
            $table->decimal('biaya', 12, 2)->default(0);
            $table->string('biaya_type')->nullable();
            $table->decimal('default_fee_fixed', 12, 2)->default(0);
            $table->decimal('default_fee_percent', 8, 4)->default(0);
            $table->string('midtrans_code')->nullable();
            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('slug')->nullable();
            $table->timestamps();
        });

        Schema::create('event_payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('payment_gateway_id');
            $table->boolean('is_active')->default(true);
            $table->string('fee_mode')->default('global');
            $table->decimal('fee_fixed', 12, 2)->default(0);
            $table->decimal('fee_percent', 8, 4)->default(0);
            $table->timestamps();
        });

        Schema::create('hargas', function (Blueprint $table) {
            $table->id();
            $table->string('uid');
            $table->string('kategori');
            $table->string('harga');
            $table->integer('qty')->default(0);
            $table->integer('sold_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->string('status')->default('active');
            $table->integer('max_order_qty')->default(5);
            $table->text('description')->nullable();
            $table->boolean('is_promo')->default(false);
            $table->string('promo_type')->nullable();
            $table->integer('promo_value')->nullable();
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('event_uid');
            $table->string('payment_type')->nullable();
            $table->unsignedBigInteger('payment_gateway_id')->nullable();
            $table->string('status')->default('UNPAID');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('harga_carts', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->unsignedBigInteger('harga_id')->nullable();
            $table->integer('quantity')->default(1);
            $table->integer('harga_ticket')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('talent', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->string('talent')->nullable();
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('event_uid')->nullable();
            $table->string('code')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('event_uid')->nullable();
            $table->string('name')->nullable();
            $table->timestamps();
        });

        Schema::create('event_registration_fields', function (Blueprint $table) {
            $table->id();
            $table->string('event_uid')->nullable();
            $table->timestamps();
        });

        Schema::create('event_organizer_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->timestamps();
        });

        Schema::create('payment_configuration_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        Schema::create('event_agreements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->integer('version')->default(1);
            $table->string('status')->default('draft');
            $table->timestamps();
        });
    }
}

<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Admin\EventDetail;
use App\Livewire\Admin\PaymentGatewayIndex;
use App\Models\Event;
use App\Models\Landing;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class GlobalCashFeeMasterTest extends TestCase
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

    public function test_admin_can_save_global_cash_master_and_non_admin_is_forbidden(): void
    {
        $admin = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Admin Gotik',
            'email' => 'admin-cash@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $penyewa = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Penyewa',
            'email' => 'penyewa-cash@example.com',
            'password' => bcrypt('password'),
            'role' => 'penyewa',
        ]);

        $this->actingAs($penyewa);
        Livewire::test(PaymentGatewayIndex::class)
            ->set('defaultCashFeeFixed', '3000')
            ->set('defaultCashFeePercent', '2')
            ->call('saveCashMaster')
            ->assertForbidden();

        $this->actingAs($admin);
        Livewire::test(PaymentGatewayIndex::class)
            ->set('defaultCashFeeFixed', '2500')
            ->set('defaultCashFeePercent', '2.5')
            ->set('cashPaymentActive', true)
            ->call('saveCashMaster')
            ->assertHasNoErrors();

        $landing = Landing::first();
        $this->assertNotNull($landing);
        $this->assertSame(2500, (int) $landing->default_cash_fee_fixed);
        $this->assertEquals(2.5, (float) $landing->default_cash_fee_percent);
        $this->assertTrue((bool) $landing->cash_payment_active);
    }

    public function test_event_uses_global_cash_master_by_default_and_supports_manual_override(): void
    {
        Landing::create([
            'description' => 'GoTik',
            'keyword' => 'tiket',
            'logo' => '',
            'icon' => '',
            'default_cash_fee_fixed' => 2500,
            'default_cash_fee_percent' => 2.5,
            'cash_payment_active' => true,
        ]);

        $admin = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Admin Gotik',
            'email' => 'admin2@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $event = Event::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $admin->uid,
            'event' => 'Konser Master Tunai',
            'slug' => 'konser-master-tunai',
            'status' => 'active',
            'konfirmasi' => '1',
            'cash_fee_mode' => Event::CASH_FEE_MODE_GLOBAL,
            'cash_fee_fixed' => 0,
            'cash_fee_percent' => 0,
        ]);

        // Global: 2500 + 2.5% of 100000 = 5000
        $this->assertSame(5000, $event->calculateCashFee(100000));

        // Override manually via EventDetail
        $this->actingAs($admin);
        Livewire::test(EventDetail::class, ['uid' => $event->uid])
            ->set('cashFeeMode', Event::CASH_FEE_MODE_MANUAL)
            ->set('cashFeeFixed', '1000')
            ->set('cashFeePercent', '1')
            ->call('saveCashFeeConfig')
            ->assertHasNoErrors();

        $event->refresh();
        $this->assertSame(Event::CASH_FEE_MODE_MANUAL, $event->cash_fee_mode);
        // Manual: 1000 + 1% of 100000 = 2000
        $this->assertSame(2000, $event->calculateCashFee(100000));

        // Switch back to global
        Livewire::test(EventDetail::class, ['uid' => $event->uid])
            ->set('cashFeeMode', Event::CASH_FEE_MODE_GLOBAL)
            ->call('saveCashFeeConfig')
            ->assertHasNoErrors();

        $event->refresh();
        $this->assertSame(Event::CASH_FEE_MODE_GLOBAL, $event->cash_fee_mode);
        $this->assertSame(5000, $event->calculateCashFee(100000));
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
            $table->unsignedBigInteger('default_cash_fee_fixed')->default(0);
            $table->decimal('default_cash_fee_percent', 5, 2)->default(0);
            $table->boolean('cash_payment_active')->default(true);
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('user_uid');
            $table->string('event');
            $table->string('slug')->unique();
            $table->string('status')->default('active');
            $table->string('konfirmasi')->default('1');
            $table->boolean('payment_otp_enabled')->default(false);
            $table->string('cash_fee_mode', 20)->default('global');
            $table->integer('cash_fee_fixed')->default(0);
            $table->decimal('cash_fee_percent', 5, 2)->default(0);
            $table->softDeletes();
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

        Schema::create('event_agreements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->integer('version')->default(1);
            $table->string('status')->default('draft');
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

        Schema::create('talent', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->string('talent')->nullable();
            $table->timestamps();
        });

        Schema::create('harga_carts', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->integer('quantity')->default(1);
            $table->integer('harga_ticket')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }
}

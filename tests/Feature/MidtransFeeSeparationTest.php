<?php

namespace Tests\Feature;

use App\Livewire\Admin\EventDetail;
use App\Livewire\Admin\PaymentGatewayIndex;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventPaymentGateway;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\PaymentGateway;
use App\Models\User;
use App\Services\Tickets\TicketPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class MidtransFeeSeparationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        return User::create([
            'uid' => (string) Str::uuid(),
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.Str::random(6).'@example.com',
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function createEvent(User $organizer): Event
    {
        $category = Category::forceCreate([
            'name' => 'Musik',
            'slug' => 'musik-'.Str::random(5),
        ]);

        return Event::forceCreate([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $organizer->uid,
            'event' => 'Konser Midtrans Test',
            'alamat' => 'Medan',
            'slug' => 'konser-midtrans-'.Str::random(5),
            'tanggal' => '2026-12-20',
            'cover' => 'cover.jpg',
            'deskripsi' => 'Event test',
            'map' => 'https://maps.google.com',
            'fee' => 0,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_configure_midtrans_fee_without_affecting_buyer_checkout_price(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user');
        $event = $this->createEvent($organizer);

        $gateway = PaymentGateway::create([
            'payment' => 'BRI Virtual Account',
            'category' => 'Virtual Account',
            'biaya' => 10000,
            'biaya_type' => 'rupiah',
            'default_fee_fixed' => 10000,
            'default_fee_percent' => 0,
            'midtrans_fee_fixed' => 0,
            'midtrans_fee_percent' => 0,
            'midtrans_code' => 'bri_va',
            'is_active' => true,
            'slug' => 'bri-virtual-account',
        ]);

        Livewire::actingAs($admin)
            ->test(PaymentGatewayIndex::class)
            ->call('edit', $gateway->id)
            ->assertSet('default_fee_fixed', '10000')
            ->assertSet('default_fee_percent', '0')
            ->set('midtrans_fee_fixed', 4000)
            ->set('midtrans_fee_percent', 0)
            ->call('save')
            ->assertHasNoErrors();

        $gateway->refresh();
        $this->assertEquals(4000.0, (float) $gateway->midtrans_fee_fixed);

        EventPaymentGateway::create([
            'event_id' => $event->id,
            'payment_gateway_id' => $gateway->id,
            'is_active' => true,
            'fee_mode' => EventPaymentGateway::FEE_MODE_GLOBAL,
        ]);

        $harga = Harga::create([
            'uid' => $event->uid,
            'kategori' => 'Reguler',
            'harga' => 100000,
            'qty' => 10,
            'status' => 'active',
        ]);

        $cart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-MTR-1',
            'status' => Cart::STATUS_RESERVED,
        ]);

        HargaCart::create([
            'uid' => $cart->uid,
            'harga_id' => $harga->id,
            'orderBy' => $buyer->uid,
            'event_uid' => $event->uid,
            'kategori_harga' => 'Reguler',
            'harga_ticket' => 100000,
            'quantity' => 1,
        ]);

        $pricing = app(TicketPricingService::class)->calculateCart($cart->fresh('hargaCarts'), $gateway);

        // Buyer still pays ticket (100.000) + internet_fee (10.000) = 110.000
        $this->assertSame(10000, $pricing['internet_fee']);
        $this->assertSame(110000, $pricing['gross_amount']);
        // Midtrans cost is calculated separately (4.000)
        $this->assertSame(4000, $pricing['midtrans_fee_amount']);
    }

    public function test_admin_event_detail_displays_net_fee_online_and_breakdown(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user');
        $event = $this->createEvent($organizer);

        $cart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-MTR-DETAIL',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'bri-virtual-account',
            'internet_fee' => 10000,
            'midtrans_fee_amount' => 4000,
            'gross_amount' => 110000,
        ]);

        HargaCart::create([
            'uid' => $cart->uid,
            'orderBy' => $buyer->uid,
            'event_uid' => $event->uid,
            'kategori_harga' => 'Reguler',
            'harga_ticket' => 100000,
            'quantity' => 1,
        ]);

        Livewire::actingAs($admin)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->set('activeTab', 'transaksi')
            ->assertSee('Rp 6.000')
            ->assertSee('Fee Internet:')
            ->assertSee('Rp 10.000')
            ->assertSee('Midtrans:')
            ->assertSee('Rp 4.000');
    }

    public function test_backfill_migration_sets_midtrans_rates_and_backfills_historical_carts(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user');
        $event = $this->createEvent($organizer);

        $qris = PaymentGateway::create([
            'payment' => 'QRIS',
            'category' => 'QRIS',
            'biaya' => 1500,
            'biaya_type' => 'rupiah',
            'default_fee_fixed' => 1500,
            'default_fee_percent' => 2,
            'midtrans_fee_fixed' => 0,
            'midtrans_fee_percent' => 0,
            'midtrans_code' => 'other_qris',
            'is_active' => true,
            'slug' => 'qris',
        ]);

        $bri = PaymentGateway::create([
            'payment' => 'BRI',
            'category' => 'Virtual Account',
            'biaya' => 6800,
            'biaya_type' => 'rupiah',
            'default_fee_fixed' => 6800,
            'default_fee_percent' => 0,
            'midtrans_fee_fixed' => 0,
            'midtrans_fee_percent' => 0,
            'midtrans_code' => 'bri_va',
            'is_active' => true,
            'slug' => 'bri',
        ]);

        $gopay = PaymentGateway::create([
            'payment' => 'Gopay',
            'category' => 'E-Wallet',
            'biaya' => 3900,
            'biaya_type' => 'rupiah',
            'default_fee_fixed' => 3900,
            'default_fee_percent' => 0,
            'midtrans_fee_fixed' => 0,
            'midtrans_fee_percent' => 0,
            'midtrans_code' => 'gopay',
            'is_active' => true,
            'slug' => 'gopay',
        ]);

        $bni = PaymentGateway::create([
            'payment' => 'BNI',
            'category' => 'Virtual Account',
            'biaya' => 6800,
            'biaya_type' => 'rupiah',
            'default_fee_fixed' => 6800,
            'default_fee_percent' => 0,
            'midtrans_fee_fixed' => 0,
            'midtrans_fee_percent' => 0,
            'midtrans_code' => 'bni_va',
            'is_active' => true,
            'slug' => 'bni',
        ]);

        $qrisCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-OLD-QRIS',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'internet_fee' => 3900,
            'midtrans_fee_amount' => 0,
            'gross_amount' => 100000,
        ]);

        $briCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-OLD-BRI',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'bri',
            'internet_fee' => 6800,
            'midtrans_fee_amount' => 0,
            'gross_amount' => 106800,
        ]);

        $cashCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-OLD-CASH',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'cash',
            'internet_fee' => 0,
            'midtrans_fee_amount' => 0,
            'gross_amount' => 100000,
        ]);

        $migration = require database_path('migrations/2026_12_10_092753_backfill_midtrans_fees_for_gateways_and_carts.php');
        $migration->up();

        $this->assertEquals(0.7, (float) $qris->fresh()->midtrans_fee_percent);
        $this->assertEquals(2.0, (float) $gopay->fresh()->midtrans_fee_percent);
        $this->assertEquals(4000.0, (float) $bri->fresh()->midtrans_fee_fixed);
        $this->assertEquals(4000.0, (float) $bni->fresh()->midtrans_fee_fixed);

        // QRIS 0.7% of 100.000 = 700
        $this->assertSame(700, $qrisCart->fresh()->midtrans_fee_amount);
        // BRI VA flat 4.000
        $this->assertSame(4000, $briCart->fresh()->midtrans_fee_amount);
        // Cash remains 0
        $this->assertSame(0, $cashCart->fresh()->midtrans_fee_amount);
    }
}

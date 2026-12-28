<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Cash;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventSeat;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\User;
use App\Services\Tickets\GateTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScanTicketApiUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('gate-tokens.key', 'base64:'.base64_encode(random_bytes(32)));
    }

    public function test_guest_bundle_and_seat_ticket_works_across_scan_confirm_verified_list_detail_and_event_summary(): void
    {
        $owner = $this->user(['role' => 'penyewa']);
        $staff = $this->user(['role' => 'staff', 'parent_uid' => $owner->uid]);
        $category = Category::create(['name' => 'Festival', 'slug' => 'festival-'.Str::random(5)]);

        $event = Event::forceCreate([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event' => 'Konser Hybrid Bundle',
            'alamat' => 'Medan',
            'tanggal' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'event_end' => now()->addDays(10)->addHours(3)->format('Y-m-d H:i:s'),
            'start_sale' => now()->subDay()->format('Y-m-d H:i:s'),
            'venue_name' => 'Lapangan Merdeka',
            'venue_address' => 'Jl. Bukit Barisan',
            'venue_city' => 'Kota Medan',
            'venue_province' => 'Sumatera Utara',
            'status' => 'active',
            'cover' => 'cover.jpg',
            'fee' => 5,
            'pajak' => 0,
            'deskripsi' => 'Event scan upgrade',
            'map' => 'https://maps.google.com',
            'slug' => 'konser-hybrid-bundle-'.Str::random(5),
            'konfirmasi' => '1',
            'seat_map_enabled' => true,
        ]);

        $harga = Harga::create([
            'uid' => $event->uid,
            'kategori' => 'Squad VIP',
            'qty' => 20,
            'sold_qty' => 2,
            'reserved_qty' => 0,
            'harga' => 400000,
            'status' => 'active',
            'is_bundle' => true,
            'bundle_size' => 4,
        ]);

        $guestCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-SCAN-1',
            'status' => Cart::STATUS_SUCCESS,
            'konfirmasi' => '0',
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Guest Pembeli',
            'ticket_recipient_email' => 'guest@example.test',
            'ticket_holder_phone' => '081234567890',
        ]);

        HargaCart::create([
            'harga_id' => $harga->id,
            'orderBy' => 1,
            'uid' => $guestCart->uid,
            'event_uid' => $event->uid,
            'quantity' => 2,
            'harga_ticket' => 400000,
            'kategori_harga' => 'Squad VIP',
            'bundle_size' => 4,
        ]);

        EventSeat::create([
            'event_uid' => $event->uid,
            'harga_id' => $harga->id,
            'section' => 'VIP',
            'row_label' => 'A',
            'seat_number' => 1,
            'seat_code' => 'VIP-A1',
            'status' => EventSeat::STATUS_SOLD,
            'cart_uid' => $guestCart->uid,
        ]);

        $tokens = app(GateTokenService::class);
        $gateToken = $tokens->issue($guestCart);

        Sanctum::actingAs($staff);

        // 1. Search by gate token includes guest identity, bundle math, and seat codes
        $this->postJson('/api/ticket/search', ['gate_token' => $gateToken])
            ->assertOk()
            ->assertJsonPath('data.buyer_name', 'Guest Pembeli')
            ->assertJsonPath('data.email', 'guest@example.test')
            ->assertJsonPath('data.buyer_phone', '081234567890')
            ->assertJsonPath('data.is_guest', true)
            ->assertJsonPath('data.total_qty', 2)
            ->assertJsonPath('data.effective_total_qty', 8)
            ->assertJsonPath('data.ticket_items.0.bundle_size', 4)
            ->assertJsonPath('data.ticket_items.0.total_entries', 8)
            ->assertJsonPath('data.seat_codes.0', 'VIP-A1');

        // 2. Confirm returns rich summary payload for 1-step scanner UI
        $this->postJson('/api/ticket/confirm', [
            'gate_token' => $gateToken,
            'scan_device_id' => 'gate-01',
        ])
            ->assertOk()
            ->assertJsonPath('data.invoice', 'INV-GUEST-SCAN-1')
            ->assertJsonPath('data.buyer_name', 'Guest Pembeli')
            ->assertJsonPath('data.status_label', 'Terverifikasi')
            ->assertJsonPath('data.effective_total_qty', 8)
            ->assertJsonPath('data.seat_codes.0', 'VIP-A1');

        // 3. Verified list & legacy /verfikasi include Guest ticket (no INNER JOIN drop)
        $this->getJson("/api/event/{$event->uid}/verified-tickets")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_name', 'Guest Pembeli')
            ->assertJsonPath('data.0.buyer_email', 'guest@example.test')
            ->assertJsonPath('data.0.total_qty', 2)
            ->assertJsonPath('data.0.effective_total_qty', 8)
            ->assertJsonPath('data.0.seat_codes.0', 'VIP-A1');

        $this->getJson("/api/verfikasi/{$event->uid}")
            ->assertOk()
            ->assertJsonCount(1, 'cart')
            ->assertJsonPath('cart.0.name', 'Guest Pembeli');

        // 4. Ticket detail includes guest details, seats, and bundling
        $this->getJson("/api/ticket/{$guestCart->uid}/detail")
            ->assertOk()
            ->assertJsonPath('data.buyer_name', 'Guest Pembeli')
            ->assertJsonPath('data.email', 'guest@example.test')
            ->assertJsonPath('data.buyer_phone', '081234567890')
            ->assertJsonPath('data.is_guest', true)
            ->assertJsonPath('data.effective_total_qty', 8)
            ->assertJsonPath('data.seat_codes.0', 'VIP-A1');

        // 5. Event list counts bundling ticket entries (8 sold, 8 verified)
        $this->getJson('/api/listEvent')
            ->assertOk()
            ->assertJsonPath('data.0.tiket_terjual', 8)
            ->assertJsonPath('data.0.tiket_terverifikasi', 8);
    }

    public function test_cash_ots_ticket_with_null_user_uid_appears_with_cash_buyer_info(): void
    {
        $owner = $this->user(['role' => 'penyewa']);
        $otherOwner = $this->user(['role' => 'penyewa']);
        $category = Category::create(['name' => 'Seminar', 'slug' => 'seminar-'.Str::random(5)]);

        $event = Event::forceCreate([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event' => 'Seminar Cash',
            'alamat' => 'Jakarta',
            'tanggal' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'event_end' => now()->addDays(5)->addHours(2)->format('Y-m-d H:i:s'),
            'start_sale' => now()->subDay()->format('Y-m-d H:i:s'),
            'status' => 'active',
            'cover' => 'cover.jpg',
            'fee' => 0,
            'pajak' => 0,
            'deskripsi' => 'Cash scan test',
            'map' => 'https://maps.google.com',
            'slug' => 'seminar-cash-'.Str::random(5),
            'konfirmasi' => '1',
        ]);

        $harga = Harga::create([
            'uid' => $event->uid,
            'kategori' => 'Regular',
            'qty' => 10,
            'sold_qty' => 1,
            'reserved_qty' => 0,
            'harga' => 100000,
            'status' => 'active',
        ]);

        $cashUid = (string) Str::uuid();
        Cash::create([
            'uid' => $cashUid,
            'uid_user' => $owner->uid,
            'uid_event' => $event->uid,
            'name' => 'Cash Buyer',
            'email' => 'cash@example.test',
            'nomor' => '089988776655',
            'alamat' => 'Jakarta',
            'lahir' => '1995-01-01',
            'gender' => 'pria',
        ]);

        $cashCart = Cart::forceCreate([
            'uid' => $cashUid,
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'CASH-SCAN-1',
            'status' => Cart::STATUS_SUCCESS,
            'konfirmasi' => '0',
            'payment_type' => 'cash',
            'cash_fee_amount' => 0,
            'cash_fee_settled' => true,
        ]);

        HargaCart::create([
            'harga_id' => $harga->id,
            'orderBy' => 1,
            'uid' => $cashCart->uid,
            'event_uid' => $event->uid,
            'quantity' => 1,
            'harga_ticket' => 100000,
            'kategori_harga' => 'Regular',
        ]);

        $tokens = app(GateTokenService::class);
        $tokens->issue($cashCart);
        $manualCode = $tokens->manualCodeForDisplay($cashCart->fresh());

        Sanctum::actingAs($owner);

        $this->postJson('/api/ticket/manual/search', [
            'manual_code' => $manualCode,
            'event_uid' => $event->uid,
        ])
            ->assertOk()
            ->assertJsonPath('data.buyer_name', 'Cash Buyer')
            ->assertJsonPath('data.email', 'cash@example.test')
            ->assertJsonPath('data.buyer_phone', '089988776655')
            ->assertJsonPath('data.payment_type', 'cash');

        $this->postJson('/api/ticket/manual/confirm', [
            'manual_code' => $manualCode,
            'event_uid' => $event->uid,
            'scan_device_id' => 'gate-cash',
        ])
            ->assertOk()
            ->assertJsonPath('data.buyer_name', 'Cash Buyer')
            ->assertJsonPath('data.payment_type', 'cash');

        $this->getJson("/api/event/{$event->uid}/verified-tickets")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user_name', 'Cash Buyer')
            ->assertJsonPath('data.0.buyer_email', 'cash@example.test');

        $this->getJson("/api/ticket/{$cashCart->uid}/detail")
            ->assertOk()
            ->assertJsonPath('data.buyer_name', 'Cash Buyer')
            ->assertJsonPath('data.email', 'cash@example.test')
            ->assertJsonPath('data.buyer_phone', '089988776655');

        // Unrelated owner cannot view verified list or ticket detail
        Sanctum::actingAs($otherOwner);
        $this->getJson("/api/event/{$event->uid}/verified-tickets")->assertForbidden();
        $this->getJson("/api/ticket/{$cashCart->uid}/detail")->assertForbidden();
    }

    private function user(array $overrides = []): User
    {
        return User::forceCreate(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Scanner User',
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'role' => 'penyewa',
            'gambar' => '-',
            'nomor' => '08123456789',
            'birthday' => '2000-01-01',
            'alamat' => 'Alamat',
            'kota' => 'Medan',
            'gender' => 'pria',
            'password' => Hash::make('Password123'),
        ], $overrides));
    }
}

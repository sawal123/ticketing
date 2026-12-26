<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\JualTiketOts;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventSeat;
use App\Models\Harga;
use App\Models\Partner;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Tickets\EventSeatMapService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class JualTiketOtsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'penyewa', array $overrides = []): User
    {
        return User::create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.Str::random(6).'@example.com',
            'password' => Hash::make('secret123'),
            'role' => $role,
        ], $overrides));
    }

    private function createActiveEvent(User $owner, array $overrides = []): Event
    {
        $category = Category::firstOrCreate(
            ['slug' => 'konser'],
            ['name' => 'Konser']
        );

        return Event::create(array_merge([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event' => 'Konser OTS '.$owner->name,
            'alamat' => 'Jakarta',
            'tanggal' => now()->addDays(5)->format('Y-m-d'),
            'status' => 'active',
            'konfirmasi' => '1',
            'cover' => 'cover.jpg',
            'fee' => 0,
            'deskripsi' => 'Event test OTS',
            'map' => '-',
            'pajak' => 0,
            'start_sale' => now()->subDay()->format('Y-m-d'),
            'slug' => 'ots-'.Str::random(8),
        ], $overrides));
    }

    public function test_header_displays_jual_tiket_ots_button_for_penyewa_and_event_picker_modal_routes_to_dedicated_page(): void
    {
        $penyewa = $this->createUser('penyewa', ['name' => 'EO OTS']);
        $staff = $this->createUser('staff', ['parent_uid' => $penyewa->uid]);
        $event = $this->createActiveEvent($penyewa, ['event' => 'Festival Malam OTS']);

        // Dashboard page no longer shows old Jual Tiket button; top header renders Jual Tiket OTS + ots-select-event-modal
        $this->actingAs($penyewa)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Jual Tiket OTS')
            ->assertSee('id="ots-select-event-modal"', false)
            ->assertSee('window.openOtsEventModal', false)
            ->assertSee(route('dashboard.jual-tiket-ots', $event->uid))
            ->assertSee('Festival Malam OTS')
            ->assertDontSee('wire:click="openSellModal"', false);

        // Staff cannot access Jual Tiket OTS header modal or page
        $this->actingAs($staff)
            ->get(route('dashboard.event'))
            ->assertOk()
            ->assertDontSee('Jual Tiket OTS');

        $this->actingAs($staff)
            ->get(route('dashboard.jual-tiket-ots', $event->uid))
            ->assertForbidden();
    }

    public function test_dedicated_ots_page_enforces_event_ownership_and_renders_page_form_without_sell_modal(): void
    {
        $ownerA = $this->createUser('penyewa', ['name' => 'Owner A']);
        $ownerB = $this->createUser('penyewa', ['name' => 'Owner B']);

        $eventA = $this->createActiveEvent($ownerA, ['event' => 'Event Milik A']);
        $eventB = $this->createActiveEvent($ownerB, ['event' => 'Event Milik B']);

        Harga::create([
            'uid' => $eventA->uid,
            'kategori' => 'Reguler OTS',
            'qty' => 20,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'harga' => 100000,
            'status' => 'active',
        ]);

        // Owner A accesses own dedicated OTS page (no sell-modal for input and no redundant Dashboard button)
        $this->actingAs($ownerA)
            ->get(route('dashboard.jual-tiket-ots', $eventA->uid))
            ->assertOk()
            ->assertSee('Event Milik A')
            ->assertSee('1. Pilih Kategori Tiket')
            ->assertSee('3. Informasi Pembeli')
            ->assertSee('Ringkasan Pembayaran')
            ->assertSee('Ganti Event')
            ->assertSee('aria-label="Hapus tiket dari keranjang"', false)
            ->assertDontSee('Kembali ke Dashboard')
            ->assertDontSee('wire:key="pos-sell-ticket-modal-root"', false);

        // Owner A cannot open Owner B's event OTS page
        $this->actingAs($ownerA)
            ->get(route('dashboard.jual-tiket-ots', $eventB->uid))
            ->assertNotFound();

        $this->expectException(ModelNotFoundException::class);
        Livewire::actingAs($ownerA)->test(JualTiketOts::class, ['uid' => $eventB->uid]);
    }

    public function test_submitting_ots_sale_opens_success_modal_with_jual_tiket_lagi_and_dashboard_actions(): void
    {
        Queue::fake();

        $owner = $this->createUser('penyewa', ['name' => 'EO Sukses']);
        $event = $this->createActiveEvent($owner, [
            'event' => 'Konser Sukses OTS',
            'fee' => 10,
        ]);

        $harga = Harga::create([
            'uid' => $event->uid,
            'kategori' => 'VIP OTS',
            'qty' => 15,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'harga' => 200000,
            'status' => 'active',
        ]);

        $voucher = Voucher::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event_uid' => $event->uid,
            'code' => 'OTS10',
            'unit' => 'persen',
            'nominal' => 10,
            'min_beli' => 100000,
            'max_disc' => 50000,
            'digunakan' => 0,
            'limit' => 5,
            'status' => 'active',
            'allow_promo_tickets' => true,
        ]);

        $partner = Partner::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event_uid' => $event->uid,
            'referensi' => 'PARTNER-BOOTH-1',
            'name' => 'Partner Booth 1',
            'email' => 'booth1@example.test',
            'hp' => '08123456789',
            'city' => 'Jakarta',
            'alamat' => 'Booth 1',
            'status' => 'active',
        ]);

        $component = Livewire::actingAs($owner)
            ->test(JualTiketOts::class, ['uid' => $event->uid])
            ->call('submitCashPos', [
                'event_uid' => $event->uid,
                'selected_tickets' => [
                    ['id' => $harga->id, 'qty' => 2],
                ],
                'buyer_name' => 'Budi OTS',
                'buyer_email' => 'budi.ots@example.test',
                'buyer_birthday' => '1999-03-14',
                'buyer_gender' => 'pria',
                'partner_id' => $partner->uid,
                'voucher_code' => $voucher->code,
                'is_direct_entry' => true,
            ])
            ->assertHasNoErrors()
            ->assertDispatched('open-modal', fn ($e, $params) => ($params['name'] ?? null) === 'ots-success-modal')
            ->assertSee('Tiket Berhasil Terjual')
            ->assertSee('Jual Tiket Lagi')
            ->assertSee('Dashboard')
            ->assertSee(route('dashboard'));

        $cart = Cart::where('event_uid', $event->uid)->firstOrFail();
        $this->assertSame(Cart::STATUS_SUCCESS, $cart->status);
        $this->assertSame('cash', $cart->payment_type);
        $this->assertSame(2, (int) $harga->fresh()->sold_qty);
        $this->assertSame(1, (int) $voucher->fresh()->digunakan);

        // Clicking "Jual Tiket Lagi" closes success modal, resets form, and refreshes remaining stock
        $component->call('sellAnother')
            ->assertSet('cashTransactionResult', [])
            ->assertDispatched('close-modal', fn ($e, $params) => ($params['name'] ?? null) === 'ots-success-modal')
            ->assertDispatched('ots-reset-form')
            ->assertDispatched('ots-event-updated', function ($e, $params) {
                $tickets = $params['eventData']['tickets'] ?? [];

                return count($tickets) === 1 && ($tickets[0]['remaining_stock'] ?? null) === 13;
            });
    }

    public function test_ots_supports_hybrid_seat_map_marks_seats_sold_and_blocks_unavailable_or_manual_seated_checkout(): void
    {
        Queue::fake();

        $owner = $this->createUser('penyewa', ['name' => 'EO Seat OTS']);
        $event = $this->createActiveEvent($owner, [
            'event' => 'Konser Kursi OTS',
            'seat_map_enabled' => true,
        ]);

        $vip = Harga::create([
            'uid' => $event->uid,
            'kategori' => 'VIP Seated',
            'qty' => 10,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'harga' => 300000,
            'status' => 'active',
        ]);

        $festival = Harga::create([
            'uid' => $event->uid,
            'kategori' => 'Festival Standing',
            'qty' => 20,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'harga' => 150000,
            'status' => 'active',
        ]);

        $seatMap = app(EventSeatMapService::class);
        $seatMap->generateSectionSeats($event, $vip, 'VIP', ['A'], [4]);

        $seatA1 = EventSeat::where('event_uid', $event->uid)->where('seat_code', 'VIP-A1')->firstOrFail();
        $seatA2 = EventSeat::where('event_uid', $event->uid)->where('seat_code', 'VIP-A2')->firstOrFail();
        $seatA3 = EventSeat::where('event_uid', $event->uid)->where('seat_code', 'VIP-A3')->firstOrFail();

        $seatA3->update(['status' => EventSeat::STATUS_DISABLED]);

        // OTS page renders Denah Kursi Interaktif + seat sections payload
        $this->actingAs($owner)
            ->get(route('dashboard.jual-tiket-ots', $event->uid))
            ->assertOk()
            ->assertSee('Denah Kursi Interaktif')
            ->assertSee('PANGGUNG / STAGE')
            ->assertSee('id="ots-event-payload"', false);

        // Cannot bypass Denah Kursi by sending seated category in selected_tickets manually
        Livewire::actingAs($owner)
            ->test(JualTiketOts::class, ['uid' => $event->uid])
            ->call('submitCashPos', [
                'event_uid' => $event->uid,
                'selected_tickets' => [['id' => $vip->id, 'qty' => 1]],
                'seat_ids' => [],
                'buyer_name' => 'Manual Bypass',
                'buyer_email' => 'bypass@example.test',
            ])
            ->assertHasErrors(['seat_ids']);

        // Cannot buy disabled seat VIP-A3
        Livewire::actingAs($owner)
            ->test(JualTiketOts::class, ['uid' => $event->uid])
            ->call('submitCashPos', [
                'event_uid' => $event->uid,
                'selected_tickets' => [],
                'seat_ids' => [$seatA3->id],
                'buyer_name' => 'Disabled Seat',
                'buyer_email' => 'disabled@example.test',
            ])
            ->assertHasErrors(['seat_ids']);

        // Hybrid OTS sale: 1 seated ticket (VIP-A1) + 2 non-seated tickets (Festival Standing) -> Rp 600.000
        $component = Livewire::actingAs($owner)
            ->test(JualTiketOts::class, ['uid' => $event->uid])
            ->call('submitCashPos', [
                'event_uid' => $event->uid,
                'selected_tickets' => [['id' => $festival->id, 'qty' => 2]],
                'seat_ids' => [$seatA1->id],
                'buyer_name' => 'Hybrid OTS Buyer',
                'buyer_email' => 'hybrid@example.test',
                'is_direct_entry' => true,
            ])
            ->assertHasNoErrors()
            ->assertDispatched('open-modal', fn ($e, $params) => ($params['name'] ?? null) === 'ots-success-modal')
            ->assertSee('VIP-A1')
            ->assertSee('600.000');

        $cart = Cart::where('event_uid', $event->uid)->firstOrFail();
        $this->assertSame(Cart::STATUS_SUCCESS, $cart->status);
        $this->assertSame(600000, (int) $cart->gross_amount);
        $this->assertSame(EventSeat::STATUS_SOLD, $seatA1->fresh()->status);
        $this->assertSame($cart->uid, $seatA1->fresh()->cart_uid);
        $this->assertSame(EventSeat::STATUS_AVAILABLE, $seatA2->fresh()->status);
        $this->assertSame(1, (int) $vip->fresh()->sold_qty);
        $this->assertSame(2, (int) $festival->fresh()->sold_qty);

        // Next OTS buyer cannot pick already-sold VIP-A1
        Livewire::actingAs($owner)
            ->test(JualTiketOts::class, ['uid' => $event->uid])
            ->call('submitCashPos', [
                'event_uid' => $event->uid,
                'selected_tickets' => [],
                'seat_ids' => [$seatA1->id],
                'buyer_name' => 'Second Buyer',
                'buyer_email' => 'second@example.test',
            ])
            ->assertHasErrors(['seat_ids']);

        // sellAnother refreshes seat_sections payload with VIP-A1 marked sold
        $component->call('sellAnother')
            ->assertDispatched('ots-event-updated', function ($e, $params) {
                $seats = $params['eventData']['seat_sections'][0]['rows'][0]['seats'] ?? [];
                $a1 = collect($seats)->firstWhere('seat_code', 'VIP-A1');

                return ($a1['status'] ?? null) === EventSeat::STATUS_SOLD;
            });
    }
}

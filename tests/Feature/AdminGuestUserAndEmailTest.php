<?php

namespace Tests\Feature;

use App\Livewire\Admin\TransaksiIndex;
use App\Livewire\Admin\UserIndex;
use App\Models\Cart;
use App\Models\Cash;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdminGuestUserAndEmailTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user', array $overrides = []): User
    {
        return User::create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => ucfirst($role).' User',
            'email' => $role.'-'.Str::random(6).'@example.com',
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
        ], $overrides));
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
            'event' => 'Konser Test',
            'alamat' => 'Medan',
            'slug' => 'konser-test-'.Str::random(5),
            'tanggal' => '2026-12-20',
            'cover' => 'cover.jpg',
            'deskripsi' => 'Event test',
            'map' => 'https://maps.google.com',
            'fee' => 0,
            'status' => 'active',
        ]);
    }

    public function test_admin_user_guest_tab_displays_only_non_cash_guest_buyers(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $loggedInBuyer = $this->createUser('user', ['email' => 'member@example.com']);
        $event = $this->createEvent($organizer);

        // Non-cash Guest Cart
        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'gopay',
            'ticket_holder_name' => 'Budi Guest',
            'ticket_recipient_email' => 'budi.guest@example.com',
            'ticket_holder_phone' => '081234567890',
        ]);

        // Cash Cart (should appear in Cashes tab, NOT Guest tab)
        $cashUid = (string) Str::uuid();
        Cash::forceCreate([
            'uid' => $cashUid,
            'uid_user' => $organizer->uid,
            'uid_event' => $event->uid,
            'name' => 'Siti Cash',
            'alamat' => 'Medan',
            'lahir' => '1998-01-01',
            'gender' => 'P',
            'email' => 'siti.cash@example.com',
            'nomor' => '081298765432',
        ]);
        Cart::forceCreate([
            'uid' => $cashUid,
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-CASH-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'cash',
        ]);

        // Logged-in user non-cash Cart (should NOT appear in Guest tab)
        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $loggedInBuyer->uid,
            'is_guest' => false,
            'event_uid' => $event->uid,
            'invoice' => 'INV-USER-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'bri',
            'ticket_holder_name' => 'Member User',
            'ticket_recipient_email' => 'member@example.com',
        ]);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('setTab', 'guest')
            ->assertSee('Budi Guest')
            ->assertSee('budi.guest@example.com')
            ->assertDontSee('siti.cash@example.com')
            ->assertDontSee('member@example.com');
    }

    public function test_admin_can_update_email_for_guest_and_cash_transactions_only(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $loggedInBuyer = $this->createUser('user', ['email' => 'member@example.com']);
        $event = $this->createEvent($organizer);

        $guestCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-EDIT',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Guest Lama',
            'ticket_recipient_email' => 'lama.guest@example.com',
        ]);

        $cashUid = (string) Str::uuid();
        $cashRecord = Cash::forceCreate([
            'uid' => $cashUid,
            'uid_user' => $organizer->uid,
            'uid_event' => $event->uid,
            'name' => 'Cash Lama',
            'alamat' => 'Medan',
            'lahir' => '1998-01-01',
            'gender' => 'L',
            'email' => 'lama.cash@example.com',
            'nomor' => '081111111111',
        ]);
        $cashCart = Cart::forceCreate([
            'uid' => $cashUid,
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-CASH-EDIT',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'cash',
            'ticket_recipient_email' => 'lama.cash@example.com',
        ]);

        $memberCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $loggedInBuyer->uid,
            'is_guest' => false,
            'event_uid' => $event->uid,
            'invoice' => 'INV-MEMBER-LOCKED',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'gopay',
            'ticket_recipient_email' => 'member@example.com',
        ]);

        // 1. Update Guest (non-cash) email
        Livewire::actingAs($admin)
            ->test(TransaksiIndex::class)
            ->call('updateBuyerEmail', $guestCart->id, 'baru.guest@example.com')
            ->assertHasNoErrors();

        $this->assertSame('baru.guest@example.com', $guestCart->fresh()->ticket_recipient_email);

        // 2. Update Cash email
        Livewire::actingAs($admin)
            ->test(TransaksiIndex::class)
            ->call('updateBuyerEmail', $cashCart->id, 'baru.cash@example.com')
            ->assertHasNoErrors();

        $this->assertSame('baru.cash@example.com', $cashRecord->fresh()->email);
        $this->assertSame('baru.cash@example.com', $cashCart->fresh()->ticket_recipient_email);

        // 3. Reject logged-in user non-cash transaction
        Livewire::actingAs($admin)
            ->test(TransaksiIndex::class)
            ->call('updateBuyerEmail', $memberCart->id, 'hacked@example.com')
            ->assertHasErrors(['email']);

        $this->assertSame('member@example.com', $memberCart->fresh()->ticket_recipient_email);
    }

    public function test_non_admin_cannot_update_transaction_buyer_email(): void
    {
        $buyer = $this->createUser('user');
        $organizer = $this->createUser('penyewa');
        $event = $this->createEvent($organizer);

        $guestCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-FORBID',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_recipient_email' => 'guest@example.com',
        ]);

        Livewire::actingAs($buyer)
            ->test(TransaksiIndex::class)
            ->call('updateBuyerEmail', $guestCart->id, 'evil@example.com')
            ->assertForbidden();

        $this->assertSame('guest@example.com', $guestCart->fresh()->ticket_recipient_email);
    }

    public function test_admin_transaksi_distinguishes_and_filters_guest_buyers(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $loggedInBuyer = $this->createUser('user', ['name' => 'Member Login', 'email' => 'member.login@example.com']);
        $event = $this->createEvent($organizer);

        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-BADGE',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Pembeli Tanpa Login',
            'ticket_recipient_email' => 'tanpa.login@example.com',
        ]);

        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $loggedInBuyer->uid,
            'is_guest' => false,
            'event_uid' => $event->uid,
            'invoice' => 'INV-MEMBER-BADGE',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Member Login',
            'ticket_recipient_email' => 'member.login@example.com',
        ]);

        Livewire::actingAs($admin)
            ->test(TransaksiIndex::class)
            ->assertSee('Pembeli Tanpa Login')
            ->assertSee('Guest')
            ->assertSee('Member Login')
            ->set('buyerType', 'guest')
            ->assertSee('INV-GUEST-BADGE')
            ->assertDontSee('INV-MEMBER-BADGE')
            ->set('buyerType', 'member')
            ->assertSee('INV-MEMBER-BADGE')
            ->assertDontSee('INV-GUEST-BADGE');
    }
}

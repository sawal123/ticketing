<?php

namespace Tests\Feature;

use App\Livewire\Admin\TransaksiIndex;
use App\Models\Cart;
use App\Models\Cash;
use App\Models\Category;
use App\Models\Event;
use App\Models\Landing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class UserGuestTransactionSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        Landing::create([
            'description' => 'Gotik Ticketing',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.png',
            'icon' => 'icon.png',
        ]);
    }

    private function createUser(string $role = 'user', array $overrides = []): User
    {
        return User::forceCreate(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Buyer User',
            'email' => 'buyer-'.Str::random(6).'@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => $role,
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
            'event' => 'Festival Test',
            'alamat' => 'Medan',
            'slug' => 'festival-test-'.Str::random(5),
            'tanggal' => '2026-12-25',
            'cover' => 'cover.jpg',
            'deskripsi' => 'Event test',
            'map' => 'https://maps.google.com',
            'fee' => 0,
            'status' => 'active',
        ]);
    }

    public function test_logged_in_user_sees_matching_guest_transactions_with_guest_badge(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user', ['email' => 'Andi@example.com']);
        $otherBuyer = $this->createUser('user', ['email' => 'other@example.com']);
        $event = $this->createEvent($organizer);

        // 1. Account transaction
        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'is_guest' => false,
            'event_uid' => $event->uid,
            'invoice' => 'INV-ACC-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
        ]);

        // 2. Guest non-cash transaction with matching email (different casing)
        $matchingGuestCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-MATCH',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'gopay',
            'ticket_holder_name' => 'Andi Guest',
            'ticket_recipient_email' => 'andi@example.com',
        ]);

        // 3. Guest cash transaction with matching email
        $cashUid = (string) Str::uuid();
        Cash::forceCreate([
            'uid' => $cashUid,
            'uid_user' => $organizer->uid,
            'uid_event' => $event->uid,
            'name' => 'Andi Cash',
            'alamat' => 'Medan',
            'lahir' => '1998-01-01',
            'gender' => 'L',
            'email' => 'andi@example.com',
            'nomor' => '081234567890',
        ]);
        Cart::forceCreate([
            'uid' => $cashUid,
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-CASH-MATCH',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'cash',
        ]);

        // 4. Other guest transaction (should NOT be visible)
        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-OTHER',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_recipient_email' => 'stranger@example.com',
        ]);

        $this->actingAs($buyer)
            ->get('/transaksi')
            ->assertOk()
            ->assertSee('INV-ACC-1')
            ->assertSee('INV-GUEST-MATCH')
            ->assertSee('INV-CASH-MATCH')
            ->assertSee('GUEST')
            ->assertDontSee('INV-GUEST-OTHER');

        $this->actingAs($buyer)
            ->get('/tiket-saya')
            ->assertOk()
            ->assertSee('INV-ACC-1')
            ->assertSee('INV-GUEST-MATCH')
            ->assertSee('GUEST')
            ->assertDontSee('INV-GUEST-OTHER');

        // Matching logged-in user can view guest transaction detail
        $this->actingAs($buyer)
            ->get('/detail-ticket/'.$matchingGuestCart->uid.'/'.$buyer->uid)
            ->assertOk()
            ->assertSee('INV-GUEST-MATCH');

        // Another logged-in user cannot view that guest transaction
        $this->actingAs($otherBuyer)
            ->get('/detail-ticket/'.$matchingGuestCart->uid.'/'.$otherBuyer->uid)
            ->assertRedirect('/');
    }

    public function test_changing_guest_transaction_email_detaches_old_email_completely(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $oldEmailUser = $this->createUser('user', ['email' => 'lama@example.com']);
        $newEmailUser = $this->createUser('user', ['email' => 'baru@example.com']);
        $event = $this->createEvent($organizer);

        $guestCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-EMAIL-SWAP',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Pembeli Guest',
            'ticket_recipient_email' => 'lama@example.com',
        ]);

        Livewire::actingAs($admin)
            ->test(TransaksiIndex::class)
            ->call('updateBuyerEmail', $guestCart->id, 'baru@example.com')
            ->assertHasNoErrors();

        // Old email user no longer sees or accesses the transaction
        $this->actingAs($oldEmailUser)
            ->get('/transaksi')
            ->assertOk()
            ->assertDontSee('INV-EMAIL-SWAP');

        $this->actingAs($oldEmailUser)
            ->get('/tiket-saya')
            ->assertOk()
            ->assertDontSee('INV-EMAIL-SWAP');

        $this->actingAs($oldEmailUser)
            ->get('/detail-ticket/'.$guestCart->uid.'/'.$oldEmailUser->uid)
            ->assertRedirect('/');

        // New email user sees and accesses the transaction
        $this->actingAs($newEmailUser)
            ->get('/transaksi')
            ->assertOk()
            ->assertSee('INV-EMAIL-SWAP')
            ->assertSee('GUEST');

        $this->actingAs($newEmailUser)
            ->get('/detail-ticket/'.$guestCart->uid.'/'.$newEmailUser->uid)
            ->assertOk()
            ->assertSee('INV-EMAIL-SWAP');
    }
}

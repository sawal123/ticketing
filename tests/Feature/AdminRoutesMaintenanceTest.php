<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminMenuEventController;
use App\Http\Controllers\Dashboard\DeleteController;
use App\Livewire\Admin\EventDetail;
use App\Livewire\Admin\EventIndex;
use App\Livewire\Admin\MarketingGuideContentModal;
use App\Livewire\Admin\PaymentGatewayIndex;
use App\Livewire\Admin\PenarikanIndex;
use App\Livewire\Admin\TransaksiIndex;
use App\Livewire\Admin\UserIndex;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\Landing;
use App\Models\PaymentGateway;
use App\Models\Penarikan;
use App\Models\PlatformLegalProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdminRoutesMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Landing::create([
            'description' => 'Gotik Ticketing',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.png',
            'icon' => 'icon.png',
        ]);
    }

    public function test_user_index_guest_tab_open_history_and_delete_do_not_touch_users_table(): void
    {
        $admin = $this->createUser('admin');
        $existingUser = $this->createUser('user', ['name' => 'Preserved User']);
        $organizer = $this->createUser('penyewa');
        $event = $this->createEvent($organizer);

        $guestCart = Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'is_guest' => true,
            'ticket_holder_name' => 'Guest Pembeli',
            'ticket_recipient_email' => 'guest-buyer@example.test',
            'ticket_holder_phone' => '08111111111',
        ]);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('setTab', 'guest')
            ->call('openHistory', $guestCart->id)
            ->assertSet('historyUser.email', 'guest-buyer@example.test')
            ->call('confirmDelete', $guestCart->id)
            ->assertSet('deletingId', null)
            ->set('deletingId', $guestCart->id)
            ->call('delete')
            ->assertSet('deletingId', null);

        $this->assertDatabaseHas('users', ['id' => $existingUser->id]);
        $this->assertDatabaseHas('carts', ['id' => $guestCart->id]);
    }

    public function test_livewire_admin_components_enforce_admin_role_and_case_insensitivity(): void
    {
        $nonAdmin = $this->createUser('penyewa');
        $mixedCaseAdmin = $this->createUser('Admin');
        $organizer = $this->createUser('penyewa');
        $event = $this->createEvent($organizer);
        $guestCart = Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'event_uid' => $event->uid,
            'invoice' => 'INV-CASE-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'is_guest' => true,
            'ticket_holder_name' => 'Buyer One',
            'ticket_recipient_email' => 'old-guest@example.test',
        ]);

        foreach ([
            PenarikanIndex::class,
            UserIndex::class,
            MarketingGuideContentModal::class,
        ] as $componentClass) {
            Livewire::actingAs($nonAdmin)
                ->test($componentClass)
                ->assertForbidden();
        }

        Livewire::actingAs($nonAdmin)
            ->test(EventIndex::class)
            ->call('toggleStatus', $event->uid)
            ->assertForbidden();

        Livewire::actingAs($nonAdmin)
            ->test(PaymentGatewayIndex::class)
            ->call('saveCashMaster')
            ->assertForbidden();

        Livewire::actingAs($nonAdmin)
            ->test(TransaksiIndex::class)
            ->call('updateBuyerEmail', $guestCart->id, 'hacked@example.test')
            ->assertForbidden();

        Livewire::actingAs($nonAdmin)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'transaksi')
            ->assertForbidden();

        Livewire::actingAs($mixedCaseAdmin)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->assertOk()
            ->call('canSeePaymentTab')
            ->assertReturned(true);

        Livewire::actingAs($mixedCaseAdmin)
            ->test(TransaksiIndex::class)
            ->call('updateBuyerEmail', $guestCart->id, 'new-guest@example.test')
            ->assertReturned([
                'ok' => true,
                'email' => 'new-guest@example.test',
            ]);

        $this->assertSame('new-guest@example.test', $guestCart->fresh()->ticket_recipient_email);
    }

    public function test_legacy_add_admin_validates_role_password_and_normalizes_email(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->post('/admin/old/addAdmin', [
                'nama' => 'Bad Role User',
                'email' => 'badrole@example.test',
                'alamat' => 'Jakarta',
                'nomor' => '08123456789',
                'gender' => 'pria',
                'role' => 'superadmin',
                'password' => '123',
            ])
            ->assertSessionHasErrors(['role', 'password']);

        $this->actingAs($admin)
            ->post('/admin/old/addAdmin', [
                'nama' => 'Valid EO',
                'email' => '  EO.Valid@Example.Test ',
                'alamat' => 'Medan',
                'nomor' => '08123456789',
                'gender' => 'pria',
                'role' => 'penyewa',
                'password' => 'Password123',
            ])
            ->assertRedirect()
            ->assertSessionHas('addUser');

        $created = User::where('email', 'eo.valid@example.test')->firstOrFail();
        $this->assertSame('penyewa', $created->role);
        $this->assertTrue(Hash::check('Password123', $created->password));
        $this->assertDatabaseHas('banks', ['uid' => $created->uid]);
    }

    public function test_legacy_edit_user_requires_valid_uid_and_unique_email(): void
    {
        $admin = $this->createUser('admin');
        $other = $this->createUser('user', ['email' => 'taken@example.test']);
        $target = $this->createUser('penyewa', ['email' => 'target@example.test']);

        $this->actingAs($admin)
            ->post('/admin/old/user/editUser', [
                'uid' => 'missing-uid',
                'nama' => 'Missing',
                'email' => 'missing@example.test',
                'alamat' => 'Medan',
                'nomor' => '08123456789',
                'gender' => 'pria',
            ])
            ->assertNotFound();

        $this->actingAs($admin)
            ->post('/admin/old/user/editUser', [
                'uid' => $target->uid,
                'nama' => 'Target Updated',
                'email' => $other->email,
                'alamat' => 'Medan',
                'nomor' => '08123456789',
                'gender' => 'pria',
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($admin)
            ->post('/admin/old/user/editUser', [
                'uid' => $target->uid,
                'nama' => 'Target Updated',
                'email' => 'Target.Updated@Example.Test',
                'alamat' => 'Medan',
                'nomor' => '08123456789',
                'gender' => 'wanita',
            ])
            ->assertRedirect()
            ->assertSessionHas('editUser');

        $this->assertSame('target.updated@example.test', $target->fresh()->email);
    }

    public function test_legacy_payment_gateway_validates_update_audits_and_blocks_deleting_used_gateway(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $event = $this->createEvent($organizer);

        $gateway = PaymentGateway::create([
            'payment' => 'Legacy QRIS',
            'category' => 'qris',
            'biaya' => 1000,
            'biaya_type' => 'rupiah',
            'default_fee_fixed' => 1000,
            'default_fee_percent' => 0,
            'midtrans_code' => 'other_qris',
            'is_active' => true,
            'slug' => 'legacy-qris',
        ]);

        $this->actingAs($admin)
            ->post('/admin/old/payment-gateway/update/'.$gateway->id, [
                'payment' => 'Legacy QRIS',
                'biaya' => -50,
                'biaya_type' => 'invalid',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors(['biaya', 'biaya_type']);

        $this->actingAs($admin)
            ->post('/admin/old/payment-gateway/update/'.$gateway->id, [
                'payment' => 'Legacy QRIS Updated',
                'biaya' => 2500,
                'biaya_type' => 'rupiah',
                'is_active' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activity_logs', [
            'user_uid' => $admin->uid,
            'activity' => 'Payment Configuration',
            'login_status' => 'Success',
        ]);

        Cart::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $organizer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GW-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => $gateway->slug,
        ]);

        $this->actingAs($admin)
            ->delete('/admin/old/payment-gateway/delete/'.$gateway->id)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNotNull(PaymentGateway::find($gateway->id));
    }

    public function test_legacy_delete_event_rejects_non_admin_direct_controller_call(): void
    {
        $nonAdmin = $this->createUser('penyewa');
        $event = $this->createEvent($nonAdmin);

        $this->actingAs($nonAdmin);

        try {
            app(DeleteController::class)->deleteEvent($event->uid);
            $this->fail('Expected 403 HttpException when non-admin calls DeleteController::deleteEvent.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertNotNull(Event::find($event->id));
    }

    public function test_legacy_edit_penarikan_stores_owner_bank_snapshot(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');

        PlatformLegalProfile::create([
            'profile_key' => PlatformLegalProfile::DEFAULT_KEY,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'PT Gotik Indonesia',
        ]);

        $penarikan = Penarikan::create([
            'uid' => (string) Str::uuid(),
            'uid_user' => $organizer->uid,
            'amount' => 100000,
            'note' => 'Withdraw test',
            'kwitansi' => 100000,
            'status' => Penarikan::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post('/admin/old/editPenarikan', ['uid' => $penarikan->uid])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fresh = $penarikan->fresh();
        $this->assertSame(Penarikan::STATUS_PROCESSING, strtoupper((string) $fresh->status));
        $this->assertSame('BCA', $fresh->owner_bank_name);
        $this->assertSame('1234567890', $fresh->owner_bank_account_number);
        $this->assertSame('PT Gotik Indonesia', $fresh->owner_bank_account_holder);
    }

    public function test_admin_menu_events_controller_returns_filtered_events_and_guards_non_admin(): void
    {
        $admin = $this->createUser('admin');
        $nonAdmin = $this->createUser('penyewa');
        $matching = $this->createEvent($nonAdmin, ['event' => 'Rock Concert Medan']);
        $this->createEvent($nonAdmin, ['event' => 'Jazz Night']);

        $this->actingAs($admin)
            ->getJson(route('admin.menu-events', ['q' => 'Rock']))
            ->assertOk()
            ->assertJsonCount(1, 'events')
            ->assertJsonFragment(['uid' => $matching->uid, 'event' => 'Rock Concert Medan']);

        $this->actingAs($nonAdmin);
        try {
            app(AdminMenuEventController::class)(request());
            $this->fail('Expected 403 HttpException for non-admin direct invocation.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    private function createUser(string $role = 'user', array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Admin Test User',
            'email' => fake()->unique()->safeEmail(),
            'role' => $role,
            'gambar' => 'default.jpg',
            'nomor' => '08123456789',
            'birthday' => '2000-01-01',
            'alamat' => 'Jakarta',
            'kota' => 'Jakarta',
            'gender' => 'pria',
            'password' => Hash::make('Password123'),
        ], $overrides));
    }

    private function createEvent(User $owner, array $overrides = []): Event
    {
        $category = Category::first() ?? Category::forceCreate([
            'name' => 'Musik',
            'slug' => 'musik',
        ]);

        return Event::forceCreate(array_merge([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event' => 'Event Admin '.Str::random(4),
            'alamat' => 'Jakarta',
            'slug' => 'event-admin-'.Str::lower(Str::random(6)),
            'tanggal' => '2026-12-25',
            'cover' => 'cover.jpg',
            'deskripsi' => 'Deskripsi event',
            'map' => 'https://maps.google.com',
            'fee' => 0,
            'status' => 'active',
            'konfirmasi' => '1',
            'registration_mode' => Event::REGISTRATION_MODE_TICKETING,
        ], $overrides));
    }
}

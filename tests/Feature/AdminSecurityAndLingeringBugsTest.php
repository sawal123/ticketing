<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Admin\ActivityIndex;
use App\Livewire\Admin\CategoryIndex;
use App\Livewire\Admin\DashboardDemo;
use App\Livewire\Admin\EventDetail;
use App\Livewire\Admin\EventIndex;
use App\Livewire\Admin\FasilitasIndex;
use App\Livewire\Admin\MonitoringIndex;
use App\Livewire\Admin\PaymentGatewayIndex;
use App\Livewire\Admin\PenyewaDetail;
use App\Livewire\Admin\SliderIndex;
use App\Livewire\Admin\SystemUpdateIndex;
use App\Livewire\Admin\TermIndex;
use App\Livewire\Admin\TransaksiIndex;
use App\Livewire\Admin\UserIndex;
use App\Models\Cart;
use App\Models\Cash;
use App\Models\Category;
use App\Models\Event;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\Penarikan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSecurityAndLingeringBugsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        View::share('logo', [(object) ['logo' => '']]);
        $this->withoutMiddleware([GlobalDataMiddleware::class, LogActivityMiddleware::class]);
    }

    public function test_non_admin_is_blocked_from_admin_livewire_components_and_actions(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user');
        $event = $this->createEvent($organizer);
        $harga = $this->createHarga($event, 10, 50000);
        $cart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-ADM-GUARD',
            'status' => Cart::STATUS_SUCCESS,
            'gross_amount' => 50000,
        ]);

        $admin = $this->createUser('admin');

        foreach ([
            UserIndex::class,
            CategoryIndex::class,
            SliderIndex::class,
            TermIndex::class,
            FasilitasIndex::class,
            DashboardDemo::class,
            MonitoringIndex::class,
            ActivityIndex::class,
            SystemUpdateIndex::class,
            EventIndex::class,
            PaymentGatewayIndex::class,
            TransaksiIndex::class,
        ] as $componentClass) {
            Livewire::actingAs($organizer)
                ->test($componentClass)
                ->assertForbidden();
        }

        Livewire::actingAs($organizer)
            ->test(PenyewaDetail::class, ['uid' => $organizer->uid])
            ->assertForbidden();

        Livewire::actingAs($organizer)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->assertForbidden();

        // Action-level guards must still return 403 even if a component snapshot existed before role downgrade.
        $demotedAdmin = $this->createUser('admin');

        $eventIndex = Livewire::actingAs($demotedAdmin)->test(EventIndex::class);
        $paymentGatewayIndex = Livewire::actingAs($demotedAdmin)->test(PaymentGatewayIndex::class);
        $eventDetail = Livewire::actingAs($demotedAdmin)->test(EventDetail::class, ['uid' => $event->uid]);
        $transaksiIndex = Livewire::actingAs($demotedAdmin)->test(TransaksiIndex::class);

        $demotedAdmin->update(['role' => 'penyewa']);
        $this->actingAs($demotedAdmin->fresh());

        $eventIndex->call('toggleStatus', $event->uid)->assertForbidden();
        $paymentGatewayIndex->call('saveCashMaster')->assertForbidden();
        $eventDetail->call('toggleTicketStatus', $harga->id)->assertForbidden();
        $transaksiIndex->call('openDetail', $cart->id)->assertForbidden();
        unset($admin);
    }

    public function test_user_index_prevents_self_delete_or_self_demotion_revokes_tokens_and_renders_tabs(): void
    {
        $admin = $this->createUser('admin', ['email' => 'admin-main@example.test']);
        $buyer = $this->createUser('user', ['email' => 'buyer-del@example.test']);
        $buyer->createToken('scanner-token');

        $organizer = $this->createUser('penyewa');
        $event = $this->createEvent($organizer);

        Cash::forceCreate([
            'uid' => (string) Str::uuid(),
            'uid_user' => $organizer->uid,
            'uid_event' => $event->uid,
            'name' => 'Cash Buyer',
            'email' => 'cash@example.test',
            'nomor' => '08123',
            'alamat' => '-',
            'lahir' => '2000-01-01',
            'gender' => 'pria',
        ]);
        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => null,
            'is_guest' => true,
            'event_uid' => $event->uid,
            'invoice' => 'INV-GUEST-TAB',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Guest Tab',
            'ticket_recipient_email' => 'guesttab@example.test',
        ]);

        // Cannot demote self
        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('edit', $admin->id)
            ->set('role', 'user')
            ->call('save')
            ->assertHasErrors(['role']);

        $this->assertSame('admin', $admin->fresh()->role);

        // Cannot delete self
        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('confirmDelete', $admin->id)
            ->call('delete');

        $this->assertNotNull(User::find($admin->id));

        // Deleting another user revokes their Sanctum tokens
        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('confirmDelete', $buyer->id)
            ->call('delete');

        $this->assertSoftDeleted('users', ['id' => $buyer->id]);
        $this->assertSame(0, $buyer->tokens()->count());

        // Creating user normalizes email & enforces strong password
        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('openCreateModal')
            ->set('name', 'New User')
            ->set('email', '  UPPER@EXAMPLE.TEST ')
            ->set('role', 'user')
            ->set('password', 'weak')
            ->call('save')
            ->assertHasErrors(['password'])
            ->set('password', 'StrongPass123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'upper@example.test']);

        // Cashes & Guest tabs render cleanly via joinSub
        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('setTab', 'cashes')
            ->assertSee('Cash Buyer')
            ->call('setTab', 'guest')
            ->assertSee('Guest Tab');
    }

    public function test_dashboard_demo_handles_invalid_birthdays_null_payment_type_and_snapshot_omset(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user', ['birthday' => 'invalid-date', 'gender' => 'pria']);
        $event = $this->createEvent($organizer);
        $harga = $this->createHarga($event, 10, 100000);

        $cart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-DEMO-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => null,
            'gross_amount' => 80000,
            'pajak' => 0,
            'internet_fee' => 0,
        ]);
        HargaCart::create([
            'uid' => $cart->uid,
            'orderBy' => 1,
            'event_uid' => $event->uid,
            'harga_id' => $harga->id,
            'quantity' => 1,
            'harga_ticket' => 100000,
            'kategori_harga' => 'Reguler',
            'disc' => 20000,
        ]);

        Livewire::actingAs($admin)
            ->test(DashboardDemo::class)
            ->assertOk()
            ->assertViewHas('totalOmset', 80000)
            ->assertViewHas('genderData', fn (array $g) => $g['pria'] === 1)
            ->assertViewHas('nonCashTrend', fn (array $trend) => array_sum($trend) === 1);
    }

    public function test_admin_event_detail_blocks_reducing_qty_below_locked_or_deleting_reserved_ticket(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user');
        $event = $this->createEvent($organizer);
        $harga = $this->createHarga($event, 10, 50000);
        $harga->update(['sold_qty' => 2, 'reserved_qty' => 3]);

        $reservedCart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-RES-ADM',
            'status' => Cart::STATUS_RESERVED,
        ]);
        HargaCart::create([
            'uid' => $reservedCart->uid,
            'orderBy' => 1,
            'event_uid' => $event->uid,
            'harga_id' => $harga->id,
            'quantity' => 3,
            'harga_ticket' => 50000,
            'kategori_harga' => 'Reguler',
        ]);

        Livewire::actingAs($admin)
            ->test(EventDetail::class, ['uid' => $event->uid])
            ->call('editTicket', $harga->id)
            ->set('editingHarga.qty', 4)
            ->call('updateTicket')
            ->assertHasErrors(['editingHarga.qty'])
            ->call('confirmDeleteTicket', $harga->id)
            ->assertDispatched('open-modal', name: 'forbidden-delete-modal')
            ->set('deletingHargaId', $harga->id)
            ->call('deleteTicket');

        $this->assertNotNull(Harga::find($harga->id));
    }

    public function test_category_delete_rechecks_event_usage_server_side_and_legacy_delete_guards_work(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $category = Category::forceCreate(['name' => 'Festival', 'slug' => 'festival']);
        $event = $this->createEvent($organizer, ['category_id' => $category->id]);

        // Direct call to delete() bypassing confirmDelete() must still fail when events exist
        Livewire::actingAs($admin)
            ->test(CategoryIndex::class)
            ->set('category_id', $category->id)
            ->call('delete')
            ->assertSet('category_id', null);

        $this->assertNotNull(Category::find($category->id));

        // Legacy DeleteController guards: missing record => 404 (not 500), self-delete blocked, non-pending penarikan blocked
        $this->actingAs($admin)
            ->get('/admin/old/user/delete/non-existent-uid')
            ->assertNotFound();

        $this->actingAs($admin)
            ->get('/admin/old/user/delete/'.$admin->uid)
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotNull(User::find($admin->id));

        $paidPenarikan = Penarikan::create([
            'uid' => (string) Str::uuid(),
            'uid_user' => $organizer->uid,
            'amount' => 50000,
            'note' => 'Sudah cair',
            'kwitansi' => 100000,
            'status' => Penarikan::STATUS_SUCCESS,
        ]);

        $this->actingAs($admin)
            ->get('/admin/old/deletePen/'.$paidPenarikan->uid)
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotNull(Penarikan::where('uid', $paidPenarikan->uid)->first());
    }

    private function createUser(string $role = 'user', array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Admin Audit User',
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

    private function createHarga(Event $event, int $qty, int $price): Harga
    {
        return Harga::forceCreate([
            'uid' => $event->uid,
            'kategori' => 'Reguler',
            'harga' => $price,
            'qty' => $qty,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'status' => 'active',
        ]);
    }
}

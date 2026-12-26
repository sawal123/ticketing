<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\DemoIndex;
use App\Livewire\Dashboard\EventCreate;
use App\Livewire\Dashboard\EventIndex;
use App\Livewire\Dashboard\PartnerIndex;
use App\Livewire\Dashboard\PenarikanIndex;
use App\Livewire\Dashboard\SettingsIndex;
use App\Livewire\Dashboard\StaffIndex;
use App\Livewire\Dashboard\VoucherIndex;
use App\Models\Bank;
use App\Models\Cart;
use App\Models\Cash;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventDocument;
use App\Models\Harga;
use App\Models\Partner;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Tutorials\GettingStartedChecklistService;
use App\Services\Tutorials\TutorialProgressService;
use App\Services\Withdrawals\WithdrawalBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardPenyewaLingeringBugsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(TutorialProgressService::class, function ($mock) {
            $mock->shouldReceive('isCompleted')->andReturnFalse();
            $mock->shouldReceive('isDismissed')->andReturnFalse();
        });

        $this->mock(GettingStartedChecklistService::class, function ($mock) {
            $mock->shouldReceive('buildForUser')->andReturn([
                'visible' => false,
                'items' => [],
                'completed' => 0,
                'total' => 0,
                'percent' => 0,
            ]);
            $mock->shouldReceive('dismiss')->andReturnNull();
        });
    }

    public function test_demo_index_aggregates_gender_and_age_stats_and_resets_voucher_code(): void
    {
        $tenant = $this->createUser('penyewa');
        $buyerMale = $this->createUser('user', ['gender' => 'pria', 'birthday' => now()->subYears(22)->toDateString()]);
        $event = $this->createEvent($tenant, ['konfirmasi' => '1', 'status' => 'active']);
        $harga = $this->createHarga($event, 10, 50000);

        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyerMale->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-STAT-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'gross_amount' => 50000,
        ]);

        $cashUid = (string) Str::uuid();
        Cart::forceCreate([
            'uid' => $cashUid,
            'user_uid' => $tenant->uid,
            'event_uid' => $event->uid,
            'invoice' => 'CASH-STAT-1',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'cash',
            'gross_amount' => 50000,
        ]);
        Cash::forceCreate([
            'uid' => $cashUid,
            'uid_user' => $tenant->uid,
            'uid_event' => $event->uid,
            'name' => 'Cash Wanita',
            'email' => 'cash-wanita@example.test',
            'nomor' => '0812345',
            'alamat' => '-',
            'lahir' => now()->subYears(30)->toDateString(),
            'gender' => 'wanita',
        ]);

        Livewire::actingAs($tenant)
            ->test(DemoIndex::class)
            ->assertViewHas('gender', function (array $gender) {
                return $gender['pria'] === 1
                    && $gender['wanita'] === 1
                    && $gender['age_18_25'] === 1
                    && $gender['age_gt_25'] === 1
                    && $gender['age_lt_18'] === 0;
            })
            ->set('selectedEventId', $event->uid)
            ->set('voucherCode', 'PROMO10')
            ->call('startAnotherCashTransaction')
            ->assertSet('voucherCode', '');
    }

    public function test_penarikan_blocks_staff_and_requires_bank_account_before_creating_withdrawal(): void
    {
        $tenant = $this->createUser('penyewa');
        $staff = $this->createUser('staff', ['parent_uid' => $tenant->uid]);

        $this->mock(WithdrawalBalanceService::class, function ($mock) {
            $mock->shouldReceive('grossEarningsFor')->andReturn(200000);
            $mock->shouldReceive('deductedWithdrawalsFor')->andReturn(0);
            $mock->shouldReceive('availableBalanceFor')->andReturn(200000);
        });

        Livewire::actingAs($staff)
            ->test(PenarikanIndex::class)
            ->assertForbidden();

        Livewire::actingAs($tenant)
            ->test(PenarikanIndex::class)
            ->set('amount', 50000)
            ->set('note', 'Tanpa rekening')
            ->call('save')
            ->assertHasErrors(['amount']);

        $this->assertDatabaseCount('penarikans', 0);

        Bank::create([
            'uid' => $tenant->uid,
            'uid_user' => $tenant->uid,
            'nama' => $tenant->name,
            'bank' => 'BCA',
            'norek' => '1234567890',
        ]);

        Livewire::actingAs($tenant)
            ->test(PenarikanIndex::class)
            ->set('amount', 50000)
            ->set('note', 'Dengan rekening')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('penarikans', 1);
    }

    public function test_partner_mark_all_commissions_paid_preserves_existing_reference_and_normalizes_email(): void
    {
        $tenant = $this->createUser('penyewa');
        $event = $this->createEvent($tenant);

        Livewire::actingAs($tenant)
            ->test(PartnerIndex::class)
            ->assertSee('max-w-3xl', false)
            ->assertSee('flex items-center gap-3 cursor-pointer pt-1', false)
            ->set('name', '  Partner A  ')
            ->set('email', 'PARTNER@EXAMPLE.TEST')
            ->set('city', 'Jakarta')
            ->set('alamat', 'Jl. Sudirman')
            ->set('hp', '08123456789')
            ->set('selected_event_uid', $event->uid)
            ->set('bank_account_number', 'abc-not-digits')
            ->call('save')
            ->assertHasErrors(['bank_account_number'])
            ->set('bank_account_number', '1234567890')
            ->call('save')
            ->assertHasNoErrors();

        $partner = Partner::firstOrFail();
        $this->assertSame('partner@example.test', $partner->email);

        $cart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-PARTNER-1',
            'status' => Cart::STATUS_SUCCESS,
            'gross_amount' => 100000,
            'partner_uid' => $partner->uid,
            'partner_commission_amount' => 10000,
            'partner_commission_settled' => false,
            'partner_payout_reference' => 'EXISTING-REF-001',
        ]);

        Livewire::actingAs($tenant)
            ->test(PartnerIndex::class)
            ->call('markAllCommissionsPaid', $partner->id, null);

        $cart->refresh();
        $this->assertTrue((bool) $cart->partner_commission_settled);
        $this->assertSame('EXISTING-REF-001', $cart->partner_payout_reference);
    }

    public function test_event_create_does_not_treat_empty_document_date_as_changed_and_staff_cannot_close_event(): void
    {
        $tenant = $this->createUser('penyewa');
        $staff = $this->createUser('staff', ['parent_uid' => $tenant->uid]);
        $event = $this->createEvent($tenant, [
            'konfirmasi' => '1',
            'status' => 'active',
            'mou_tier' => Event::MOU_TIER_LITE,
        ]);

        $doc = new EventDocument([
            'uid' => (string) Str::uuid(),
            'event_uid' => $event->uid,
            'document_type' => 'organizer_letter',
            'document_number' => null,
            'document_date' => null,
            'file_path' => 'private/test.pdf',
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'status' => 'verified',
        ]);

        $component = new EventCreate;
        $component->document_number = null;
        $component->document_date = null;
        $reflection = new \ReflectionMethod($component, 'organizerLetterHasChanges');
        $reflection->setAccessible(true);
        $this->assertFalse($reflection->invoke($component, $doc, false));

        // Staff must not be able to close an active event
        Livewire::actingAs($staff)
            ->test(EventIndex::class)
            ->call('toggleStatus', $event->uid)
            ->assertForbidden();

        $this->assertSame('active', $event->fresh()->status);
    }

    public function test_voucher_delete_blocks_used_voucher_and_resets_id_and_staff_delete_revokes_tokens(): void
    {
        $tenant = $this->createUser('penyewa');
        $staff = $this->createUser('staff', ['parent_uid' => $tenant->uid]);
        $staffToken = $staff->createToken('scanner-app-token')->plainTextToken;
        $event = $this->createEvent($tenant);

        $usedVoucher = Voucher::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event_uid' => $event->uid,
            'code' => 'USED10',
            'unit' => 'persen',
            'nominal' => 10,
            'min_beli' => 0,
            'max_disc' => 10000,
            'limit' => 5,
            'digunakan' => 1,
            'status' => 'active',
        ]);

        $unusedVoucher = Voucher::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event_uid' => $event->uid,
            'code' => 'UNUSED10',
            'unit' => 'persen',
            'nominal' => 10,
            'min_beli' => 0,
            'max_disc' => 10000,
            'limit' => 5,
            'digunakan' => 0,
            'status' => 'active',
        ]);

        Livewire::actingAs($tenant)
            ->test(VoucherIndex::class)
            ->call('confirmDelete', $usedVoucher->id)
            ->call('delete')
            ->assertSet('voucher_id', null);

        $this->assertNotNull(Voucher::find($usedVoucher->id));

        Livewire::actingAs($tenant)
            ->test(VoucherIndex::class)
            ->call('confirmDelete', $unusedVoucher->id)
            ->call('delete')
            ->call('delete') // second call after reset is a safe no-op, not 404
            ->assertSet('voucher_id', null);

        $this->assertDatabaseMissing('vouchers', ['id' => $unusedVoucher->id]);

        // SettingsIndex renders without holding available_banks as a public property
        Livewire::actingAs($tenant)
            ->test(SettingsIndex::class)
            ->assertOk()
            ->assertViewHas('available_banks');

        // Deleting staff revokes Sanctum tokens and resets staff_id
        $this->assertNotEmpty($staffToken);
        $this->assertSame(1, $staff->tokens()->count());

        Livewire::actingAs($tenant)
            ->test(StaffIndex::class)
            ->call('confirmDelete', $staff->id)
            ->call('delete')
            ->assertSet('staff_id', null);

        $this->assertSame(0, $staff->tokens()->count());
        $this->assertSoftDeleted('users', ['id' => $staff->id]);
    }

    private function createUser(string $role = 'penyewa', array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Dashboard User',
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
            'event' => 'Event Test '.Str::random(4),
            'alamat' => 'Jakarta',
            'slug' => 'event-test-'.Str::lower(Str::random(6)),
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

<?php

namespace Tests\Feature;

use App\Livewire\Admin\PenarikanIndex;
use App\Livewire\Admin\SettingIndex;
use App\Livewire\Dashboard\PenarikanIndex as DashboardPenarikanIndex;
use App\Models\Bank;
use App\Models\Penarikan;
use App\Models\PlatformLegalProfile;
use App\Models\User;
use App\Services\Withdrawals\WithdrawalBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdminOwnerBankAccountTest extends TestCase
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

    public function test_admin_can_view_and_update_owner_bank_account_in_settings(): void
    {
        $admin = $this->createUser('admin');

        PlatformLegalProfile::create([
            'profile_key' => PlatformLegalProfile::DEFAULT_KEY,
            'company_name' => 'CV. Pilar Amana Perkasa',
            'legal_id' => '3006230002777',
        ]);

        Livewire::actingAs($admin)
            ->test(SettingIndex::class)
            ->call('setTab', 'bank')
            ->assertSee('Rekening Owner')
            ->set('bank_name', 'BCA')
            ->set('bank_account_number', '1234567890')
            ->set('bank_account_holder', 'CV. Pilar Amana Perkasa')
            ->call('updateOwnerBankAccount')
            ->assertHasNoErrors();

        $profile = PlatformLegalProfile::where('profile_key', PlatformLegalProfile::DEFAULT_KEY)->first();
        $this->assertNotNull($profile);
        $this->assertSame('BCA', $profile->bank_name);
        $this->assertSame('1234567890', $profile->bank_account_number);
        $this->assertSame('CV. Pilar Amana Perkasa', $profile->bank_account_holder);
        $this->assertSame('CV. Pilar Amana Perkasa', $profile->company_name);
    }

    public function test_owner_bank_account_validates_account_number_and_blocks_non_admin(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');

        Livewire::actingAs($admin)
            ->test(SettingIndex::class)
            ->set('bank_name', 'Mandiri')
            ->set('bank_account_number', 'INVALID-ABC')
            ->set('bank_account_holder', 'Owner')
            ->call('updateOwnerBankAccount')
            ->assertHasErrors(['bank_account_number']);

        Livewire::actingAs($organizer)
            ->test(SettingIndex::class)
            ->assertForbidden();
    }

    public function test_owner_bank_account_is_snapshotted_on_processed_penarikan_and_preserves_history(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');

        PlatformLegalProfile::create([
            'profile_key' => PlatformLegalProfile::DEFAULT_KEY,
            'bank_name' => 'BCA',
            'bank_account_number' => '1112223334',
            'bank_account_holder' => 'Owner Awal',
        ]);

        $firstPenarikan = Penarikan::create([
            'uid' => (string) Str::uuid(),
            'uid_user' => $organizer->uid,
            'amount' => 500000,
            'status' => Penarikan::STATUS_PENDING,
            'bank_name' => 'BRI',
            'bank_account_number' => '999888777',
            'bank_account_name' => 'EO Penerima',
        ]);

        Livewire::actingAs($admin)
            ->test(PenarikanIndex::class)
            ->call('process', $firstPenarikan->uid)
            ->call('complete', $firstPenarikan->uid)
            ->call('openDetail', $firstPenarikan->uid)
            ->assertSee('Rekening Pengirim (Owner)')
            ->assertSee('1112223334')
            ->assertSee('Owner Awal');

        $firstPenarikan->refresh();
        $this->assertSame('BCA', $firstPenarikan->owner_bank_name);
        $this->assertSame('1112223334', $firstPenarikan->owner_bank_account_number);
        $this->assertSame('Owner Awal', $firstPenarikan->owner_bank_account_holder);

        // Owner updates bank account in settings
        Livewire::actingAs($admin)
            ->test(SettingIndex::class)
            ->set('bank_name', 'Mandiri')
            ->set('bank_account_number', '5556667778')
            ->set('bank_account_holder', 'Owner Baru')
            ->call('updateOwnerBankAccount')
            ->assertHasNoErrors();

        // First (already completed) penarikan keeps its historical snapshot
        $firstPenarikan->refresh();
        $this->assertSame('BCA', $firstPenarikan->owner_bank_name);
        $this->assertSame('1112223334', $firstPenarikan->owner_bank_account_number);

        // Subsequent penarikan records the new Owner bank account
        $secondPenarikan = Penarikan::create([
            'uid' => (string) Str::uuid(),
            'uid_user' => $organizer->uid,
            'amount' => 250000,
            'status' => Penarikan::STATUS_PENDING,
            'bank_name' => 'BRI',
            'bank_account_number' => '999888777',
            'bank_account_name' => 'EO Penerima',
        ]);

        Livewire::actingAs($admin)
            ->test(PenarikanIndex::class)
            ->call('process', $secondPenarikan->uid)
            ->call('complete', $secondPenarikan->uid);

        $secondPenarikan->refresh();
        $this->assertSame('Mandiri', $secondPenarikan->owner_bank_name);
        $this->assertSame('5556667778', $secondPenarikan->owner_bank_account_number);
        $this->assertSame('Owner Baru', $secondPenarikan->owner_bank_account_holder);
    }

    public function test_penarikan_invoice_prefers_owner_bank_snapshot_and_platform_legal_profile_over_legacy_admin_bank(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');

        // Legacy admin bank row in `banks` table that used to override invoice display
        Bank::create([
            'uid' => $admin->uid,
            'uid_user' => $admin->uid,
            'nama' => 'Admin Lama Legacy',
            'bank' => 'BANK BCA',
            'norek' => '453774953',
        ]);

        // Owner bank account configured in PlatformLegalProfile
        PlatformLegalProfile::create([
            'profile_key' => PlatformLegalProfile::DEFAULT_KEY,
            'bank_name' => 'BANK MANDIRI',
            'bank_account_number' => '8889990001',
            'bank_account_holder' => 'Owner Resmi Terbaru',
        ]);

        // 1. Pending penarikan (no snapshot yet) should display PlatformLegalProfile bank account
        $pendingPenarikan = Penarikan::create([
            'uid' => (string) Str::uuid(),
            'uid_user' => $organizer->uid,
            'amount' => 1000000,
            'status' => Penarikan::STATUS_PENDING,
            'bank_name' => 'BRI',
            'bank_account_number' => '123456789',
            'bank_account_name' => 'EO Penerima',
        ]);

        $this->actingAs($organizer)
            ->get('/invoice/'.$pendingPenarikan->uid)
            ->assertOk()
            ->assertSee('Owner Resmi Terbaru')
            ->assertSee('BANK MANDIRI')
            ->assertSee('8889990001')
            ->assertDontSee('Admin Lama Legacy');

        // 2. Processed penarikan keeps its own owner_bank snapshot even after PlatformLegalProfile changes
        $completedPenarikan = Penarikan::create([
            'uid' => (string) Str::uuid(),
            'uid_user' => $organizer->uid,
            'amount' => 2000000,
            'status' => Penarikan::STATUS_SUCCESS,
            'bank_name' => 'BRI',
            'bank_account_number' => '123456789',
            'bank_account_name' => 'EO Penerima',
            'owner_bank_name' => 'BANK BNI',
            'owner_bank_account_number' => '7776665554',
            'owner_bank_account_holder' => 'Owner Snapshot Historis',
        ]);

        $this->actingAs($organizer)
            ->get('/invoice/'.$completedPenarikan->uid)
            ->assertOk()
            ->assertSee('Owner Snapshot Historis')
            ->assertSee('BANK BNI')
            ->assertSee('7776665554')
            ->assertDontSee('Owner Resmi Terbaru')
            ->assertDontSee('Admin Lama Legacy');
    }

    public function test_new_pending_penarikan_snapshots_owner_bank_at_creation_and_keeps_it_when_owner_updates_bank(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');

        Bank::create([
            'uid' => $organizer->uid,
            'uid_user' => $organizer->uid,
            'nama' => 'EO Penerima',
            'bank' => 'BRI',
            'norek' => '123456789',
        ]);

        PlatformLegalProfile::create([
            'profile_key' => PlatformLegalProfile::DEFAULT_KEY,
            'bank_name' => 'BANK BCA',
            'bank_account_number' => '1112223334',
            'bank_account_holder' => 'Owner Saat Pengajuan',
        ]);

        // Mock available balance so organizer can submit a withdrawal request
        $this->mock(WithdrawalBalanceService::class, function ($mock) {
            $mock->shouldReceive('grossEarningsFor')->andReturn(1000000);
            $mock->shouldReceive('deductedWithdrawalsFor')->andReturn(0);
            $mock->shouldReceive('summaryFor')->andReturn([
                'total_gross' => 1000000,
                'total_withdrawn' => 0,
                'total_reserved' => 0,
                'available_balance' => 1000000,
            ]);
            $mock->shouldReceive('availableBalanceFor')->andReturn(1000000);
        });

        Livewire::actingAs($organizer)
            ->test(DashboardPenarikanIndex::class)
            ->set('amount', 500000)
            ->call('save')
            ->assertHasNoErrors();

        $penarikan = Penarikan::where('uid_user', $organizer->uid)->first();
        $this->assertNotNull($penarikan);
        $this->assertSame('BANK BCA', $penarikan->owner_bank_name);
        $this->assertSame('1112223334', $penarikan->owner_bank_account_number);
        $this->assertSame('Owner Saat Pengajuan', $penarikan->owner_bank_account_holder);

        // Owner updates bank account in Admin settings
        Livewire::actingAs($admin)
            ->test(SettingIndex::class)
            ->set('bank_name', 'BANK MANDIRI')
            ->set('bank_account_number', '9998887776')
            ->set('bank_account_holder', 'Owner Baru')
            ->call('updateOwnerBankAccount')
            ->assertHasNoErrors();

        // Existing pending invoice still shows the snapshotted Owner bank account
        $this->actingAs($organizer)
            ->get('/invoice/'.$penarikan->uid)
            ->assertOk()
            ->assertSee('Owner Saat Pengajuan')
            ->assertSee('BANK BCA')
            ->assertSee('1112223334')
            ->assertDontSee('Owner Baru');
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Admin\PenarikanIndex;
use App\Livewire\Admin\SettingIndex;
use App\Models\Penarikan;
use App\Models\PlatformLegalProfile;
use App\Models\User;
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
}

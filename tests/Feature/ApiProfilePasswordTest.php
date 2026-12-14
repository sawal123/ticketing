<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApiProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_returns_email_and_user_profile_fields(): void
    {
        $penyewa = $this->createScannerUser([
            'name' => 'Sawalinto',
            'email' => 'sawalinto@example.test',
            'role' => 'penyewa',
            'gambar' => 'avatar-sawal.jpg',
            'password' => Hash::make('Secret123!'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'sawalinto@example.test',
            'password' => 'Secret123!',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'uid' => $penyewa->uid,
                        'name' => 'Sawalinto',
                        'email' => 'sawalinto@example.test',
                        'role' => 'penyewa',
                        'parent_uid' => null,
                        'owner_uid' => $penyewa->uid,
                        'owner_name' => 'Sawalinto',
                        'gambar' => 'avatar-sawal.jpg',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['user', 'token'],
            ]);
    }

    public function test_get_profile_returns_authenticated_penyewa_data(): void
    {
        $penyewa = $this->createScannerUser([
            'name' => 'Sawalinto',
            'email' => 'sawalinto@example.test',
            'role' => 'penyewa',
            'gambar' => 'foto.jpg',
        ]);
        $token = $penyewa->createToken('scanner-app-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'data' => [
                    'uid' => $penyewa->uid,
                    'name' => 'Sawalinto',
                    'email' => 'sawalinto@example.test',
                    'role' => 'penyewa',
                    'parent_uid' => null,
                    'owner_uid' => $penyewa->uid,
                    'owner_name' => 'Sawalinto',
                    'gambar' => 'foto.jpg',
                ],
            ]);
    }

    public function test_get_profile_returns_authenticated_staff_data_with_owner_info(): void
    {
        $owner = $this->createScannerUser([
            'name' => 'Owner Gotik',
            'email' => 'owner@example.test',
            'role' => 'penyewa',
        ]);
        $staff = $this->createScannerUser([
            'name' => 'Petugas Gate 1',
            'email' => 'staff@example.test',
            'role' => 'staff',
            'parent_uid' => $owner->uid,
            'gambar' => 'staff.png',
        ]);
        $token = $staff->createToken('scanner-app-token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'data' => [
                    'uid' => $staff->uid,
                    'name' => 'Petugas Gate 1',
                    'email' => 'staff@example.test',
                    'role' => 'staff',
                    'parent_uid' => $owner->uid,
                    'owner_uid' => $owner->uid,
                    'owner_name' => 'Owner Gotik',
                    'gambar' => 'staff.png',
                ],
            ]);
    }

    public function test_unauthenticated_request_to_profile_endpoints_returns_401(): void
    {
        $this->getJson('/api/profile')->assertStatus(401);
        $this->putJson('/api/profile', ['name' => 'Baru'])->assertStatus(401);
        $this->postJson('/api/profile/password', [
            'current_password' => 'Password123',
            'new_password' => 'NewPassword123',
            'new_password_confirmation' => 'NewPassword123',
        ])->assertStatus(401);
    }

    public function test_non_scanner_roles_cannot_access_scanner_profile_endpoints(): void
    {
        $buyer = $this->createScannerUser(['role' => 'user']);
        $token = $buyer->createToken('test-token')->plainTextToken;

        $this->withToken($token)->getJson('/api/profile')->assertStatus(403);
        $this->withToken($token)->putJson('/api/profile', ['name' => 'Blocked'])->assertStatus(403);
        $this->withToken($token)->postJson('/api/profile/password', [
            'current_password' => 'Password123',
            'new_password' => 'NewPassword123',
            'new_password_confirmation' => 'NewPassword123',
        ])->assertStatus(403);
    }

    public function test_put_profile_updates_name_without_requiring_phone_and_ignores_disallowed_fields(): void
    {
        $penyewa = $this->createScannerUser([
            'name' => 'Nama Lama',
            'email' => 'tetap@example.test',
            'nomor' => '081234567890',
            'role' => 'penyewa',
            'gambar' => 'awal.jpg',
        ]);
        $originalUid = $penyewa->uid;
        $token = $penyewa->createToken('scanner-app-token')->plainTextToken;

        $response = $this->withToken($token)->putJson('/api/profile', [
            'name' => '  Nama Baru  ',
            'role' => 'admin',
            'uid' => 'hacked-uid',
            'parent_uid' => 'hacked-parent',
            'gambar' => 'hacked.jpg',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Profil berhasil diperbarui.',
                'data' => [
                    'uid' => $originalUid,
                    'name' => 'Nama Baru',
                    'email' => 'tetap@example.test',
                    'role' => 'penyewa',
                    'parent_uid' => null,
                    'gambar' => 'awal.jpg',
                ],
            ]);

        $fresh = $penyewa->fresh();
        $this->assertSame('Nama Baru', $fresh->name);
        $this->assertSame('tetap@example.test', $fresh->email);
        $this->assertSame('081234567890', $fresh->nomor);
        $this->assertSame('penyewa', $fresh->role);
        $this->assertSame($originalUid, $fresh->uid);
        $this->assertNull($fresh->parent_uid);
        $this->assertSame('awal.jpg', $fresh->gambar);
    }

    public function test_put_profile_rejects_email_change_on_server(): void
    {
        $penyewa = $this->createScannerUser([
            'name' => 'Nama Lama',
            'email' => 'asli@example.test',
            'role' => 'penyewa',
        ]);
        $token = $penyewa->createToken('scanner-app-token')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/profile', [
                'name' => 'Nama Baru',
                'email' => 'ganti@example.test',
            ])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonValidationErrors(['email']);

        $fresh = $penyewa->fresh();
        $this->assertSame('Nama Lama', $fresh->name);
        $this->assertSame('asli@example.test', $fresh->email);
    }

    public function test_put_profile_rejects_blank_name(): void
    {
        $penyewa = $this->createScannerUser([
            'name' => 'Nama Lama',
            'role' => 'penyewa',
        ]);
        $token = $penyewa->createToken('scanner-app-token')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/profile', [
                'name' => '   ',
            ])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonValidationErrors(['name']);

        $this->assertSame('Nama Lama', $penyewa->fresh()->name);
    }

    public function test_post_profile_password_updates_password_and_revokes_all_tokens(): void
    {
        $penyewa = $this->createScannerUser([
            'email' => 'gantipass@example.test',
            'role' => 'penyewa',
            'password' => Hash::make('OldPassword123'),
        ]);
        $currentToken = $penyewa->createToken('scanner-device-1')->plainTextToken;
        $otherDeviceToken = $penyewa->createToken('scanner-device-2')->plainTextToken;

        $this->assertSame(2, $penyewa->tokens()->count());

        $this->withToken($currentToken)
            ->postJson('/api/profile/password', [
                'current_password' => 'OldPassword123',
                'new_password' => 'NewPassword123',
                'new_password_confirmation' => 'NewPassword123',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $fresh = $penyewa->fresh();
        $this->assertTrue(Hash::check('NewPassword123', $fresh->password));
        $this->assertSame(0, $fresh->tokens()->count());

        // Clear auth guard cache so subsequent request re-authenticates via bearer token.
        $this->app['auth']->forgetGuards();

        $this->withToken($currentToken)->getJson('/api/profile')->assertStatus(401);
        $this->withToken($otherDeviceToken)->getJson('/api/profile')->assertStatus(401);

        // User can log in again with the new password.
        $this->postJson('/api/login', [
            'email' => 'gantipass@example.test',
            'password' => 'NewPassword123',
        ])->assertOk()->assertJson(['success' => true]);
    }

    public function test_post_profile_password_rejects_wrong_current_password(): void
    {
        $penyewa = $this->createScannerUser([
            'role' => 'penyewa',
            'password' => Hash::make('OldPassword123'),
        ]);
        $token = $penyewa->createToken('scanner-app-token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/profile/password', [
                'current_password' => 'WrongPassword123',
                'new_password' => 'NewPassword123',
                'new_password_confirmation' => 'NewPassword123',
            ])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonValidationErrors(['current_password']);

        $fresh = $penyewa->fresh();
        $this->assertTrue(Hash::check('OldPassword123', $fresh->password));
        $this->assertSame(1, $fresh->tokens()->count());
    }

    public function test_post_profile_password_validates_min_length_confirmation_and_difference(): void
    {
        $penyewa = $this->createScannerUser([
            'role' => 'penyewa',
            'password' => Hash::make('OldPassword123'),
        ]);
        $token = $penyewa->createToken('scanner-app-token')->plainTextToken;

        // Too short + mismatched confirmation
        $this->withToken($token)
            ->postJson('/api/profile/password', [
                'current_password' => 'OldPassword123',
                'new_password' => 'short',
                'new_password_confirmation' => 'different',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['new_password']);

        // Same as current password
        $this->withToken($token)
            ->postJson('/api/profile/password', [
                'current_password' => 'OldPassword123',
                'new_password' => 'OldPassword123',
                'new_password_confirmation' => 'OldPassword123',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['new_password']);

        $this->assertSame(1, $penyewa->fresh()->tokens()->count());
    }

    private function createScannerUser(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Scanner User',
            'email' => fake()->unique()->safeEmail(),
            'role' => 'penyewa',
            'gambar' => 'default.jpg',
            'nomor' => '08123456789',
            'birthday' => '2000-01-01',
            'alamat' => 'Alamat',
            'kota' => 'Jakarta',
            'gender' => 'pria',
            'password' => Hash::make('Password123'),
        ], $overrides));
    }
}

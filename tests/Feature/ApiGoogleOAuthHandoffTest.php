<?php

namespace Tests\Feature;

use App\Models\OAuthExchangeCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class ApiGoogleOAuthHandoffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.scanner_origin' => 'https://scan.go-tik.com']);
    }

    public function test_redirect_to_google_with_app_scan_stores_session_marker_and_clears_when_absent(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->twice()
            ->andReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider);

        $this->get('/auth/google?app=scan&redirect=/evil-ignored')
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth')
            ->assertSessionHas('google_oauth_app', 'scan')
            ->assertSessionMissing('url.intended');

        $this->get('/auth/google')
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth')
            ->assertSessionMissing('google_oauth_app');
    }

    public function test_scan_callback_issues_hashed_single_use_code_and_redirects_to_scan_origin(): void
    {
        $penyewa = $this->createUser([
            'name' => 'Sawalinto',
            'email' => 'sawalinto@example.test',
            'role' => 'penyewa',
            'google_id' => null,
            'gambar' => 'avatar.jpg',
        ]);

        $socialiteUser = $this->makeSocialiteUser(
            id: 'google-sub-123',
            name: 'Sawalinto Google',
            email: 'sawalinto@example.test',
            emailVerified: true,
        );

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->withSession(['google_oauth_app' => 'scan'])
            ->get('/auth/google/callback');

        $location = $response->headers->get('Location');
        $this->assertNotNull($location);
        $this->assertStringStartsWith('https://scan.go-tik.com/auth/callback?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $plainCode = $query['code'] ?? '';
        $this->assertNotEmpty($plainCode);

        $record = OAuthExchangeCode::first();
        $this->assertNotNull($record);
        $this->assertSame(hash('sha256', $plainCode), $record->code_hash);
        $this->assertNotSame($plainCode, $record->code_hash);
        $this->assertSame($penyewa->id, $record->user_id);
        $this->assertSame('scan', $record->app);
        $this->assertNull($record->used_at);
        $this->assertTrue($record->expires_at->isFuture());

        // Links google_id without leaving a web session on go-tik.com
        $this->assertSame('google-sub-123', $penyewa->fresh()->google_id);
        $this->assertGuest();

        // Exchange code returns bearer token and user payload matching /api/login
        $exchangeResponse = $this->postJson('/api/auth/google/exchange', [
            'code' => $plainCode,
        ]);

        $exchangeResponse->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil!',
                'data' => [
                    'user' => [
                        'uid' => $penyewa->uid,
                        'name' => 'Sawalinto',
                        'email' => 'sawalinto@example.test',
                        'role' => 'penyewa',
                        'parent_uid' => null,
                        'owner_uid' => $penyewa->uid,
                        'owner_name' => 'Sawalinto',
                        'gambar' => 'avatar.jpg',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['user', 'token'],
            ]);

        $token = $exchangeResponse->json('data.token');
        $this->assertNotEmpty($token);

        // Token works against protected scanner API routes
        $this->withToken($token)->postJson('/api/logout')->assertOk()->assertJson(['success' => true]);

        // Reusing the same one-time code returns 401
        $this->postJson('/api/auth/google/exchange', ['code' => $plainCode])
            ->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Code sudah digunakan.',
            ]);
    }

    public function test_scan_callback_allows_linked_staff_and_exchange_includes_owner_details(): void
    {
        $owner = $this->createUser([
            'name' => 'Owner Event',
            'email' => 'owner@example.test',
            'role' => 'penyewa',
        ]);
        $staff = $this->createUser([
            'name' => 'Staff Gate',
            'email' => 'staff@example.test',
            'role' => 'staff',
            'parent_uid' => $owner->uid,
            'google_id' => 'google-staff-1',
        ]);

        $socialiteUser = $this->makeSocialiteUser(
            id: 'google-staff-1',
            name: 'Staff Gate',
            email: 'staff@example.test',
        );

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->withSession(['google_oauth_app' => 'scan'])
            ->get('/auth/google/callback');

        $location = $response->headers->get('Location');
        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);

        $this->postJson('/api/auth/google/exchange', ['code' => $query['code']])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'uid' => $staff->uid,
                        'email' => 'staff@example.test',
                        'role' => 'staff',
                        'parent_uid' => $owner->uid,
                        'owner_uid' => $owner->uid,
                        'owner_name' => 'Owner Event',
                    ],
                ],
            ]);
    }

    public function test_scan_callback_rejects_unregistered_email_without_auto_register(): void
    {
        $socialiteUser = $this->makeSocialiteUser(
            id: 'google-new-999',
            name: 'Orang Baru',
            email: 'belumdaftar@example.test',
        );

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->withSession(['google_oauth_app' => 'scan'])
            ->get('/auth/google/callback')
            ->assertRedirect('https://scan.go-tik.com/login?error=account_not_registered');

        $this->assertDatabaseMissing('users', ['email' => 'belumdaftar@example.test']);
        $this->assertDatabaseCount('oauth_exchange_codes', 0);
    }

    public function test_scan_callback_rejects_non_scanner_role_and_unlinked_staff(): void
    {
        $buyer = $this->createUser([
            'email' => 'buyer@example.test',
            'role' => 'user',
            'google_id' => 'google-buyer-1',
        ]);
        $unlinkedStaff = $this->createUser([
            'email' => 'unlinked@example.test',
            'role' => 'staff',
            'parent_uid' => null,
            'google_id' => 'google-staff-unlinked',
        ]);

        $provider1 = Mockery::mock(Provider::class);
        $provider1->shouldReceive('user')->once()->andReturn(
            $this->makeSocialiteUser('google-buyer-1', 'Buyer', $buyer->email)
        );
        $provider2 = Mockery::mock(Provider::class);
        $provider2->shouldReceive('user')->once()->andReturn(
            $this->makeSocialiteUser('google-staff-unlinked', 'Staff', $unlinkedStaff->email)
        );

        Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($provider1, $provider2);

        $this->withSession(['google_oauth_app' => 'scan'])
            ->get('/auth/google/callback')
            ->assertRedirect('https://scan.go-tik.com/login?error=forbidden_role');

        $this->withSession(['google_oauth_app' => 'scan'])
            ->get('/auth/google/callback')
            ->assertRedirect('https://scan.go-tik.com/login?error=staff_unlinked');

        $this->assertDatabaseCount('oauth_exchange_codes', 0);
    }

    public function test_scan_callback_rejects_unverified_google_email_before_linking(): void
    {
        $penyewa = $this->createUser([
            'email' => 'target@example.test',
            'role' => 'penyewa',
            'google_id' => null,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn(
            $this->makeSocialiteUser('google-spoof', 'Spoof', 'target@example.test', emailVerified: false)
        );
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->withSession(['google_oauth_app' => 'scan'])
            ->get('/auth/google/callback')
            ->assertRedirect('https://scan.go-tik.com/login?error=email_not_verified');

        $this->assertNull($penyewa->fresh()->google_id);
        $this->assertDatabaseCount('oauth_exchange_codes', 0);
    }

    public function test_scan_callback_handles_access_denied_and_state_mismatch(): void
    {
        $this->withSession(['google_oauth_app' => 'scan'])
            ->get('/auth/google/callback?error=access_denied')
            ->assertRedirect('https://scan.go-tik.com/login?error=access_denied');

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException('Invalid state'));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->withSession(['google_oauth_app' => 'scan'])
            ->get('/auth/google/callback?code=fake&state=bad')
            ->assertRedirect('https://scan.go-tik.com/login?error=state_mismatch');
    }

    public function test_exchange_rejects_expired_unknown_and_role_changed_codes(): void
    {
        $penyewa = $this->createUser(['role' => 'penyewa']);

        $expiredPlain = Str::random(64);
        OAuthExchangeCode::create([
            'code_hash' => hash('sha256', $expiredPlain),
            'user_id' => $penyewa->id,
            'app' => 'scan',
            'expires_at' => now()->subSecond(),
        ]);

        $this->postJson('/api/auth/google/exchange', ['code' => $expiredPlain])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->postJson('/api/auth/google/exchange', ['code' => Str::random(64)])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->postJson('/api/auth/google/exchange', ['code' => 'short'])
            ->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['code']);

        // Role downgraded after code was issued -> 403 at exchange time
        $validPlain = Str::random(64);
        OAuthExchangeCode::create([
            'code_hash' => hash('sha256', $validPlain),
            'user_id' => $penyewa->id,
            'app' => 'scan',
            'expires_at' => now()->addSeconds(60),
        ]);
        $penyewa->update(['role' => 'user']);

        $this->postJson('/api/auth/google/exchange', ['code' => $validPlain])
            ->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    public function test_regular_web_google_callback_still_logs_in_and_auto_registers_buyer(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn(
            $this->makeSocialiteUser('google-web-1', 'Web Buyer', 'webbuyer@example.test')
        );
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get('/auth/google/callback')
            ->assertRedirect('/');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'webbuyer@example.test',
            'role' => User::USER_ROLE,
            'google_id' => 'google-web-1',
        ]);
        $this->assertDatabaseCount('oauth_exchange_codes', 0);
    }

    private function makeSocialiteUser(
        string $id,
        string $name,
        string $email,
        bool $emailVerified = true
    ): SocialiteUser {
        $user = new SocialiteUser;
        $user->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'avatar' => 'https://example.test/avatar.png',
        ]);
        $user->setRaw([
            'sub' => $id,
            'email' => $email,
            'email_verified' => $emailVerified,
        ]);

        return $user;
    }

    private function createUser(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Test User',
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

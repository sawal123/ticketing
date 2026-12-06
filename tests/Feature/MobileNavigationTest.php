<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Landing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class MobileNavigationTest extends TestCase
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

    private function createPublicEvent(): Event
    {
        $organizer = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Organizer Test',
            'email' => 'org-'.Str::random(6).'@example.com',
            'password' => Hash::make('password'),
            'role' => 'penyewa',
            'status' => 'active',
        ]);

        $category = Category::forceCreate([
            'name' => 'Olahraga',
            'slug' => 'olahraga',
        ]);

        return Event::forceCreate([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $organizer->uid,
            'event' => 'Fun Run 2026',
            'alamat' => 'Kabanjahe',
            'slug' => 'fun-run-2026',
            'tanggal' => '2026-12-12',
            'cover' => 'cover.jpg',
            'deskripsi' => 'Fun run event',
            'map' => 'https://maps.google.com',
            'fee' => 0,
            'status' => 'active',
        ]);
    }

    public function test_guest_sees_mobile_bottom_navigation_on_ticket_page(): void
    {
        $event = $this->createPublicEvent();

        $response = $this->get('/ticket/'.$event->slug);

        $response->assertOk()
            ->assertSee('class="mobile-bottom-nav"', false)
            ->assertSee('Beranda')
            ->assertSee('Jual Tiket')
            ->assertSee('Pesanan')
            ->assertSee('Bantuan')
            ->assertSee('Sign In');
    }

    public function test_authenticated_user_sees_profile_and_more_offcanvas_with_logout_in_mobile_nav(): void
    {
        $event = $this->createPublicEvent();
        $buyer = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Buyer Test',
            'email' => 'buyer-'.Str::random(6).'@example.com',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 'active',
        ]);

        $response = $this->actingAs($buyer)->get('/ticket/'.$event->slug);

        $response->assertOk()
            ->assertSee('class="mobile-bottom-nav"', false)
            ->assertSee('Tiket Saya')
            ->assertSee('href="'.url('/profile').'"', false)
            ->assertSee('<span class="mbn-label">Profil</span>', false)
            ->assertSee('<span class="mbn-label">Lainnya</span>', false)
            ->assertSee('id="mobileMoreOffcanvas"', false)
            ->assertSee('mobile-more-handle', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Keluar');
    }
}

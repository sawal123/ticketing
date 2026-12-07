<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\EventCreate;
use App\Livewire\Dashboard\EventIndex;
use App\Models\Event;
use App\Models\Landing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardEventCreateLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_state_buat_event_baru_button_links_to_dashboard_event_create(): void
    {
        $organizer = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'EO Test',
            'email' => 'eo-'.Str::random(6).'@example.com',
            'password' => Hash::make('password'),
            'role' => 'penyewa',
            'status' => 'active',
        ]);

        Livewire::actingAs($organizer)
            ->test(EventIndex::class)
            ->assertSee('Buat Event Baru')
            ->assertSee('href="'.route('dashboard.event.create').'"', false)
            ->assertDontSee('/dashboard/event/addEvent', false);
    }

    public function test_event_create_hides_dokumen_penyelenggara_when_skema_ringan_selected(): void
    {
        Cache::flush();

        Landing::create([
            'description' => 'Gotik Ticketing',
            'keyword' => 'gotik',
            'logo' => 'logo.png',
            'icon' => 'icon.png',
            'lite_mou_enabled' => true,
            'lite_mou_max_tickets' => 500,
        ]);

        $organizer = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'EO Test',
            'email' => 'eo-'.Str::random(6).'@example.com',
            'password' => Hash::make('password'),
            'role' => 'penyewa',
            'status' => 'active',
        ]);

        Livewire::actingAs($organizer)
            ->test(EventCreate::class)
            ->assertSet('mou_tier', Event::MOU_TIER_FULL)
            ->assertSee('Dokumen Penyelenggara')
            ->set('mou_tier', Event::MOU_TIER_LITE)
            ->assertDontSee('Dokumen Penyelenggara')
            ->set('mou_tier', Event::MOU_TIER_FULL)
            ->assertSee('Dokumen Penyelenggara');
    }
}

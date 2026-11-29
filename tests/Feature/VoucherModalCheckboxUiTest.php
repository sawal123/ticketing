<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Dashboard\VoucherIndex;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class VoucherModalCheckboxUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([GlobalDataMiddleware::class, LogActivityMiddleware::class]);
        View::share('logo', [(object) ['logo' => '', 'icon' => '']]);
        View::share('seo', [(object) ['keyword' => 'Test', 'description' => 'Test']]);
    }

    private function createTenant(): User
    {
        return User::factory()->create([
            'uid' => (string) Str::uuid(),
            'name' => 'Voucher Tenant',
            'email' => fake()->unique()->safeEmail(),
            'role' => 'penyewa',
            'gambar' => '-',
            'nomor' => '08123456789',
            'birthday' => '2000-01-01',
            'alamat' => 'Alamat',
            'kota' => 'Jakarta',
            'gender' => 'pria',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_voucher_modal_renders_enhanced_checkbox_ui_for_dark_mode_and_padding(): void
    {
        $user = $this->createTenant();

        Event::create([
            'uid' => (string) Str::uuid(),
            'user_uid' => $user->uid,
            'event' => 'Music Fest 2026',
            'alamat' => 'Jakarta',
            'tanggal' => now()->addDay()->format('Y-m-d H:i'),
            'status' => 'active',
            'cover' => 'cover.jpg',
            'fee' => 0,
            'deskripsi' => 'Event',
            'map' => 'https://example.test/map',
            'pajak' => 0,
            'start_sale' => now()->format('Y-m-d H:i:s'),
            'slug' => 'music-fest-2026-'.Str::random(5),
            'konfirmasi' => '1',
        ]);

        $component = Livewire::actingAs($user)
            ->test(VoucherIndex::class);

        $component->assertSeeHtml('checkbox-card')
            ->assertSeeHtml('checkbox-input')
            ->assertSeeHtml('mr-3.5')
            ->assertSeeHtml('p-4')
            ->assertSeeHtml('dark:border-slate-600')
            ->assertSeeHtml('dark:bg-slate-700/60')
            ->assertSeeHtml('dark:bg-slate-800')
            ->assertSeeHtml('wire:model="allow_promo_tickets"')
            ->assertSee('Voucher dapat digunakan untuk harga promo');
    }

    public function test_voucher_modal_allows_toggling_promo_ticket_checkbox(): void
    {
        $user = $this->createTenant();

        Livewire::actingAs($user)
            ->test(VoucherIndex::class)
            ->set('allow_promo_tickets', true)
            ->assertSet('allow_promo_tickets', true)
            ->set('allow_promo_tickets', false)
            ->assertSet('allow_promo_tickets', false);
    }
}

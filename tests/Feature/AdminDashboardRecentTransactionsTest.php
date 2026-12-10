<?php

namespace Tests\Feature;

use App\Livewire\Admin\DashboardDemo;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardRecentTransactionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_five_latest_transactions_and_functional_detail_modal(): void
    {
        $admin = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Admin User',
            'email' => 'admin-'.Str::random(6).'@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $organizer = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'EO User',
            'email' => 'eo-'.Str::random(6).'@example.com',
            'password' => Hash::make('password'),
            'role' => 'penyewa',
            'status' => 'active',
        ]);

        $category = Category::forceCreate([
            'name' => 'Musik',
            'slug' => 'musik-'.Str::random(5),
        ]);

        $event = Event::forceCreate([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $organizer->uid,
            'event' => 'Konser Dashboard',
            'alamat' => 'Medan',
            'slug' => 'konser-dashboard-'.Str::random(5),
            'tanggal' => '2026-12-20',
            'cover' => 'cover.jpg',
            'deskripsi' => 'Event test',
            'map' => 'https://maps.google.com',
            'fee' => 0,
            'status' => 'active',
        ]);

        for ($i = 1; $i <= 7; $i++) {
            $uid = (string) Str::uuid();
            Cart::forceCreate([
                'uid' => $uid,
                'user_uid' => null,
                'is_guest' => true,
                'event_uid' => $event->uid,
                'invoice' => 'INV-DASH-'.$i,
                'status' => Cart::STATUS_SUCCESS,
                'payment_type' => 'qris',
                'ticket_holder_name' => 'Pembeli '.$i,
                'ticket_recipient_email' => 'pembeli'.$i.'@example.com',
                'internet_fee' => 3900,
                'gross_amount' => 103900,
            ]);

            $trx = Transaction::create([
                'uid' => $uid,
                'user_uid' => null,
                'event_uid' => $event->uid,
                'amount' => '103900',
                'gross_amount' => 103900,
                'invoice' => 'INV-DASH-'.$i,
                'payment_type' => 'qris',
                'status_transaksi' => 'SUCCESS',
            ]);
            $trx->created_at = now()->subMinutes(10 - $i);
            $trx->save();
        }

        Livewire::actingAs($admin)
            ->test(DashboardDemo::class)
            ->assertViewHas('recentTransactions', fn ($items) => $items->count() === 5)
            ->assertSee('Pembeli 7')
            ->assertSee('Pembeli 3')
            ->assertDontSee('Pembeli 1')
            ->assertSee('open-dashboard-trx-detail', false)
            ->assertSee('dashboard-trx-detail-modal', false);
    }
}

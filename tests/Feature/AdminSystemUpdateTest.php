<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Admin\SystemUpdateIndex;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSystemUpdateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('cache.default', 'array');
        Config::set('queue.default', 'sync');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createSchema();
        $this->withoutMiddleware([GlobalDataMiddleware::class, LogActivityMiddleware::class]);

        $defaultLanding = [(object) ['logo' => '', 'icon' => '', 'keyword' => '', 'description' => '']];
        View::share([
            'user' => null,
            'csrfToken' => 'test-csrf',
            'cari' => null,
            'logo' => $defaultLanding,
            'seo' => $defaultLanding,
            'contact' => collect(),
            'sidebarActiveEvents' => collect(),
        ]);
    }

    public function test_admin_can_access_system_update_page_and_see_v2_release_notes(): void
    {
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAs($admin);

        Livewire::test(SystemUpdateIndex::class)
            ->assertSee('Gotik Hybrid Engine v2.0')
            ->assertSee('Release Notes')
            ->assertSee('Hybrid POS Engine')
            ->assertSee('Gate Scan Guard')
            ->assertSee('Guest Fast Checkout')
            ->assertSee('MOU Legal v2.0')
            ->assertSee('Kalkulasi Biaya Layanan Kustom')
            ->assertSee('Dukungan Kode Promo')
            ->assertSee('Pemisahan Metrik Finansial');

        $response = $this->get('/admin/system-update');
        $response->assertStatus(200);
        $response->assertSee('Gotik Hybrid Engine v2.0');
    }

    public function test_non_admin_cannot_access_system_update_page(): void
    {
        $penyewa = $this->createUser(['role' => 'penyewa']);

        $this->actingAs($penyewa);
        $response = $this->get('/admin/system-update');
        $this->assertTrue(in_array($response->getStatusCode(), [302, 403], true));

        auth()->logout();
        $guestResponse = $this->get('/admin/system-update');
        $this->assertTrue(in_array($guestResponse->getStatusCode(), [302, 401, 403], true));
    }

    public function test_sidebar_displays_hybrid_engine_v2_and_admin_update_link(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $this->actingAs($admin);

        $adminView = $this->view('layouts.partials.sidebar', [
            'sidebarActiveEvents' => collect(),
        ]);
        $adminView->assertSee('Hybrid Engine v2.0');
        $adminView->assertSee(route('admin.system-update'));

        $adminSidebar = $this->view('admin.sidebar');
        $adminSidebar->assertSee('Hybrid Engine v2.0');
        $adminSidebar->assertSee(route('admin.system-update'));

        $penyewa = $this->createUser(['role' => 'penyewa']);
        $this->actingAs($penyewa);

        $penyewaView = $this->view('layouts.partials.sidebar', [
            'sidebarActiveEvents' => collect(),
        ]);
        $penyewaView->assertSee('Hybrid Engine v2.0');
    }

    protected function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'User '.Str::random(5),
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ], $overrides));
    }

    protected function createSchema(): void
    {
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('uid');
            $table->string('user_uid')->nullable();
            $table->string('parent_uid')->nullable();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->string('nomor')->nullable();
            $table->string('birthday')->nullable();
            $table->string('alamat')->nullable();
            $table->string('kota')->nullable();
            $table->string('gender')->nullable();
            $table->string('gambar')->nullable();
            $table->string('role')->default('user');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('events', function ($table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->string('user_uid')->nullable();
            $table->string('event')->nullable();
            $table->string('status')->default('active');
            $table->string('konfirmasi')->nullable();
            $table->string('cover')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}

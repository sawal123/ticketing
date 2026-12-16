<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Admin\OrganizerApplicationIndex;
use App\Mail\OrganizerApplicationAdminNotificationMail;
use App\Mail\OrganizerApplicationApprovedMail;
use App\Mail\OrganizerApplicationReceivedMail;
use App\Models\OrganizerApplication;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OrganizerPartnershipTest extends TestCase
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
            'contactus' => collect(),
        ]);
    }

    public function test_public_can_view_and_submit_organizer_partnership_application(): void
    {
        Mail::fake();

        $this->get('/')
            ->assertOk()
            ->assertSee('Jual Tiket Kamu!')
            ->assertSee(route('organizer.partnership'));

        $this->get('/jual-tiket')
            ->assertOk()
            ->assertSee('Formulir Pengajuan Kerja Sama Event')
            ->assertSee('Verifikasi Keamanan (Anti-Bot)')
            ->assertSee(session('partnership_captcha_question').' = ?');

        $captchaAnswer = session('partnership_captcha_answer');
        $this->assertNotEmpty($captchaAnswer);

        $this->followingRedirects()->post('/jual-tiket', [
            'organizer_name' => 'Medan Live Fest',
            'pic_name' => 'Andi Pratama',
            'email' => 'Andi@MedanLive.id',
            'phone' => '081234567890',
            'event_name' => 'Medan Sound 2026',
            'event_category' => 'Konser & Festival',
            'event_date' => '2026-12-20',
            'city' => 'Medan',
            'estimated_tickets' => 2500,
            'notes' => 'Instagram @medansound',
            'captcha_answer' => $captchaAnswer,
            'status' => 'approved', // spoofed status must be ignored
        ])->assertOk()
            ->assertSee('id="partnershipSuccessModal"', false)
            ->assertSee('Pengajuan Berhasil Dikirim!')
            ->assertSee('Pengajuan kerja sama Anda berhasil dikirim!');

        $app = OrganizerApplication::first();
        $this->assertNotNull($app);
        $this->assertSame('andi@medanlive.id', $app->email);
        $this->assertSame(OrganizerApplication::STATUS_PENDING, $app->status);

        Mail::assertSent(OrganizerApplicationReceivedMail::class, function (OrganizerApplicationReceivedMail $mail) use ($app) {
            return $mail->hasTo($app->email) && $mail->application->uid === $app->uid;
        });

        Mail::assertSent(OrganizerApplicationAdminNotificationMail::class, function (OrganizerApplicationAdminNotificationMail $mail) use ($app) {
            return $mail->hasTo('gotikevent@gmail.com')
                && $mail->application->uid === $app->uid
                && str_contains($mail->render(), 'Medan Sound 2026')
                && str_contains($mail->render(), 'Andi Pratama');
        });
    }

    public function test_partnership_submission_rejects_wrong_captcha_and_blocks_replay(): void
    {
        Mail::fake();

        $this->get('/jual-tiket')->assertOk();
        $validAnswer = (int) session('partnership_captcha_answer');
        $wrongAnswer = (string) ($validAnswer + 5);

        $payload = [
            'organizer_name' => 'Bot EO',
            'pic_name' => 'Bot PIC',
            'email' => 'bot@example.com',
            'phone' => '081234567890',
            'event_name' => 'Bot Fest',
            'event_category' => 'Konser & Festival',
            'city' => 'Jakarta',
        ];

        $this->from('/jual-tiket')
            ->post('/jual-tiket', array_merge($payload, ['captcha_answer' => $wrongAnswer]))
            ->assertRedirect('/jual-tiket')
            ->assertSessionHasErrors('captcha_answer');

        // Replaying the old captcha answer after failed attempt must still fail without visiting GET /jual-tiket
        $this->from('/jual-tiket')
            ->post('/jual-tiket', array_merge($payload, ['captcha_answer' => (string) $validAnswer]))
            ->assertRedirect('/jual-tiket')
            ->assertSessionHasErrors('captcha_answer');

        $this->assertDatabaseCount('organizer_applications', 0);
        Mail::assertNothingSent();
    }

    public function test_partnership_submission_blocks_filled_honeypot(): void
    {
        Mail::fake();

        $this->get('/jual-tiket')->assertOk();
        $validAnswer = (string) session('partnership_captcha_answer');

        $this->from('/jual-tiket')
            ->post('/jual-tiket', [
                'organizer_name' => 'Spam Bot EO',
                'pic_name' => 'Spam PIC',
                'email' => 'spam@example.com',
                'phone' => '081234567890',
                'event_name' => 'Spam Event',
                'event_category' => 'Lainnya',
                'city' => 'Bandung',
                'captcha_answer' => $validAnswer,
                'website' => 'https://spam-bot.invalid',
            ])
            ->assertRedirect('/jual-tiket')
            ->assertSessionHasErrors('captcha_answer');

        $this->assertDatabaseCount('organizer_applications', 0);
        Mail::assertNothingSent();
    }

    public function test_non_admin_cannot_access_or_approve_organizer_applications(): void
    {
        $penyewa = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Penyewa',
            'email' => 'penyewa@example.com',
            'password' => Hash::make('password'),
            'role' => 'penyewa',
        ]);

        $this->actingAs($penyewa);

        Livewire::test(OrganizerApplicationIndex::class)
            ->assertForbidden();
    }

    public function test_admin_can_approve_and_create_penyewa_account_or_reject_application(): void
    {
        Mail::fake();

        $admin = User::create([
            'uid' => (string) Str::uuid(),
            'name' => 'Admin Gotik',
            'email' => 'admin@gotik.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $newOrgApp = OrganizerApplication::create([
            'uid' => (string) Str::uuid(),
            'organizer_name' => 'Indie Sound EO',
            'pic_name' => 'Budi',
            'email' => 'new-eo@example.com',
            'phone' => '081111222333',
            'event_name' => 'Indie Night',
            'event_category' => 'Konser & Festival',
            'city' => 'Bandung',
            'status' => OrganizerApplication::STATUS_PENDING,
        ]);

        $rejectApp = OrganizerApplication::create([
            'uid' => (string) Str::uuid(),
            'organizer_name' => 'Spam EO',
            'pic_name' => 'Anon',
            'email' => 'spam@example.com',
            'phone' => '089999888777',
            'event_name' => 'Fake Event',
            'event_category' => 'Lainnya',
            'city' => 'Jakarta',
            'status' => OrganizerApplication::STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        Livewire::test(OrganizerApplicationIndex::class)
            ->call('approve', $newOrgApp->uid)
            ->assertHasNoErrors();

        $newOrgApp->refresh();
        $this->assertSame(OrganizerApplication::STATUS_APPROVED, $newOrgApp->status);
        $this->assertNotNull($newOrgApp->created_user_uid);

        $createdUser = User::where('uid', $newOrgApp->created_user_uid)->first();
        $this->assertNotNull($createdUser);
        $this->assertSame('penyewa', $createdUser->role);

        Mail::assertSent(OrganizerApplicationApprovedMail::class, function (OrganizerApplicationApprovedMail $mail) use ($newOrgApp) {
            return $mail->application->uid === $newOrgApp->uid && filled($mail->temporaryPassword);
        });

        Livewire::test(OrganizerApplicationIndex::class)
            ->call('openRejectModal', $rejectApp->uid)
            ->set('adminNotes', 'Data event belum lengkap.')
            ->call('reject')
            ->assertHasNoErrors();

        $rejectApp->refresh();
        $this->assertSame(OrganizerApplication::STATUS_REJECTED, $rejectApp->status);
        $this->assertSame('Data event belum lengkap.', $rejectApp->admin_notes);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->string('role')->default('user');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('sliders', function (Blueprint $table) {
            $table->id();
            $table->string('gambar')->nullable();
            $table->string('url')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('uid')->unique();
            $table->string('user_uid');
            $table->string('event');
            $table->string('alamat')->nullable();
            $table->string('tanggal')->nullable();
            $table->string('status')->default('active');
            $table->string('cover')->nullable();
            $table->string('slug')->unique();
            $table->string('konfirmasi')->default('1');
            $table->boolean('show_on_landing')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('hargas', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->nullable();
            $table->string('event_uid');
            $table->string('kategori');
            $table->string('harga');
            $table->integer('qty')->default(0);
            $table->integer('sold_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->string('status')->default('active');
            $table->boolean('is_promo')->default(false);
            $table->string('promo_type')->nullable();
            $table->integer('promo_value')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('organizer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('organizer_name', 150);
            $table->string('pic_name', 150);
            $table->string('email', 191)->index();
            $table->string('phone', 30);
            $table->string('event_name', 200);
            $table->string('event_category', 80);
            $table->date('event_date')->nullable();
            $table->string('city', 120);
            $table->unsignedInteger('estimated_tickets')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->text('admin_notes')->nullable();
            $table->string('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('created_user_uid')->nullable();
            $table->timestamps();
        });
    }
}

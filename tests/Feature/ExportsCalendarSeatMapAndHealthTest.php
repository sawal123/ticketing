<?php

namespace Tests\Feature;

use App\Http\Middleware\GlobalDataMiddleware;
use App\Http\Middleware\LogActivityMiddleware;
use App\Livewire\Admin\PenarikanIndex as AdminPenarikanIndex;
use App\Livewire\Admin\QueueHealthIndex;
use App\Livewire\Admin\TransaksiIndex as AdminTransaksiIndex;
use App\Livewire\Dashboard\EventDetail as DashboardEventDetail;
use App\Livewire\Dashboard\PenarikanIndex as DashboardPenarikanIndex;
use App\Mail\EventReminderMail;
use App\Mail\MidtransPaymentNotification;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventSeat;
use App\Models\Harga;
use App\Models\HargaCart;
use App\Models\Penarikan;
use App\Models\User;
use App\Services\Events\EventCalendarService;
use App\Services\Tickets\EventSeatMapService;
use App\Services\Tickets\GateTokenService;
use App\Services\Tickets\TicketReservationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class ExportsCalendarSeatMapAndHealthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('gate-tokens.key', 'base64:'.base64_encode(str_repeat('t', 32)));
        View::share([
            'logo' => [(object) ['logo' => '', 'icon' => '']],
            'seo' => [(object) ['logo' => '', 'icon' => '', 'keyword' => '', 'description' => '']],
            'contact' => collect(),
            'contactus' => collect(),
            'cari' => null,
            'csrfToken' => 'test-csrf',
        ]);
        $this->withoutMiddleware([GlobalDataMiddleware::class, LogActivityMiddleware::class]);
    }

    public function test_organizer_and_admin_can_export_valid_xlsx_and_csv_with_ownership_and_role_guards(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa', ['name' => 'EO Konser Raya']);
        $otherOrganizer = $this->createUser('penyewa', ['name' => 'EO Lain']);
        $buyer = $this->createUser('user', ['name' => '=SUM(1+1) Pembeli']);

        $event = $this->createEvent($organizer, ['event' => 'Konser Nusantara 2026']);
        $harga = $this->createHarga($event, 50, 100000, 'VIP');

        $cart = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $event->uid,
            'invoice' => 'INV-XLSX-001',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'pajak' => 22000,
            'pajak_persen' => 11,
            'internet_fee' => 5000,
            'gross_amount' => 227000,
            'ticket_holder_name' => '=SUM(1+1) Pembeli',
            'ticket_recipient_email' => 'pembeli@example.com',
        ]);

        HargaCart::create([
            'uid' => $cart->uid,
            'event_uid' => $event->uid,
            'harga_id' => $harga->id,
            'kategori_harga' => 'VIP',
            'harga_ticket' => 100000,
            'quantity' => 2,
            'disc' => 0,
            'orderBy' => 1,
        ]);

        Penarikan::create([
            'uid' => (string) Str::uuid(),
            'uid_user' => $organizer->uid,
            'amount' => 50000,
            'note' => 'Pencairan tahap 1',
            'kwitansi' => 100000,
            'status' => Penarikan::STATUS_SUCCESS,
            'approved_at' => now(),
        ]);

        // Unauthorized EO cannot open or export another EO's event
        try {
            Livewire::actingAs($otherOrganizer)
                ->test(DashboardEventDetail::class, ['uid' => $event->uid]);
            $this->fail('Expected ModelNotFoundException for unauthorized organizer.');
        } catch (ModelNotFoundException) {
            $this->assertTrue(true);
        }

        // Authorized EO exports valid multi-sheet XLSX & CSV from EventDetail
        $this->actingAs($organizer);
        $eoDetailComponent = app(DashboardEventDetail::class);
        $eoDetailComponent->mount($event->uid);

        $eventXlsxResponse = $eoDetailComponent->exportXlsx();
        $xlsxBytes = $this->captureStreamedResponse($eventXlsxResponse);
        $sheets = $this->readXlsxSheets($xlsxBytes);

        $this->assertArrayHasKey('xl/worksheets/sheet1.xml', $sheets);
        $this->assertArrayHasKey('xl/worksheets/sheet2.xml', $sheets);
        $this->assertStringContainsString('INV-XLSX-001', $sheets['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('&apos;=SUM(1+1) Pembeli', $sheets['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('Konser Nusantara 2026', $sheets['xl/worksheets/sheet2.xml']);

        // EO Penarikan financial recap XLSX & CSV
        $eoWithdrawalComponent = app(DashboardPenarikanIndex::class);
        $eoWithdrawalXlsx = $this->readXlsxSheets($this->captureStreamedResponse($eoWithdrawalComponent->exportFinancialXlsx()));
        $this->assertStringContainsString('Sisa Saldo Dapat Ditarik', $eoWithdrawalXlsx['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('172000', $eoWithdrawalXlsx['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('Konser Nusantara 2026', $eoWithdrawalXlsx['xl/worksheets/sheet2.xml']);
        $this->assertStringContainsString('Pencairan tahap 1', $eoWithdrawalXlsx['xl/worksheets/sheet3.xml']);

        $eoWithdrawalCsv = $this->captureStreamedResponse($eoWithdrawalComponent->exportFinancialCsv());
        $this->assertStringContainsString('Konser Nusantara 2026', $eoWithdrawalCsv);

        // Non-admin blocked from Admin export components
        Livewire::actingAs($organizer)
            ->test(AdminTransaksiIndex::class)
            ->call('exportXlsx')
            ->assertForbidden();
        Livewire::actingAs($organizer)
            ->test(AdminPenarikanIndex::class)
            ->assertForbidden();

        // Admin exports filtered XLSX & CSV from TransaksiIndex & PenarikanIndex
        $this->actingAs($admin);
        $adminTxComponent = app(AdminTransaksiIndex::class);
        $adminTxComponent->search = 'INV-XLSX-001';
        $adminTxSheets = $this->readXlsxSheets($this->captureStreamedResponse($adminTxComponent->exportXlsx()));
        $this->assertStringContainsString('INV-XLSX-001', $adminTxSheets['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('Gross Dibayar Pembeli (SUCCESS)', $adminTxSheets['xl/worksheets/sheet2.xml']);

        $adminTxCsv = $this->captureStreamedResponse($adminTxComponent->exportCsv());
        $this->assertStringContainsString('INV-XLSX-001', $adminTxCsv);

        $adminWdComponent = app(AdminPenarikanIndex::class);
        $adminWdSheets = $this->readXlsxSheets($this->captureStreamedResponse($adminWdComponent->exportXlsx()));
        $this->assertStringContainsString('EO Konser Raya', $adminWdSheets['xl/worksheets/sheet1.xml']);
        $this->assertStringContainsString('SUCCESS', $adminWdSheets['xl/worksheets/sheet2.xml']);

        $adminWdCsv = $this->captureStreamedResponse($adminWdComponent->exportCsv());
        $this->assertStringContainsString('Pencairan tahap 1', $adminWdCsv);
    }

    public function test_eticket_email_includes_ics_attachment_and_h_minus_1_reminder_command_is_idempotent(): void
    {
        Mail::fake();

        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user', ['name' => 'Pemegang Tiket', 'email' => 'holder@example.com']);
        $tomorrowDate = now('Asia/Jakarta')->addDay()->format('Y-m-d');
        $eventTomorrow = $this->createEvent($organizer, [
            'event' => 'Festival Besok Malam',
            'tanggal' => $tomorrowDate.' 19:00:00',
            'event_end' => $tomorrowDate.' 23:00:00',
        ]);
        $eventFar = $this->createEvent($organizer, [
            'event' => 'Festival Bulan Depan',
            'tanggal' => now('Asia/Jakarta')->addDays(20)->format('Y-m-d'),
        ]);

        $harga = $this->createHarga($eventTomorrow, 30, 75000);
        $cartPaid = Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $eventTomorrow->uid,
            'invoice' => 'INV-CAL-001',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_holder_name' => 'Pemegang Tiket',
            'ticket_recipient_email' => 'holder@example.com',
        ]);
        HargaCart::create([
            'uid' => $cartPaid->uid,
            'event_uid' => $eventTomorrow->uid,
            'harga_id' => $harga->id,
            'kategori_harga' => 'Reguler',
            'harga_ticket' => 75000,
            'quantity' => 1,
            'orderBy' => 1,
        ]);

        // Cash cart and scanned cart should be skipped by H-1 reminder command
        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $eventTomorrow->uid,
            'invoice' => 'INV-CASH-SKIP',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'cash',
        ]);
        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $eventTomorrow->uid,
            'invoice' => 'INV-SCANNED-SKIP',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'scanned_at' => now(),
            'ticket_recipient_email' => 'scanned@example.com',
        ]);
        Cart::forceCreate([
            'uid' => (string) Str::uuid(),
            'user_uid' => $buyer->uid,
            'event_uid' => $eventFar->uid,
            'invoice' => 'INV-FAR-SKIP',
            'status' => Cart::STATUS_SUCCESS,
            'payment_type' => 'qris',
            'ticket_recipient_email' => 'far@example.com',
        ]);

        app(GateTokenService::class)->ensureTicketAccessReady($cartPaid);
        $cartPaid->refresh();

        $mailable = new MidtransPaymentNotification($buyer, $cartPaid);

        $renderedHtml = $mailable->render();
        $googleCalendarUrl = app(EventCalendarService::class)->googleCalendarUrl($eventTomorrow);
        $this->assertNotNull($googleCalendarUrl);
        $this->assertStringContainsString('calendar.google.com/calendar/render', $renderedHtml);
        $attachments = $mailable->attachments();
        $this->assertCount(1, $attachments);
        $this->assertSame('jadwal-event.ics', $attachments[0]->as);

        $icsContent = app(EventCalendarService::class)->buildIcsContent($eventTomorrow);
        $this->assertNotNull($icsContent);
        $this->assertStringContainsString('BEGIN:VCALENDAR', $icsContent);
        $this->assertStringContainsString('BEGIN:VEVENT', $icsContent);
        $this->assertStringContainsString('BEGIN:VALARM', $icsContent);
        $this->assertStringContainsString('Festival Besok Malam', $icsContent);

        // Run automated H-1 reminder command twice; only 1 mail should ever be sent
        Artisan::call('events:send-reminders', ['--hours' => 36]);
        Mail::assertSent(EventReminderMail::class, 1);
        Mail::assertSent(EventReminderMail::class, function (EventReminderMail $mail) {
            return $mail->hasTo('holder@example.com')
                && count($mail->attachments()) === 1
                && $mail->attachments()[0]->as === 'jadwal-event.ics';
        });

        $this->assertNotNull($cartPaid->fresh()->reminder_sent_at);

        Artisan::call('events:send-reminders', ['--hours' => 36]);
        Mail::assertSent(EventReminderMail::class, 1);
    }

    public function test_admin_queue_and_health_monitoring_enforces_admin_role_and_manages_failed_jobs(): void
    {
        $admin = $this->createUser('admin');
        $organizer = $this->createUser('penyewa');
        $buyer = $this->createUser('user');

        // Non-admin blocked from route (redirect by role middleware) and Livewire component (403)
        $this->actingAs($organizer)->get(route('admin.system-health'))->assertRedirect();
        $this->actingAs($organizer)->get(route('admin.menu-events'))->assertRedirect();
        Livewire::actingAs($organizer)->test(QueueHealthIndex::class)->assertForbidden();
        Livewire::actingAs($buyer)->test(QueueHealthIndex::class)->assertForbidden();

        // Admin renders real-time header menu search with indented sub-menus and Event Picker endpoint
        $this->actingAs($admin)
            ->get(route('admin.system-health'))
            ->assertOk()
            ->assertSee('adminHeaderMenuSearch')
            ->assertSee('Cari menu atau sub menu...')
            ->assertSee('Metode Pembayaran')
            ->assertSee('Rekening Owner')
            ->assertSee('pl-9 pr-4 py-2')
            ->assertSee('iconHtml')
            ->assertDontSee('x-text="item.section"', false);

        $eventForMenu = $this->createEvent($organizer, ['event' => 'Konser Pembayaran Alpha']);
        $this->createEvent($organizer, ['event' => 'Festival Beta']);

        $this->actingAs($admin)
            ->getJson(route('admin.menu-events', ['q' => 'Alpha']))
            ->assertOk()
            ->assertJsonCount(1, 'events')
            ->assertJsonFragment([
                'uid' => $eventForMenu->uid,
                'event' => 'Konser Pembayaran Alpha',
            ]);

        // Seed a failed job and a pending job
        $failedUuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $failedUuid,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode([
                'uuid' => $failedUuid,
                'displayName' => 'App\\Jobs\\sendEmailTrnsaksi',
                'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                'data' => [
                    'commandName' => 'App\\Jobs\\sendEmailTrnsaksi',
                    'command' => serialize(new \stdClass),
                ],
            ]),
            'exception' => 'RuntimeException: SMTP temporary failure',
            'failed_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(QueueHealthIndex::class)
            ->assertOk()
            ->assertSet('report.overall_status', 'warning')
            ->assertSeeHtml('Monitoring Queue Email &amp; Health Check')
            ->assertSee('App\\Jobs\\sendEmailTrnsaksi')
            ->call('retryFailedJob', $failedUuid)
            ->assertHasNoErrors();

        $this->assertSame(0, DB::table('failed_jobs')->count());
        $this->assertSame(1, DB::table('jobs')->count());

        // Seed another failed job and flush it
        $failedUuid2 = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $failedUuid2,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\TestFlushJob']),
            'exception' => 'Exception: Flush test',
            'failed_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(QueueHealthIndex::class)
            ->assertDontSee('wire:confirm')
            ->assertSee('flush-failed-jobs-modal')
            ->call('deleteFailedJob', $failedUuid2)
            ->assertSet('report.queue.failed_count', 0);

        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\TestFlushModalJob']),
            'exception' => 'Exception: Flush modal test',
            'failed_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(QueueHealthIndex::class)
            ->call('flushFailedJobs')
            ->assertDispatched('close-modal', name: 'flush-failed-jobs-modal')
            ->assertSet('report.queue.failed_count', 0);

        $this->assertSame(0, DB::table('failed_jobs')->count());
    }

    public function test_optional_seat_map_eo_setup_atomic_locking_release_and_ticket_display(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer1 = $this->createUser('user');
        $buyer2 = $this->createUser('user');

        $event = $this->createEvent($organizer, ['event' => 'Konser Kursi Bernomor']);
        $harga = $this->createHarga($event, 10, 250000, 'VIP', ['max_order_qty' => 4]);

        // EO opens Seat Map tab, rejects mismatched comma counts, then generates uneven per-row seats (A=2, B=4) and disables VIP-A1
        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->set('seatHargaId', $harga->id)
            ->set('seatSection', 'VIP')
            ->set('seatRows', 'A,B')
            ->set('seatsPerRow', '2,4,5')
            ->call('generateSeatMapSection')
            ->assertHasErrors(['seatsPerRow']);

        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->set('seatHargaId', $harga->id)
            ->set('seatSection', 'VIP')
            ->set('seatRows', 'A,B')
            ->set('seatsPerRow', '2,4')
            ->call('generateSeatMapSection')
            ->assertHasNoErrors();

        $this->assertTrue((bool) $event->fresh()->seat_map_enabled);
        $this->assertSame(6, EventSeat::where('event_uid', $event->uid)->count());
        $this->assertSame(2, EventSeat::where('event_uid', $event->uid)->where('row_label', 'A')->count());
        $this->assertSame(4, EventSeat::where('event_uid', $event->uid)->where('row_label', 'B')->count());

        $seatA1 = EventSeat::where('event_uid', $event->uid)->where('seat_code', 'VIP-A1')->firstOrFail();
        $seatA2 = EventSeat::where('event_uid', $event->uid)->where('seat_code', 'VIP-A2')->firstOrFail();
        $seatA3 = EventSeat::where('event_uid', $event->uid)->where('seat_code', 'VIP-B1')->firstOrFail();

        // Edit zone UI: ON/OFF switch, edit icon & delete icon render, Edit updates A=3, B=5 cleanly
        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->assertDontSee('wire:confirm')
            ->assertSee('role="switch"', false)
            ->assertSee('delete-seat-section-modal')
            ->assertSee('edit-seat-section-modal')
            ->assertSee('title="Edit Zona"', false)
            ->assertSee('title="Hapus Zona"', false)
            ->assertSee('wire:submit="generateSeatMapSection" class="grid grid-cols-1 md:grid-cols-2 gap-4', false)
            ->assertSee('px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50', false)
            ->call('editSeatSection', 'VIP')
            ->assertSet('editingSeatRows', 'A,B')
            ->assertSet('editingSeatsPerRow', '2,4')
            ->set('editingSeatsPerRow', '3,5')
            ->call('updateSeatSection')
            ->assertHasNoErrors();

        $this->assertSame(8, EventSeat::where('event_uid', $event->uid)->count());
        $this->assertSame(3, EventSeat::where('event_uid', $event->uid)->where('row_label', 'A')->count());
        $this->assertSame(5, EventSeat::where('event_uid', $event->uid)->where('row_label', 'B')->count());

        // Restore 2,4 cleanly via edit to continue locking assertions
        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->call('editSeatSection', 'VIP')
            ->set('editingSeatsPerRow', '2,4')
            ->call('updateSeatSection')
            ->assertHasNoErrors();

        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->assertSee('background-color: #10b981; border-color: #059669; color: #ffffff;', false)
            ->call('confirmClearSeatSection', 'VIP')
            ->assertSet('deletingSeatSection', 'VIP')
            ->assertDispatched('open-modal')
            ->call('toggleSeatDisabled', $seatA1->id)
            ->assertSee('background-color: #e2e8f0; border-color: #cbd5e1; color: #64748b; text-decoration: line-through;', false);

        $this->assertSame(EventSeat::STATUS_DISABLED, $seatA1->fresh()->status);

        // Before any transaction exists, organizer can still toggle seat_map_enabled OFF and back ON
        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->assertViewHas('seatMapToggleLocked', false)
            ->call('toggleSeatMapEnabled');

        $this->assertFalse((bool) $event->fresh()->seat_map_enabled);

        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->call('toggleSeatMapEnabled');

        $this->assertTrue((bool) $event->fresh()->seat_map_enabled);

        // Event page displays Beli button trigger on seated tier & Seat Map modal picker
        $this->get('/ticket/'.$event->slug)
            ->assertOk()
            ->assertSee('data-open-seat-modal="'.$harga->id.'"', false)
            ->assertSee('seatMapPickerModal', false)
            ->assertSee('VIP-A2')
            ->assertSee('PANGGUNG / STAGE');

        // Buyer 1 reserves VIP-A2 & VIP-A3
        $reservationService = app(TicketReservationService::class);
        $this->actingAs($buyer1);
        $res1 = $this->post('/checkout', [
            'event_uid' => $event->uid,
            'seat_ids' => [$seatA2->id, $seatA3->id],
        ]);

        $cart1 = Cart::where('user_uid', $buyer1->uid)->firstOrFail();
        $res1->assertRedirect('/detail-ticket/'.$cart1->uid.'/'.$buyer1->uid);
        $this->assertSame(EventSeat::STATUS_RESERVED, $seatA2->fresh()->status);
        $this->assertSame($cart1->uid, $seatA2->fresh()->cart_uid);
        $this->assertSame(2, (int) $harga->fresh()->reserved_qty);

        // Checkout page renders chosen seat numbers
        $this->get('/detail-ticket/'.$cart1->uid.'/'.$buyer1->uid)
            ->assertOk()
            ->assertSee('VIP-A2, VIP-B1');

        // EO cannot toggle reserved seat VIP-A2, but can inspect who is holding it
        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->assertSee('inspectSeat('.$seatA2->id.')', false)
            ->call('toggleSeatDisabled', $seatA2->id)
            ->call('inspectSeat', $seatA2->id)
            ->assertSet('inspectedSeatId', $seatA2->id)
            ->assertDispatched('open-modal', name: 'seat-info-modal')
            ->assertSee('Kursi sedang dipesan (proses pembayaran) di GoTik.')
            ->assertSee($buyer1->name)
            ->assertSee($buyer1->email);

        $this->assertSame(EventSeat::STATUS_RESERVED, $seatA2->fresh()->status);

        // EO cannot shrink reserved seat VIP-A2 or rename section while reserved
        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->call('editSeatSection', 'VIP')
            ->set('editingSeatsPerRow', '1,4')
            ->call('updateSeatSection')
            ->assertHasErrors(['editingSeatsPerRow']);

        // Buyer 2 cannot reserve disabled VIP-A1 or already-reserved VIP-A2
        $this->actingAs($buyer2);
        $this->post('/checkout', [
            'event_uid' => $event->uid,
            'seat_ids' => [$seatA1->id],
        ])->assertRedirect()->assertSessionHas('error');

        $this->post('/checkout', [
            'event_uid' => $event->uid,
            'seat_ids' => [$seatA2->id],
        ])->assertRedirect()->assertSessionHas('error');

        // Expire Buyer 1's unpaid reservation -> VIP-A2 & VIP-A3 return to available
        $cart1->expires_at = now()->subMinute();
        $cart1->save();
        $reservationService->releaseAndPruneExpiredUnpaidCarts([$cart1->id]);

        $this->assertNull(Cart::find($cart1->id));
        $this->assertSame(EventSeat::STATUS_AVAILABLE, $seatA2->fresh()->status);
        $this->assertSame(EventSeat::STATUS_AVAILABLE, $seatA3->fresh()->status);
        $this->assertNull($seatA2->fresh()->cart_uid);
        $this->assertSame(0, (int) $harga->fresh()->reserved_qty);

        // Guest buys released VIP-A2, settles payment -> seat becomes SOLD & shows on Finish + E-Ticket
        auth()->logout();
        $guestRes = $this->post('/checkout', [
            'event_uid' => $event->uid,
            'seat_ids' => [$seatA2->id],
        ]);
        $guestCart = Cart::where('is_guest', true)->firstOrFail();
        $guestRes->assertRedirect(route('checkout.guest.show', ['uid' => $guestCart->uid]));

        $guestCart->ticket_holder_name = 'Guest Seat Buyer';
        $guestCart->ticket_recipient_email = 'guest-seat@example.com';
        $guestCart->save();

        DB::transaction(function () use ($guestCart, $reservationService) {
            $locked = Cart::whereKey($guestCart->id)->lockForUpdate()->firstOrFail();
            $reservationService->settleLockedCart($locked, 'qris', 'MID-SEAT-1');
        });

        $guestCart->refresh();
        $this->assertSame(Cart::STATUS_SUCCESS, $guestCart->status);
        $this->assertSame(EventSeat::STATUS_SOLD, $seatA2->fresh()->status);
        $this->assertSame(1, (int) $harga->fresh()->sold_qty);

        // Visit finish using guest access cookie established by checkout
        $this->get(route('checkout.guest.finish', ['uid' => $guestCart->uid]))
            ->assertOk()
            ->assertSee('VIP-A2');

        $signedTicketUrl = URL::temporarySignedRoute(
            'online.ticket.show',
            now()->addHour(),
            [
                'uid' => $guestCart->uid,
                'gate_access' => app(GateTokenService::class)->ticketAccessProof($guestCart),
            ]
        );
        $this->get($signedTicketUrl)
            ->assertOk()
            ->assertSee('VIP-A2');

        // Sold seat shows lock icon, refuses manual unlock, shows buyer notice/details & opens transaction
        $organizerComponent = Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->assertSee('inspectSeat('.$seatA2->id.')', false)
            ->call('toggleSeatDisabled', $seatA2->id);

        $this->assertSame(EventSeat::STATUS_SOLD, $seatA2->fresh()->status);

        // Organizer CANNOT revert seat_map_enabled back to false once a seat is reserved or sold
        Livewire::actingAs($organizer)
            ->test(DashboardEventDetail::class, ['uid' => $event->uid])
            ->call('setTab', 'seat-map')
            ->assertViewHas('seatMapToggleLocked', true)
            ->assertSee('Terkunci (Sudah Ada Transaksi)')
            ->call('toggleSeatMapEnabled');

        $this->assertTrue((bool) $event->fresh()->seat_map_enabled);

        // Organizer CANNOT delete the last section once seat transactions exist
        $organizerComponent
            ->call('clearSeatSection', 'VIP');
        $this->assertGreaterThan(0, EventSeat::where('event_uid', $event->uid)->where('section', 'VIP')->count());

        $organizerComponent
            ->call('inspectSeat', $seatA2->id)
            ->assertSet('inspectedSeatId', $seatA2->id)
            ->assertDispatched('open-modal', name: 'seat-info-modal')
            ->assertSee('Kursi sudah dibeli dari sistem GoTik.')
            ->assertSee('Guest Seat Buyer')
            ->assertSee('guest-seat@example.com')
            ->assertSee($guestCart->invoice)
            ->call('openTransactionFromSeat', $guestCart->uid)
            ->assertSet('selectedTransactionId', $guestCart->uid)
            ->assertDispatched('close-modal', name: 'seat-info-modal')
            ->assertDispatched('open-modal', name: 'transaction-detail-modal');
    }

    public function test_hybrid_seat_map_allows_mixing_seated_and_non_seated_categories_with_server_guards(): void
    {
        $organizer = $this->createUser('penyewa');
        $buyer1 = $this->createUser('user');
        $buyer2 = $this->createUser('user');

        $event = $this->createEvent($organizer, ['event' => 'Konser Hybrid Zone', 'seat_map_enabled' => true]);
        $seatedVip = $this->createHarga($event, 10, 300000, 'VIP Seated');
        $standingFestival = $this->createHarga($event, 20, 125000, 'Festival Standing');

        $seatMapService = app(EventSeatMapService::class);
        $seatMapService->generateSectionSeats($event, $seatedVip, 'VIP', ['A'], 4);
        $seatA1 = EventSeat::where('event_uid', $event->uid)->where('seat_code', 'VIP-A1')->firstOrFail();

        // Landing displays Beli trigger for seated VIP, modal picker, and quantity selector for Festival Standing
        $this->get('/ticket/'.$event->slug)
            ->assertOk()
            ->assertSee('data-open-seat-modal="'.$seatedVip->id.'"', false)
            ->assertSee('seatMapPickerModal', false)
            ->assertSee('VIP-A1')
            ->assertSee('Tiket Non-Kursi')
            ->assertSee('Festival Standing');

        // Bypass attempt: buying seated category via manual tickets[] without seat_ids[] must fail
        $this->actingAs($buyer1);
        $this->post('/checkout', [
            'event_uid' => $event->uid,
            'tickets' => [
                ['harga_id' => $seatedVip->id, 'quantity' => 1],
            ],
        ])->assertRedirect()->assertSessionHas('error');

        // Buying non-seated category only works seamlessly while seat_map_enabled is true
        $resNonSeatOnly = $this->post('/checkout', [
            'event_uid' => $event->uid,
            'tickets' => [
                ['harga_id' => $standingFestival->id, 'quantity' => 2],
            ],
        ]);
        $cart1 = Cart::where('user_uid', $buyer1->uid)->firstOrFail();
        $resNonSeatOnly->assertRedirect('/detail-ticket/'.$cart1->uid.'/'.$buyer1->uid);
        $this->assertSame(2, (int) $standingFestival->fresh()->reserved_qty);
        $this->assertSame(0, EventSeat::where('cart_uid', $cart1->uid)->count());

        // Buyer 2 buys BOTH 1 seated VIP (VIP-A1) + 2 Festival Standing in one checkout
        $this->actingAs($buyer2);
        $resMixed = $this->post('/checkout', [
            'event_uid' => $event->uid,
            'seat_ids' => [$seatA1->id],
            'tickets' => [
                ['harga_id' => $standingFestival->id, 'quantity' => 2],
            ],
        ]);
        $cart2 = Cart::where('user_uid', $buyer2->uid)->firstOrFail();
        $resMixed->assertRedirect('/detail-ticket/'.$cart2->uid.'/'.$buyer2->uid);

        $this->assertSame(EventSeat::STATUS_RESERVED, $seatA1->fresh()->status);
        $this->assertSame($cart2->uid, $seatA1->fresh()->cart_uid);
        $this->assertSame(1, (int) $seatedVip->fresh()->reserved_qty);
        $this->assertSame(4, (int) $standingFestival->fresh()->reserved_qty);

        // Checkout page shows both categories and assigned seat code
        $this->get('/detail-ticket/'.$cart2->uid.'/'.$buyer2->uid)
            ->assertOk()
            ->assertSee('VIP Seated')
            ->assertSee('Festival Standing')
            ->assertSee('VIP-A1');

        // Settlement marks seat as SOLD and settles both categories
        $reservationService = app(TicketReservationService::class);
        DB::transaction(function () use ($cart2, $reservationService) {
            $locked = Cart::whereKey($cart2->id)->lockForUpdate()->firstOrFail();
            $reservationService->settleLockedCart($locked, 'qris', 'MID-HYBRID-1');
        });

        $this->assertSame(EventSeat::STATUS_SOLD, $seatA1->fresh()->status);
        $this->assertSame(1, (int) $seatedVip->fresh()->sold_qty);
        $this->assertSame(2, (int) $standingFestival->fresh()->sold_qty);
    }

    private function captureStreamedResponse($response): string
    {
        ob_start();
        $response->sendContent();

        return (string) ob_get_clean();
    }

    private function readXlsxSheets(string $binary): array
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($tmpPath, $binary);

        $zip = new ZipArchive;
        $opened = $zip->open($tmpPath);
        $this->assertTrue($opened === true, 'Generated XLSX must be a valid ZipArchive.');

        $sheets = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name !== false) {
                $sheets[$name] = (string) $zip->getFromIndex($i);
            }
        }

        $zip->close();
        @unlink($tmpPath);

        return $sheets;
    }

    private function createUser(string $role = 'user', array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Feature Test User',
            'email' => fake()->unique()->safeEmail(),
            'role' => $role,
            'gambar' => 'default.jpg',
            'nomor' => '081234567890',
            'birthday' => '1999-05-05',
            'alamat' => 'Jakarta',
            'kota' => 'Jakarta',
            'gender' => 'pria',
            'password' => Hash::make('Password123'),
        ], $overrides));
    }

    private function createEvent(User $owner, array $overrides = []): Event
    {
        $category = Category::first() ?? Category::forceCreate([
            'name' => 'Musik',
            'slug' => 'musik',
        ]);

        return Event::forceCreate(array_merge([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $owner->uid,
            'event' => 'Event Test '.Str::random(5),
            'alamat' => 'Istora Senayan',
            'slug' => 'event-test-'.Str::lower(Str::random(6)),
            'tanggal' => '2026-12-28',
            'cover' => 'cover.jpg',
            'deskripsi' => 'Deskripsi event test',
            'map' => 'https://maps.google.com',
            'fee' => 0,
            'status' => 'active',
            'konfirmasi' => '1',
            'registration_mode' => Event::REGISTRATION_MODE_TICKETING,
        ], $overrides));
    }

    private function createHarga(Event $event, int $qty, int $price, string $kategori = 'Reguler', array $overrides = []): Harga
    {
        return Harga::forceCreate(array_merge([
            'uid' => $event->uid,
            'kategori' => $kategori,
            'harga' => $price,
            'qty' => $qty,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'status' => 'active',
            'max_order_qty' => 5,
        ], $overrides));
    }
}

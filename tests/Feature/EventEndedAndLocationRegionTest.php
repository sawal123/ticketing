<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\EventCreate;
use App\Models\Category;
use App\Models\District;
use App\Models\Event;
use App\Models\EventBankAccount;
use App\Models\EventDocument;
use App\Models\EventOrganizer;
use App\Models\EventSeat;
use App\Models\Harga;
use App\Models\Landing;
use App\Models\Provinsi;
use App\Models\Regency;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class EventEndedAndLocationRegionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Landing::create([
            'description' => 'Gotik Ticketing',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.png',
            'icon' => 'icon.png',
        ]);
    }

    public function test_ended_event_disables_checkout_and_shows_sold_out_instead_of_qty_buttons(): void
    {
        $tenant = $this->user(['role' => 'penyewa']);
        $category = Category::create(['name' => 'Konser', 'slug' => 'konser-'.Str::random(5)]);

        $event = Event::forceCreate([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event' => 'Konser Selesai',
            'alamat' => 'Medan',
            'tanggal' => now()->subDays(2)->format('Y-m-d H:i:s'),
            'event_end' => now()->subHour()->format('Y-m-d H:i:s'),
            'start_sale' => now()->subDays(10)->format('Y-m-d H:i:s'),
            'venue_name' => 'Lapangan Merdeka',
            'venue_address' => 'Jl. Bukit Barisan',
            'venue_city' => 'Kota Medan',
            'venue_province' => 'Sumatera Utara',
            'status' => 'active',
            'cover' => 'cover.jpg',
            'fee' => 5,
            'pajak' => 0,
            'deskripsi' => 'Event selesai',
            'map' => 'https://maps.google.com',
            'slug' => 'konser-selesai-'.Str::random(5),
            'konfirmasi' => '1',
        ]);

        $harga = Harga::create([
            'uid' => $event->uid,
            'kategori' => 'VIP',
            'qty' => 50,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'harga' => 150000,
            'status' => 'active',
        ]);

        $response = $this->get('/ticket/'.$event->slug);
        $response->assertOk();
        $response->assertSee('Penjualan tiket untuk event ini sudah berakhir.');
        $response->assertSee('Sold Out');
        $response->assertSee('const isEventSalesClosed = true;', false);
        $response->assertDontSee('class="qty-btn btn-plus"', false);
        $response->assertDontSee('class="qty-btn btn-minus"', false);

        // Seat map event that has ended must also lock seats & checkout
        $event->forceFill(['seat_map_enabled' => true])->save();
        EventSeat::create([
            'event_uid' => $event->uid,
            'harga_id' => $harga->id,
            'section' => 'VIP Area',
            'row_label' => 'A',
            'seat_number' => 1,
            'seat_code' => 'A1',
            'status' => EventSeat::STATUS_AVAILABLE,
        ]);

        $seatResponse = $this->get('/ticket/'.$event->slug);
        $seatResponse->assertOk();
        $seatResponse->assertDontSee('data-open-seat-modal="'.$harga->id.'"', false);
        $seatResponse->assertSee('data-available="0"', false);
        $seatResponse->assertSee('const isEventSalesClosed = true;', false);
    }

    public function test_active_ongoing_event_renders_qty_buttons(): void
    {
        $tenant = $this->user(['role' => 'penyewa']);
        $category = Category::create(['name' => 'Festival', 'slug' => 'festival-'.Str::random(5)]);

        $event = Event::forceCreate([
            'category_id' => $category->id,
            'uid' => (string) Str::uuid(),
            'user_uid' => $tenant->uid,
            'event' => 'Konser Aktif',
            'alamat' => 'Medan',
            'tanggal' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'event_end' => now()->addDays(5)->addHours(3)->format('Y-m-d H:i:s'),
            'start_sale' => now()->subDay()->format('Y-m-d H:i:s'),
            'venue_name' => 'Istora',
            'venue_address' => 'Jl. Jenderal Sudirman',
            'venue_city' => 'Jakarta',
            'venue_province' => 'DKI Jakarta',
            'status' => 'active',
            'cover' => 'cover.jpg',
            'fee' => 5,
            'pajak' => 0,
            'deskripsi' => 'Event aktif',
            'map' => 'https://maps.google.com',
            'slug' => 'konser-aktif-'.Str::random(5),
            'konfirmasi' => '1',
        ]);

        Harga::create([
            'uid' => $event->uid,
            'kategori' => 'Regular',
            'qty' => 50,
            'sold_qty' => 0,
            'reserved_qty' => 0,
            'harga' => 100000,
            'status' => 'active',
        ]);

        $response = $this->get('/ticket/'.$event->slug);
        $response->assertOk();
        $response->assertSee('btn-plus', false);
        $response->assertSee('const isEventSalesClosed = false;', false);
        $response->assertDontSee('Penjualan tiket untuk event ini sudah berakhir.');
    }

    public function test_edit_event_location_cascades_and_validates_province_regency_district(): void
    {
        Storage::fake('local');

        $tenant = $this->user(['role' => 'penyewa']);
        $category = Category::create(['name' => 'Musik', 'slug' => 'musik-'.Str::random(5)]);

        Provinsi::create(['code' => '11', 'name' => 'Aceh']);
        Provinsi::create(['code' => '12', 'name' => 'Sumatera Utara']);

        Regency::create(['province_code' => '11', 'code' => '11.01', 'name' => 'Kabupaten Aceh Selatan']);
        Regency::create(['province_code' => '12', 'code' => '12.01', 'name' => 'Kabupaten Nias']);
        Regency::create(['province_code' => '12', 'code' => '12.75', 'name' => 'Kota Medan']);

        District::create(['regency_code' => '11.01', 'code' => '11.01.01', 'name' => 'Bakongan']);
        District::create(['regency_code' => '12.75', 'code' => '12.75.01', 'name' => 'Medan Baru']);

        Village::create(['district_code' => '11.01.01', 'code' => '11.01.01.2001', 'name' => 'Keude Bakongan']);
        Village::create(['district_code' => '12.75.01', 'code' => '12.75.01.1001', 'name' => 'Babura']);

        $eventUid = (string) Str::uuid();
        $event = Event::forceCreate([
            'category_id' => $category->id,
            'uid' => $eventUid,
            'user_uid' => $tenant->uid,
            'event' => 'Event Medan',
            'alamat' => 'Medan, SUMUT',
            'tanggal' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'event_end' => now()->addDays(10)->addHours(3)->format('Y-m-d H:i:s'),
            'start_sale' => now()->subDay()->format('Y-m-d H:i:s'),
            'venue_name' => 'Gedung Serbaguna',
            'venue_address' => 'Jl. Gatot Subroto No. 10',
            'venue_city' => 'Medan',
            'venue_province' => 'SUMUT',
            'status' => 'inactive',
            'cover' => 'cover.jpg',
            'fee' => 5,
            'pajak' => 0,
            'deskripsi' => 'Event Medan deskripsi',
            'map' => 'https://maps.google.com',
            'slug' => 'event-medan-'.Str::random(5),
        ]);

        EventOrganizer::create([
            'event_uid' => $eventUid,
            'organizer_name' => 'EO Medan',
            'responsible_name' => 'Budi',
            'responsible_position' => 'Ketua',
            'phone' => '081234567890',
            'email' => 'eo@example.test',
            'address' => 'Jl. Medan',
        ]);

        EventBankAccount::create([
            'event_uid' => $eventUid,
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'EO Medan',
            'bank_book_path' => 'private/events/'.$eventUid.'/bank.pdf',
            'bank_book_original_name' => 'bank.pdf',
            'bank_book_mime' => 'application/pdf',
            'status' => 'pending',
        ]);

        Storage::disk('local')->put('private/events/'.$eventUid.'/letter.pdf', 'pdf');
        EventDocument::create([
            'uid' => (string) Str::uuid(),
            'event_uid' => $eventUid,
            'document_type' => EventDocument::TYPE_ORGANIZER_LETTER,
            'document_number' => '001/EO/2026',
            'document_date' => '2026-12-01',
            'original_name' => 'letter.pdf',
            'file_path' => 'private/events/'.$eventUid.'/letter.pdf',
            'mime_type' => 'application/pdf',
        ]);

        Storage::disk('local')->put('private/events/'.$eventUid.'/id.pdf', 'pdf');
        EventDocument::create([
            'uid' => (string) Str::uuid(),
            'event_uid' => $eventUid,
            'document_type' => EventDocument::TYPE_RESPONSIBLE_IDENTITY,
            'original_name' => 'id.pdf',
            'file_path' => 'private/events/'.$eventUid.'/id.pdf',
            'mime_type' => 'application/pdf',
        ]);

        // Legacy SUMUT + Medan auto-hydrates to 12 (Sumatera Utara) and 12.75 (Kota Medan)
        $component = Livewire::actingAs($tenant)
            ->test(EventCreate::class, ['uid' => $eventUid])
            ->assertSet('venue_province_code', '12')
            ->assertSet('venue_regency_code', '12.75')
            ->assertSee('Wilayah Lokasi Event')
            ->assertSee('Provinsi')
            ->assertSee('Kabupaten / Kota')
            ->assertSee('Kecamatan')
            ->assertSee('Kelurahan / Desa')
            ->assertSee('Nama Venue')
            ->assertSee('Alamat Lengkap Venue')
            ->assertSee('event-quill-wrapper', false)
            ->assertDontSee('<trix-editor', false);

        // Reject cross-province regency tampering
        $component->set('venue_regency_code', '11.01')
            ->call('save')
            ->assertHasErrors('venue_regency_code');

        // Select Kota Medan and try cross-regency district
        $component->set('venue_regency_code', '12.75');
        $this->assertSame(['12.75.01'], $component->viewData('venueDistricts')->pluck('code')->all());

        $component->set('venue_district_code', '11.01.01')
            ->call('save')
            ->assertHasErrors('venue_district_code');

        // Select Medan Baru and try cross-district village
        $component->set('venue_district_code', '12.75.01');
        $this->assertSame(['12.75.01.1001'], $component->viewData('venueVillages')->pluck('code')->all());

        $component->set('venue_village_code', '11.01.01.2001')
            ->call('save')
            ->assertHasErrors('venue_village_code');

        // Valid full selection saves authoritative province/regency/district/village
        $component->set('venue_village_code', '12.75.01.1001')
            ->set('venue_name', 'Stadion Mini USU')
            ->set('venue_address', 'Jl. Dr. Mansyur No. 9')
            ->call('save')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertDispatched('event-updated')
            ->assertSee('Berhasil Update!');

        $fresh = $event->fresh();
        $this->assertSame('12', $fresh->venue_province_code);
        $this->assertSame('12.75', $fresh->venue_regency_code);
        $this->assertSame('12.75.01', $fresh->venue_district_code);
        $this->assertSame('12.75.01.1001', $fresh->venue_village_code);
        $this->assertSame('Sumatera Utara', $fresh->venue_province);
        $this->assertSame('Kota Medan', $fresh->venue_city);
        $this->assertSame('Medan Baru', $fresh->venue_district);
        $this->assertSame('Babura', $fresh->venue_village);
        $this->assertSame('Stadion Mini USU, Jl. Dr. Mansyur No. 9, Babura, Medan Baru, Kota Medan, Sumatera Utara', $fresh->alamat);
    }

    private function user(array $overrides = []): User
    {
        return User::forceCreate(array_merge([
            'uid' => (string) Str::uuid(),
            'name' => 'Tenant User',
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'role' => 'penyewa',
            'gambar' => '-',
            'nomor' => '08123456789',
            'birthday' => '2000-01-01',
            'alamat' => 'Alamat',
            'kota' => 'Medan',
            'gender' => 'pria',
            'password' => Hash::make('Password123'),
        ], $overrides));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Landing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ContactPageTest extends TestCase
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

    public function test_contact_page_renders_redesigned_ui_sections(): void
    {
        $response = $this->get('/contact');

        $response->assertOk()
            ->assertSee('Hubungi Kami')
            ->assertSee('Layanan Aktif')
            ->assertSee('09.00')
            ->assertSee('Buka di Maps')
            ->assertSee('Kunjungan kantor dengan janji temu')
            ->assertSee('Saluran Resmi')
            ->assertSee('WhatsApp')
            ->assertSee('Email')
            ->assertSee('Alamat Kantor')
            ->assertSee('Instagram')
            ->assertSee('Facebook')
            ->assertSee('Rata-rata waktu balas')
            ->assertSee('Di bawah 15 menit');
    }

    public function test_contact_page_displays_dynamic_contact_records(): void
    {
        Contact::create([
            'sosmed' => 'WhatsApp',
            'name' => 'WhatsApp',
            'link' => 'https://wa.me/6281260408810',
            'icon' => 'wa.png',
        ]);

        Contact::create([
            'sosmed' => 'Instagram',
            'name' => 'Instagram',
            'link' => 'https://instagram.com/gotik.id',
            'icon' => 'ig.png',
        ]);

        Contact::create([
            'sosmed' => 'Facebook',
            'name' => 'Facebook',
            'link' => 'https://facebook.com/gotikindonesia',
            'icon' => 'fb.png',
        ]);

        Contact::create([
            'sosmed' => 'admin@go-tik.com',
            'name' => 'fe-mail',
            'link' => 'mailto:admin@go-tik.com',
            'icon' => 'null',
        ]);

        Contact::create([
            'sosmed' => 'Jalan Menteng Raya Gang Perintis No. 10, Medan',
            'name' => 'fe-map-pin',
            'link' => '#',
            'icon' => 'null',
        ]);

        $response = $this->get('/contact');

        $response->assertOk()
            ->assertSee('+62 812-6040-8810')
            ->assertSee('https://wa.me/6281260408810', false)
            ->assertSee('admin@go-tik.com')
            ->assertSee('Jalan Menteng Raya Gang Perintis No. 10, Medan')
            ->assertSee('https://instagram.com/gotik.id', false)
            ->assertSee('https://facebook.com/gotikindonesia', false);
    }
}

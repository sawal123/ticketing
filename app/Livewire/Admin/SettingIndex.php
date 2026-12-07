<?php

namespace App\Livewire\Admin;

use App\Models\Event;
use App\Models\Landing;
use App\Models\PlatformLegalProfile;
use App\Services\SecureImageStorage;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class SettingIndex extends Component
{
    use WithFileUploads;

    public $activeTab = 'logo';

    // Settings fields
    public $description;

    public $keyword;

    public $logo;

    public $icon;

    public $legalProfileId;

    public $company_name;

    public $legal_id;

    public $address;

    public $representative_name;

    public $representative_position;

    public $email;

    public $phone;

    public $website;

    public $bank_name;

    public $bank_account_number;

    public $bank_account_holder;

    // File fields
    public $new_logo;

    public $new_icon;

    // Empty state fields
    public $nodata_image;

    public $new_nodata_image;

    public $nodata_title;

    public $nodata_subtitle;

    public $liteMouEnabled = true;

    public $liteMouMaxTickets = '100';

    public function mount()
    {
        $this->ensureAdmin();

        if (request()->has('tab')) {
            $this->activeTab = (string) request('tab');
        }

        $setting = Landing::first();
        if ($setting) {
            $this->description = $setting->description;
            $this->keyword = $setting->keyword;
            $this->logo = $setting->logo;
            $this->icon = $setting->icon;
            $this->nodata_image = $setting->nodata_image;
            $this->nodata_title = $setting->nodata_title ?: 'Tidak ada event yang ditemukan';
            $this->nodata_subtitle = $setting->nodata_subtitle ?: 'Coba ubah kata kunci pencarian Anda atau jelajahi kategori event populer di bawah ini.';
        } else {
            $this->nodata_title = 'Tidak ada event yang ditemukan';
            $this->nodata_subtitle = 'Coba ubah kata kunci pencarian Anda atau jelajahi kategori event populer di bawah ini.';
        }

        $this->fillLegalProfileFields($this->resolveLegalProfile());

        $liteConfig = Event::globalLiteMouConfig();
        $this->liteMouEnabled = (bool) $liteConfig['enabled'];
        $this->liteMouMaxTickets = (string) $liteConfig['max_tickets'];
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function updateSEO()
    {
        $this->ensureAdmin();

        $this->validate([
            'description' => 'required|string|max:500',
            'keyword' => 'required|string|max:255',
        ]);

        $setting = Landing::first() ?? new Landing([
            'description' => 'Gotik Ticketing Platform',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.webp',
            'icon' => 'icon.webp',
        ]);
        $setting->description = $this->description;
        $setting->keyword = $this->keyword;
        $setting->save();

        session()->flash('success', 'Pengaturan SEO berhasil diperbarui.');
    }

    public function updateLiteMouConfig(): void
    {
        $this->ensureAdmin();

        $this->validate([
            'liteMouEnabled' => ['boolean'],
            'liteMouMaxTickets' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $setting = Landing::first() ?? new Landing([
            'description' => 'Gotik Ticketing Platform',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.webp',
            'icon' => 'icon.webp',
        ]);
        $setting->lite_mou_enabled = (bool) $this->liteMouEnabled;
        $setting->lite_mou_max_tickets = (int) $this->liteMouMaxTickets;
        $setting->save();

        $this->liteMouMaxTickets = (string) (int) $this->liteMouMaxTickets;
        session()->flash('success', 'Pengaturan Skema MoU Ringan berhasil diperbarui.');
    }

    public function updateLogo()
    {
        $this->ensureAdmin();

        $this->validate([
            'new_logo' => SecureImageStorage::rules(true),
        ]);

        $setting = Landing::first() ?? new Landing([
            'description' => 'Gotik Ticketing Platform',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.webp',
            'icon' => 'icon.webp',
        ]);

        $oldLogo = $setting->logo;
        $setting->logo = app(SecureImageStorage::class)
            ->storeBasename($this->new_logo, 'logo');
        $setting->save();
        app(SecureImageStorage::class)->delete('logo', $oldLogo);

        $this->logo = $setting->logo;
        $this->new_logo = null;

        session()->flash('success', 'Logo berhasil diperbarui.');
    }

    public function updateIcon()
    {
        $this->ensureAdmin();

        $this->validate([
            'new_icon' => SecureImageStorage::rules(true),
        ]);

        $setting = Landing::first() ?? new Landing([
            'description' => 'Gotik Ticketing Platform',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.webp',
            'icon' => 'icon.webp',
        ]);

        $oldIcon = $setting->icon;
        $setting->icon = app(SecureImageStorage::class)
            ->storeBasename($this->new_icon, 'icon');
        $setting->save();
        app(SecureImageStorage::class)->delete('icon', $oldIcon);

        $this->icon = $setting->icon;
        $this->new_icon = null;

        session()->flash('success', 'Icon berhasil diperbarui.');
    }

    public function updateEmptyState()
    {
        $this->ensureAdmin();

        $this->validate([
            'new_nodata_image' => SecureImageStorage::rules(false),
            'nodata_title' => 'required|string|max:255',
            'nodata_subtitle' => 'nullable|string|max:1000',
        ]);

        $setting = Landing::first() ?? new Landing([
            'description' => 'Gotik Ticketing Platform',
            'keyword' => 'gotik, tiket',
            'logo' => 'logo.webp',
            'icon' => 'icon.webp',
        ]);

        if ($this->new_nodata_image) {
            $oldImage = $setting->nodata_image;
            $setting->nodata_image = app(SecureImageStorage::class)
                ->storeBasename($this->new_nodata_image, 'setting');

            if ($oldImage && $oldImage !== $setting->nodata_image) {
                app(SecureImageStorage::class)->delete('setting', $oldImage);
            }

            $this->nodata_image = $setting->nodata_image;
            $this->new_nodata_image = null;
        }

        $setting->nodata_title = $this->nodata_title;
        $setting->nodata_subtitle = $this->nodata_subtitle;
        $setting->save();

        session()->flash('success', 'Pengaturan tampilan empty state berhasil disimpan.');
    }

    public function resetEmptyStateImage()
    {
        $this->ensureAdmin();

        $setting = Landing::first();
        if ($setting && $setting->nodata_image) {
            $oldImage = $setting->nodata_image;
            $setting->nodata_image = null;
            $setting->save();

            app(SecureImageStorage::class)->delete('setting', $oldImage);
            $this->nodata_image = null;
            $this->new_nodata_image = null;

            session()->flash('success', 'Gambar empty state berhasil direset ke ilustrasi bawaan.');
        }
    }

    public function updateLegalProfile()
    {
        $this->ensureAdmin();
        $this->normalizeLegalProfileInput();

        $this->validate([
            'company_name' => 'nullable|string|max:255',
            'legal_id' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:1000',
            'representative_name' => 'nullable|string|max:255',
            'representative_position' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'website' => 'nullable|url|max:255',
        ]);

        $profile = PlatformLegalProfile::query()->updateOrCreate(
            ['profile_key' => PlatformLegalProfile::DEFAULT_KEY],
            [
                'company_name' => $this->company_name,
                'legal_id' => $this->legal_id,
                'address' => $this->address,
                'representative_name' => $this->representative_name,
                'representative_position' => $this->representative_position,
                'email' => $this->email,
                'phone' => $this->phone,
                'website' => $this->website,
            ]
        );

        $this->fillLegalProfileFields($profile);

        session()->flash('success', 'Identitas legal berhasil diperbarui.');
    }

    public function updateOwnerBankAccount()
    {
        $this->ensureAdmin();
        $this->normalizeLegalProfileInput();

        $this->validate([
            'bank_name' => 'required|string|max:100',
            'bank_account_number' => ['required', 'string', 'max:100', 'regex:/^[0-9\-\s]+$/'],
            'bank_account_holder' => 'required|string|max:255',
        ], [
            'bank_name.required' => 'Nama bank wajib diisi.',
            'bank_account_number.required' => 'Nomor rekening wajib diisi.',
            'bank_account_number.regex' => 'Nomor rekening hanya boleh berisi angka, spasi, atau tanda hubung.',
            'bank_account_holder.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        $profile = PlatformLegalProfile::query()->updateOrCreate(
            ['profile_key' => PlatformLegalProfile::DEFAULT_KEY],
            [
                'bank_name' => $this->bank_name,
                'bank_account_number' => $this->bank_account_number,
                'bank_account_holder' => $this->bank_account_holder,
            ]
        );

        $this->fillLegalProfileFields($profile);

        session()->flash('success', 'Rekening Owner berhasil diperbarui.');
    }

    public function render()
    {
        $this->ensureAdmin();

        return view('livewire.admin.setting-index')
            ->layout('admin.layout', ['title' => 'Pengaturan Sistem']);
    }

    private function ensureAdmin(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }

    private function fillLegalProfileFields(?PlatformLegalProfile $profile): void
    {
        $this->company_name = $profile?->company_name;
        $this->legal_id = $profile?->legal_id;
        $this->address = $profile?->address;
        $this->representative_name = $profile?->representative_name;
        $this->representative_position = $profile?->representative_position;
        $this->email = $profile?->email;
        $this->phone = $profile?->phone;
        $this->website = $profile?->website;
        $this->bank_name = $profile?->bank_name;
        $this->bank_account_number = $profile?->bank_account_number;
        $this->bank_account_holder = $profile?->bank_account_holder;
    }

    private function resolveLegalProfile(): ?PlatformLegalProfile
    {
        return PlatformLegalProfile::query()
            ->where('profile_key', PlatformLegalProfile::DEFAULT_KEY)
            ->first();
    }

    private function normalizeLegalProfileInput(): void
    {
        foreach ([
            'company_name',
            'legal_id',
            'address',
            'representative_name',
            'representative_position',
            'email',
            'phone',
            'website',
            'bank_name',
            'bank_account_number',
            'bank_account_holder',
        ] as $field) {
            $value = $this->{$field};

            if (! is_string($value)) {
                continue;
            }

            $value = trim($value);
            $this->{$field} = $value === '' ? null : $value;
        }
    }
}

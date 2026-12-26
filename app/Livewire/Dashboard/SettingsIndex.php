<?php

namespace App\Livewire\Dashboard;

use App\Models\Bank;
use App\Models\BankIndonesia;
use App\Models\District;
use App\Models\Provinsi;
use App\Models\Regency;
use App\Models\User;
use App\Models\Village;
use App\Services\SecureImageStorage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class SettingsIndex extends Component
{
    use WithFileUploads;

    public $activeTab = 'profile';

    // Profile Fields
    public $name;

    public $email;

    public $nomor;

    public $birthday;

    public $alamat;

    public $kota;

    public $province_code;

    public $regency_code;

    public $district_code;

    public $village_code;

    public $gender;

    public $gambar;

    public $new_gambar;

    // Password Fields
    public $current_password;

    public $new_password;

    public $new_password_confirmation;

    // Bank Fields
    public $banks = [];

    public $bank_id;

    public $nama_rekening;

    public $bank_name;

    public $nomor_rekening;

    public $bank_current_password;

    public $deletingBankId;

    public $deleteBankPassword;

    public $isEditBank = false;

    protected $listeners = ['refreshBanks' => 'loadBanks'];

    public function mount()
    {
        $user = Auth::user();
        abort_unless($user?->role === 'penyewa', 403);

        $this->name = $user->name;
        $this->email = $user->email;
        $this->nomor = $user->nomor;
        $this->birthday = $user->birthday;
        $this->alamat = $user->alamat;
        $this->kota = $user->kota;
        $this->province_code = $user->province_code;
        $this->regency_code = $user->regency_code;
        $this->district_code = $user->district_code;
        $this->village_code = $user->village_code;

        if (! $this->province_code && filled($user->kota) && $user->kota !== '-') {
            $normalizedKota = mb_strtoupper(trim((string) $user->kota));
            $synonyms = [
                'NANGGROE ACEH DARUSSALAM' => '11',
                'DI YOGYAKARTA' => '34',
                'DAERAH ISTIMEWA YOGYAKARTA' => '34',
                'BANGKA BELITUNG' => '19',
            ];

            if (isset($synonyms[$normalizedKota])) {
                $this->province_code = Provinsi::query()->where('code', $synonyms[$normalizedKota])->value('code');
            } else {
                $this->province_code = Provinsi::query()
                    ->whereNotNull('code')
                    ->get(['code', 'name'])
                    ->first(fn (Provinsi $province): bool => mb_strtoupper(trim((string) $province->name)) === $normalizedKota)
                    ?->code;
            }
        }

        $this->gender = $user->gender;
        $this->gambar = $user->gambar;

        $this->loadBanks();
    }

    public function loadBanks()
    {
        $ownerId = $this->getOwnerId();

        $this->banks = $this->bankQuery($ownerId)
            ->where(function ($query) {
                $query->where('nama', '!=', '')
                    ->orWhere('bank', '!=', '')
                    ->orWhere('norek', '!=', '');
            })
            ->get();
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function updatedProvinceCode($value): void
    {
        $this->province_code = $value ?: null;
        $this->regency_code = null;
        $this->district_code = null;
        $this->village_code = null;
        $this->resetValidation(['province_code', 'regency_code', 'district_code', 'village_code']);
    }

    public function updatedRegencyCode($value): void
    {
        $this->regency_code = $value ?: null;
        $this->district_code = null;
        $this->village_code = null;
        $this->resetValidation(['regency_code', 'district_code', 'village_code']);
    }

    public function updatedDistrictCode($value): void
    {
        $this->district_code = $value ?: null;
        $this->village_code = null;
        $this->resetValidation(['district_code', 'village_code']);
    }

    public function updatedVillageCode($value): void
    {
        $this->village_code = $value ?: null;
        $this->resetValidation(['village_code']);
    }

    public function updateProfile()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'nomor' => 'nullable|string|max:30',
            'birthday' => 'nullable|date',
            'gender' => 'nullable|string|max:50',
            'kota' => 'nullable|string|max:255',
            'province_code' => 'nullable|string|max:10',
            'regency_code' => 'nullable|string|max:10',
            'district_code' => 'nullable|string|max:15',
            'village_code' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:500',
            'new_gambar' => SecureImageStorage::rules(),
        ]);

        $province = $this->province_code
            ? Provinsi::query()->where('code', $this->province_code)->first()
            : null;
        if ($this->province_code && ! $province) {
            $this->addError('province_code', 'Provinsi tidak valid.');

            return;
        }

        $regency = $this->regency_code
            ? Regency::query()
                ->where('code', $this->regency_code)
                ->when($province, fn ($q) => $q->where('province_code', $province->code))
                ->first()
            : null;
        if ($this->regency_code && (! $province || ! $regency)) {
            $this->addError('regency_code', 'Kabupaten/Kota tidak sesuai dengan provinsi yang dipilih.');

            return;
        }

        $district = $this->district_code
            ? District::query()
                ->where('code', $this->district_code)
                ->when($regency, fn ($q) => $q->where('regency_code', $regency->code))
                ->first()
            : null;
        if ($this->district_code && (! $regency || ! $district)) {
            $this->addError('district_code', 'Kecamatan tidak sesuai dengan kabupaten/kota yang dipilih.');

            return;
        }

        $village = $this->village_code
            ? Village::query()
                ->where('code', $this->village_code)
                ->when($district, fn ($q) => $q->where('district_code', $district->code))
                ->first()
            : null;
        if ($this->village_code && (! $district || ! $village)) {
            $this->addError('village_code', 'Kelurahan/Desa tidak sesuai dengan kecamatan yang dipilih.');

            return;
        }

        $user = User::where('uid', Auth::user()->uid)->firstOrFail();
        $user->name = $this->name;
        $user->nomor = $this->nomor;
        $user->birthday = $this->birthday;
        $user->gender = $this->gender;
        $user->province_code = $province?->code;
        $user->province_name = $province?->name;
        $user->regency_code = $regency?->code;
        $user->regency_name = $regency?->name;
        $user->district_code = $district?->code;
        $user->district_name = $district?->name;
        $user->village_code = $village?->code;
        $user->village_name = $village?->name;

        if ($province) {
            $fullLocation = collect([
                $village?->name,
                $district?->name,
                $regency?->name,
                $province->name,
            ])->filter()->implode(', ');
            $user->kota = $fullLocation;
            $this->kota = $fullLocation;
        } else {
            $user->kota = $this->kota;
        }

        $user->alamat = $this->alamat;

        $oldImage = null;
        if ($this->new_gambar) {
            $oldImage = $user->gambar;
            $user->gambar = app(SecureImageStorage::class)->storeBasename($this->new_gambar, 'user');
            $this->gambar = $user->gambar;
            $this->new_gambar = null;
        }

        $user->save();
        $this->email = $user->email;
        app(SecureImageStorage::class)->delete('user', $oldImage);

        session()->flash('success', 'Profil berhasil diperbarui.');
        $this->dispatch('profile-saved');
    }

    public function updatePassword()
    {
        $this->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed|regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
        ], [
            'new_password.regex' => 'Password harus mengandung huruf dan angka.',
        ]);

        $user = User::where('uid', Auth::user()->uid)->firstOrFail();

        if (! Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', 'Password saat ini salah.');

            return;
        }

        $user->forceFill([
            'password' => Hash::make($this->new_password),
            'remember_token' => Str::random(60),
        ])->save();

        $user->tokens()->delete();
        request()->session()->regenerate();

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
        session()->flash('success', 'Password berhasil diubah.');
    }

    public function openBankModal($id = null)
    {
        $this->resetValidation();
        if ($id) {
            $bank = $this->bankQuery($this->getOwnerId())->findOrFail($id);
            $this->bank_id = $bank->id;
            $this->nama_rekening = $bank->nama;
            $this->bank_name = $bank->bank;
            $this->nomor_rekening = $bank->norek;
            $this->isEditBank = true;
        } else {
            $this->reset(['bank_id', 'nama_rekening', 'bank_name', 'nomor_rekening']);
            $this->isEditBank = false;
        }
        $this->bank_current_password = null;
        $this->dispatch('open-modal', name: 'bank-modal');
    }

    public function saveBank()
    {
        $this->validate([
            'bank_current_password' => 'required|string',
            'nama_rekening' => 'required|string|max:255',
            'bank_name' => 'required|string|max:100',
            'nomor_rekening' => ['required', 'string', 'max:50', 'regex:/^[0-9]+$/'],
        ]);

        $ownerId = $this->getOwnerId();
        $user = User::where('uid', Auth::user()->uid)->firstOrFail();

        if (! Hash::check($this->bank_current_password, $user->password)) {
            $this->addError('bank_current_password', 'Password konfirmasi tidak sesuai.');

            return;
        }

        if ($this->isEditBank) {
            $bank = $this->bankQuery($ownerId)->findOrFail($this->bank_id);
        } else {
            $bank = $this->bankQuery($ownerId)->first();

            if ($bank && $bank->nama && $bank->bank && $bank->norek) {
                session()->flash('error', 'Maksimal hanya diperbolehkan 1 rekening bank.');
                $this->dispatch('close-modal', name: 'bank-modal');

                return;
            }

            $bank ??= new Bank;
            $bank->uid = $ownerId;
            $bank->uid_user = $ownerId;
        }

        $bank->nama = $this->nama_rekening;
        $bank->bank = $this->bank_name;
        $bank->norek = $this->nomor_rekening;
        $bank->save();

        $this->bank_current_password = null;
        $this->loadBanks();
        $this->dispatch('close-modal', name: 'bank-modal');
        session()->flash('success', $this->isEditBank ? 'Rekening berhasil diperbarui.' : 'Rekening berhasil ditambahkan.');
    }

    public function confirmDeleteBank($id)
    {
        $this->bankQuery($this->getOwnerId())->findOrFail($id);
        $this->deletingBankId = $id;
        $this->deleteBankPassword = null;
        $this->dispatch('open-modal', name: 'delete-bank-modal');
    }

    public function deleteBank()
    {
        if (! $this->deletingBankId) {
            return;
        }

        $validator = validator([
            'deleteBankPassword' => $this->deleteBankPassword,
        ], [
            'deleteBankPassword' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
            $this->deleteBankPassword = null;

            return;
        }

        $user = Auth::user();

        if ($user->role === 'staff') {
            abort(403);
        }

        if (! Hash::check($this->deleteBankPassword, $user->password)) {
            $this->addError('deleteBankPassword', 'Password saat ini tidak sesuai.');
            $this->deleteBankPassword = null;

            return;
        }

        $bank = $this->bankQuery($this->getOwnerId())->find($this->deletingBankId);

        if (! $bank) {
            $this->addError('deleteBankPassword', 'Rekening tidak ditemukan atau bukan milik Anda.');
            $this->deleteBankPassword = null;

            return;
        }

        $bank->delete();

        $this->deletingBankId = null;
        $this->deleteBankPassword = null;
        $this->loadBanks();
        $this->dispatch('close-modal', name: 'delete-bank-modal');
        session()->flash('success', 'Rekening berhasil dihapus.');
    }

    protected function getOwnerId()
    {
        return Auth::user()->uid;
    }

    protected function bankQuery($ownerId)
    {
        return Bank::where(function ($query) use ($ownerId) {
            $query->where('uid_user', $ownerId)
                ->orWhere('uid', $ownerId);
        });
    }

    public function render()
    {
        $availableBanks = BankIndonesia::orderBy('name', 'asc')
            ->get()
            ->unique(fn ($bank) => mb_strtoupper(trim((string) $bank->name)))
            ->values();

        $provinces = Provinsi::query()
            ->whereNotNull('code')
            ->orderBy('name', 'asc')
            ->get(['id', 'code', 'name']);

        $regencies = $this->province_code
            ? Regency::query()
                ->where('province_code', $this->province_code)
                ->orderBy('name', 'asc')
                ->get(['id', 'province_code', 'code', 'name'])
            : collect();

        $districts = ($this->province_code && $this->regency_code)
            ? District::query()
                ->where('regency_code', $this->regency_code)
                ->orderBy('name', 'asc')
                ->get(['id', 'regency_code', 'code', 'name'])
            : collect();

        $villages = ($this->province_code && $this->regency_code && $this->district_code)
            ? Village::query()
                ->where('district_code', $this->district_code)
                ->orderBy('name', 'asc')
                ->get(['id', 'district_code', 'code', 'name'])
            : collect();

        return view('livewire.dashboard.settings-index', [
            'available_banks' => $availableBanks,
            'provinces' => $provinces,
            'regencies' => $regencies,
            'districts' => $districts,
            'villages' => $villages,
        ])->layout('layouts.unified');
    }
}

<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Jobs\sendEmailETransaksi;
use App\Jobs\sendEmailTrnsaksi;
use App\Mail\ProfileEmailChangeOtpMail;
use App\Models\ActivityLog;
use App\Models\Bank;
use App\Models\Cart;
use App\Models\Cash;
use App\Models\Contact;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Harga;
use App\Models\Landing;
use App\Models\Penarikan;
use App\Models\PlatformLegalProfile;
use App\Models\ProfileEmailChangeOtp;
use App\Models\Slider;
use App\Models\Talent;
use App\Models\Term;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Agreements\AgreementVersioningService;
use App\Services\Events\EventActivationGuardService;
use App\Services\Registrations\CheckoutRegistrationService;
use App\Services\SecureImageStorage;
use App\Services\Tickets\TicketReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class editController extends Controller
{
    public function __construct(private SecureImageStorage $images) {}

    public function editEvent(Request $request)
    {
        $request->validate([
            'fee' => 'required|numeric|min:0|max:100',
            'cover' => SecureImageStorage::rules(),
        ]);

        $event = Event::where('uid', $request->uid)->firstOrFail();

        $requestedStatus = strtolower((string) ($request->status ?? ''));
        $currentStatus = strtolower((string) $event->status);

        if ($requestedStatus === 'active' && $currentStatus !== 'active') {
            try {
                app(EventActivationGuardService::class)->activateForEvent($event, (string) Auth::user()?->uid, true);
            } catch (\Throwable $e) {
                return redirect('/admin/event/eventDetail/'.$request->uid)
                    ->with('error', $e->getMessage());
            }

            $event->refresh();
        } else {
            if ($request->filled('status')) {
                if ($currentStatus === 'active' && $requestedStatus === 'close') {
                    $event->status = 'close';
                } elseif ($requestedStatus !== 'active') {
                    $event->status = $request->status;
                }
            }
        }

        $tanggal = date('Y-m-d H:i', strtotime($request->tanggal));
        $event->event = $request->event;
        $event->alamat = $request->alamat;
        $event->tanggal = $tanggal;
        $event->fee = $request->fee;
        $event->deskripsi = $request->deskripsi;
        $event->map = $request->map;

        $oldCover = null;
        if ($request->hasFile('cover')) {
            $oldCover = $event->cover;
            $event->cover = $this->images->storeBasename($request->file('cover'), 'cover');
        }

        $event->save();
        $this->images->delete('cover', $oldCover);

        app(AgreementVersioningService::class)
            ->checkForContractualChanges($event, (string) Auth::user()?->uid);

        return redirect('/admin/event/eventDetail/'.$request->uid)->with('success', 'Berhasil di Update');
    }

    public function editTalent(Request $request)
    {
        $request->validate([
            'gambar' => SecureImageStorage::rules(),
        ]);

        $uid = $request->uid;
        $talent = $request->talent;

        $talents = Talent::where('id', $uid)->first();
        $talents->talent = $talent;

        $oldImage = null;
        if ($request->hasFile('gambar')) {
            $oldImage = $talents->gambar;
            $talents->gambar = $this->images->storeBasename($request->file('gambar'), 'talent');
        }
        $talents->save();
        $this->images->delete('talent', $oldImage);

        return redirect()->back()->with('success', 'Berhasil di Update');
    }

    public function editHarga(Request $request)
    {
        $id = $request->id;
        $harga = Harga::where('id', $id)->first();
        // dd($request->kategori);
        $harga->update([
            'kategori' => $request->kategori,
            'qty' => $request->qty,
            'harga' => $request->harga,
        ]);

        return redirect()->back()->with('editHarga', 'Harga Berhasil Di Ubah');
    }

    public function editSlide(Request $request)
    {
        $request->validate([
            'gambar' => SecureImageStorage::rules(),
        ]);

        $slide = Slider::where('uid', $request->uid)->first();
        $slide->uid = $request->uid;
        $slide->title = $request->title;
        $slide->url = $request->url;
        $slide->sort = $request->sort;
        $oldImage = null;
        if ($request->hasFile('gambar')) {
            $oldImage = $slide->gambar;
            $slide->gambar = $this->images->storeBasename($request->file('gambar'), 'slide');
        }
        $slide->save();
        $this->images->delete('slide', $oldImage);

        return redirect()->back()->with('editSlide', 'Slide Berhasil Diubah');
    }

    public function profile()
    {
        $dataUser = User::where('uid', Auth::user()->uid)->firstOrFail();
        $provinsi = Cache::get('indonesia_provinces_list', []);

        if (! is_array($provinsi) || $provinsi === []) {
            try {
                $http = Http::timeout(5)->get('https://www.emsifa.com/api-wilayah-indonesia/api/provinces.json');
                $decoded = $http->successful() ? $http->json() : [];

                if (is_array($decoded) && $decoded !== []) {
                    $provinsi = $decoded;
                    Cache::put('indonesia_provinces_list', $provinsi, now()->addDay());
                } else {
                    $provinsi = [];
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal memuat daftar provinsi profil', [
                    'error' => $e->getMessage(),
                ]);
                $provinsi = [];
            }
        }

        return view(
            'frontend.page.editProfile',
            [
                'title' => 'Edit Profile',
                'dataUser' => $dataUser,
                'provinsi' => $provinsi,
            ]
        );
    }

    public function editProfile(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'nomor' => 'nullable|numeric',
            'gender' => 'required|string|max:10',
            'birthday' => 'required|string|max:255',
            'kota' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'gambar' => SecureImageStorage::rules(),
        ]);
        $validate->validate();
        $user = User::where('uid', Auth::user()->uid)->firstOrFail();
        $user->name = $request->input('name');
        $user->nomor = $request->input('nomor') ?? '';
        $user->gender = $request->input('gender');
        $user->birthday = $request->input('birthday');
        $user->kota = $request->input('kota');
        $user->alamat = $request->input('alamat');
        $oldImage = null;
        if ($request->hasFile('gambar')) {
            $oldImage = $user->gambar;
            $user->gambar = $this->images->storeBasename($request->file('gambar'), 'user');
        }

        $user->save();
        $this->images->delete('user', $oldImage);

        return redirect()->back()->with('editProfile', 'Profile Berhasil Diubah');
    }

    public function updateProfilePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed|regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
        ], [
            'password.regex' => 'Password harus mengandung huruf dan angka.',
        ]);

        $user = User::where('uid', Auth::user()->uid)->firstOrFail();

        if (! Hash::check($request->current_password, $user->password)) {
            return redirect()->back()->withErrors([
                'current_password' => 'Password lama tidak sesuai.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        $user->tokens()->delete();
        $request->session()->regenerate();

        return redirect()->back()->with('editProfile', 'Password berhasil diubah.');
    }

    public function requestEmailChangeOtp(Request $request)
    {
        $request->validate([
            'new_email' => 'required|email',
        ]);

        $user = User::where('uid', Auth::user()->uid)->firstOrFail();
        $newEmail = Str::lower(trim((string) $request->new_email));

        if ($user->google_id) {
            return redirect()->back()->withErrors([
                'new_email' => 'Akun Google tidak dapat mengganti email dari profile. Silakan gunakan akun Google yang sesuai.',
            ]);
        }

        if (Str::lower($user->email) === $newEmail) {
            return redirect()->back()->with('editProfile', 'Email baru sama dengan email saat ini.');
        }

        Validator::make(['new_email' => $newEmail], [
            'new_email' => ['required', 'email', Rule::unique('users', 'email')],
        ])->validate();

        $rateLimitKey = $this->emailOtpRateLimitKey($user, $newEmail, $request);

        if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
            return redirect()->back()->withErrors([
                'new_email' => 'Terlalu banyak permintaan OTP. Silakan coba lagi beberapa saat.',
            ]);
        }

        RateLimiter::hit($rateLimitKey, 600);

        $recentOtp = ProfileEmailChangeOtp::query()
            ->where('user_uid', $user->uid)
            ->where('new_email', $newEmail)
            ->active()
            ->latest()
            ->first();

        if ($recentOtp && $recentOtp->last_sent_at?->greaterThan(now()->subSeconds(60))) {
            return redirect()->back()
                ->with('editProfile', 'Jika email valid, kode OTP akan dikirim.')
                ->withInput(['new_email' => $newEmail])
                ->with('pending_email_change', $newEmail);
        }

        ProfileEmailChangeOtp::query()
            ->where('user_uid', $user->uid)
            ->active()
            ->update(['used_at' => now()]);

        $otp = (string) random_int(100000, 999999);

        ProfileEmailChangeOtp::create([
            'user_uid' => $user->uid,
            'current_email' => $user->email,
            'new_email' => $newEmail,
            'otp_hash' => hash('sha256', $otp),
            'purpose' => ProfileEmailChangeOtp::PURPOSE,
            'expires_at' => now()->addMinutes(10),
            'last_sent_at' => now(),
        ]);

        Mail::to($newEmail)->send(new ProfileEmailChangeOtpMail($user, $otp));

        return redirect()->back()
            ->with('editProfile', 'Jika email valid, kode OTP akan dikirim.')
            ->withInput(['new_email' => $newEmail])
            ->with('pending_email_change', $newEmail);
    }

    public function verifyEmailChangeOtp(Request $request)
    {
        $request->validate([
            'new_email' => 'required|email',
            'otp' => 'required|digits:6',
        ]);

        $user = User::where('uid', Auth::user()->uid)->firstOrFail();
        $newEmail = Str::lower(trim((string) $request->new_email));

        $result = DB::transaction(function () use ($request, $user, $newEmail): true|string {
            $otp = ProfileEmailChangeOtp::query()
                ->where('user_uid', $user->uid)
                ->where('new_email', $newEmail)
                ->active()
                ->latest()
                ->lockForUpdate()
                ->first();

            if (! $otp || ! $otp->isUsable()) {
                return 'Kode OTP tidak valid atau sudah kedaluwarsa.';
            }

            if (! $otp->verifyOtp((string) $request->otp)) {
                $otp->increment('attempts');

                return 'Kode OTP tidak valid atau sudah kedaluwarsa.';
            }

            if (User::where('email', $newEmail)->where('uid', '!=', $user->uid)->exists()) {
                return 'Email baru sudah digunakan.';
            }

            $lockedUser = User::where('uid', $user->uid)->lockForUpdate()->firstOrFail();
            $oldEmail = $lockedUser->email;

            $lockedUser->forceFill([
                'email' => $newEmail,
                'email_verified_at' => now(),
            ])->save();

            $otp->forceFill(['used_at' => now()])->save();

            ActivityLog::safeCreate([
                'user_uid' => $lockedUser->uid,
                'activity' => 'Profile Email Changed',
                'description' => 'Email profile diubah dari '.$oldEmail.' ke '.$newEmail,
                'impact_level' => 'Medium',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'session_id' => request()->session()->getId(),
            ]);

            return true;
        });

        if ($result !== true) {
            return redirect()->back()->withErrors([
                'otp' => $result,
            ])->withInput(['new_email' => $newEmail]);
        }

        return redirect()->back()->with('editProfile', 'Email berhasil diverifikasi dan diubah.');
    }

    private function emailOtpRateLimitKey(User $user, string $newEmail, Request $request): string
    {
        return 'profile-email-otp:'.sha1($user->uid.'|'.$newEmail.'|'.$request->ip());
    }

    public function editLogo(Request $request)
    {
        $request->validate([
            'logo' => SecureImageStorage::rules(),
        ]);

        // dd($data);
        $logo = Landing::where('id', $request->id)->first();
        // dd($logo);
        if ($logo === null) {
            $save = new Landing;
            $save->description = '';
            $save->keyword = '';
            if ($request->hasFile('logo')) {
                $save->logo = $this->images->storeBasename($request->file('logo'), 'logo');
            }
            $save->save();
        } else {
            $oldLogo = null;
            if ($request->hasFile('logo')) {
                $oldLogo = $logo->logo;
                $logo->logo = $this->images->storeBasename($request->file('logo'), 'logo');
            }
            $logo->save();
            $this->images->delete('logo', $oldLogo);
        }

        return redirect()->back()->with('editLogo', 'Logo Berhasil Diubah');
    }

    public function editIcon(Request $request)
    {
        $request->validate([
            'icon' => SecureImageStorage::rules(),
        ]);

        // dd($data);
        $logo = Landing::where('id', $request->id)->first();
        // dd($logo);
        if ($logo === null) {
            $save = new Landing;
            $save->description = '';
            $save->keyword = '';
            if ($request->hasFile('icon')) {
                $save->icon = $this->images->storeBasename($request->file('icon'), 'logo');
            }
            $save->save();
        } else {
            $oldIcon = null;
            if ($request->hasFile('icon')) {
                $oldIcon = $logo->icon;
                $logo->icon = $this->images->storeBasename($request->file('icon'), 'logo');
            }
            $logo->save();
            $this->images->delete('logo', $oldIcon);
        }

        return redirect()->back()->with('editLogo', 'Logo Berhasil Diubah');
    }

    public function editDeskripis(Request $request)
    {
        $id = $request->id;
        $des = $request->description;
        $deskripis = Landing::where('id', $id)->first();

        $deskripis->description = $des;
        $deskripis->save();

        return redirect()->back()->with('success', 'Deskripsi Meta Berhasil di Ubah');
    }

    public function editKeyword(Request $request)
    {
        $id = $request->id;
        $key = $request->keyword;
        $keyword = Landing::where('id', $id)->first();

        $keyword->keyword = $key;
        $keyword->save();

        return redirect()->back()->with('success', 'Keyword Meta Berhasil di Ubah');
    }

    public function editTerm(Request $request)
    {
        $term = Term::where('uid', $request->uid)->first();

        $term->title = $request->title;
        $term->term = $request->term;
        $term->save();

        return redirect()->back()->with('editTerm', 'Term Berhasil Diubah');
    }

    public function editUser(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'uid' => 'required|string',
        ]);

        $user = User::where('uid', $request->uid)->firstOrFail();

        $normalizedEmail = Str::lower(trim((string) $request->input('email')));
        $request->merge(['email' => $normalizedEmail]);

        $validate = Validator::make($request->all(), [
            'nama' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'tanggal' => 'nullable|date',
            'kota' => 'nullable|string|max:50',
            'alamat' => 'required|string|max:255',
            'nomor' => 'required|numeric',
            'gender' => 'required|string|max:20',
            'password' => ['nullable', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
            'poto' => SecureImageStorage::rules(),
        ], [
            'password.regex' => 'Password harus mengandung huruf dan angka.',
        ]);
        $validate->validate();

        $user->name = $request->nama;
        $user->email = $normalizedEmail;
        if ($request->filled('tanggal')) {
            $user->birthday = $request->tanggal;
        }
        if ($request->filled('kota')) {
            $user->kota = $request->kota;
        }
        $user->alamat = $request->alamat;
        $user->nomor = $request->nomor;
        $user->gender = $request->gender;

        $oldImage = null;
        if ($request->hasFile('poto')) {
            $oldImage = $user->gambar;
            $user->gambar = $this->images->storeBasename($request->file('poto'), 'user');
        }

        if (filled($request->password)) {
            $user->password = Hash::make($request->password);
        }
        $user->save();
        $this->images->delete('user', $oldImage);

        if ($user->role === 'penyewa') {
            return redirect()->back()->with('editUser', 'Penyewa Berhasil Diubah');
        }

        return redirect()->back()->with('editUser', 'Admin Berhasil Diubah');
    }

    public function editCashes(Request $request)
    {
        $this->ensureAdmin();

        $validate = Validator::make($request->all(), [
            'uid' => 'required|string',
            'nama' => 'required|string|max:255',
            'email' => 'required|string|email',
            'lahir' => 'date',
            'alamat' => 'required|string|max:255',
            'nomor' => 'required|numeric',
            'gender' => 'required|string|max:20',
        ]);
        $validate->validate();

        $cashes = Cash::where('uid', $request->uid)->firstOrFail();
        $cashes->name = $request->nama;
        $cashes->email = $request->email;
        $cashes->lahir = $request->lahir;
        $cashes->alamat = $request->alamat;
        $cashes->nomor = $request->nomor;
        $cashes->gender = $request->gender;
        $cashes->save();

        return redirect()->back()->with('success', 'Cashes Berhasil Diubah');
    }

    public function setujuiEvent($data)
    {
        $this->ensureAdmin();

        $event = Event::where('uid', $data)->firstOrFail();

        try {
            app(EventActivationGuardService::class)->activateForEvent($event, (string) Auth::user()?->uid, true);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('konfirmasi', 'Event Berhasil di Setujui dan di publish');
    }

    public function editStatusInvoice(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'uid' => 'required|string',
        ]);

        DB::transaction(function () use ($request) {
            $penarikan = Penarikan::where('uid', $request->uid)->lockForUpdate()->firstOrFail();

            $status = strtoupper((string) $penarikan->status);

            if ($status === Penarikan::STATUS_PENDING) {
                $penarikan->fill(array_merge([
                    'status' => Penarikan::STATUS_PROCESSING,
                    'processing_at' => now(),
                ], $this->ownerBankSnapshot()));
                $penarikan->save();

                return;
            }

            if ($status === Penarikan::STATUS_PROCESSING) {
                $penarikan->fill(array_merge([
                    'status' => Penarikan::STATUS_SUCCESS,
                    'approved_at' => now(),
                ], $this->ownerBankSnapshot()));
                $penarikan->save();

                return;
            }

            return back()
                ->with('error', 'Penarikan hanya dapat disetujui jika masih pending atau processing.')
                ->throwResponse();
        }, 3);

        return redirect()->back()->with('success', 'Konfirmasi Berhasil');
    }

    public function editTransaksi(Request $request)
    {
        $this->ensureAdmin();

        $request->validate([
            'uid' => ['required', 'string'],
            'status' => ['required', 'string'],
        ]);

        throw ValidationException::withMessages([
            'status' => 'Perubahan status transaksi langsung sudah dinonaktifkan.',
        ]);
    }

    public function settleTransaksi(
        Request $request,
        TicketReservationService $reservationService,
        CheckoutRegistrationService $registrationService
    ) {
        $this->ensureAdmin();

        $validated = $request->validate([
            'uid' => ['required', 'string'],
        ]);

        $result = DB::transaction(function () use ($validated, $reservationService, $registrationService) {
            $cart = Cart::where('uid', $validated['uid'])->lockForUpdate()->firstOrFail();

            if ($cart->status === Cart::STATUS_SUCCESS) {
                return ['cart' => $cart, 'transitioned' => false, 'successful' => true];
            }

            if ($cart->status !== Cart::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'transaction' => 'Hanya transaksi PENDING yang dapat dikonfirmasi berhasil.',
                ]);
            }

            $transaction = Transaction::where('invoice', $cart->invoice)
                ->lockForUpdate()
                ->first();

            if (! $transaction || $transaction->status_transaksi !== Cart::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'transaction' => 'Data pembayaran PENDING tidak ditemukan.',
                ]);
            }

            $transitioned = $reservationService->settleLockedCart(
                $cart,
                $cart->payment_type ?: $transaction->payment_type ?: 'manual'
            );

            $registrationService->syncStatus(
                $cart,
                $cart->status === Cart::STATUS_SUCCESS
                    ? EventRegistration::STATUS_SUCCESS
                    : EventRegistration::STATUS_PENDING
            );

            return [
                'cart' => $cart,
                'transitioned' => $transitioned,
                'successful' => $cart->status === Cart::STATUS_SUCCESS,
            ];
        }, 3);

        if (! $result['successful']) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Transaksi memerlukan pemeriksaan pembayaran.'], 422);
            }

            return redirect()->back()->with('error', 'Transaksi memerlukan pemeriksaan pembayaran.');
        }

        if ($result['transitioned']) {
            $this->dispatchTransactionTicketEmail($result['cart']);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Transaksi berhasil dikonfirmasi.']);
        }

        return redirect()->back()->with('success', 'Transaksi berhasil dikonfirmasi.');
    }

    private function ensureAdmin(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }

    private function ownerBankSnapshot(): array
    {
        if (! Schema::hasTable('platform_legal_profiles') || ! Schema::hasColumn('penarikans', 'owner_bank_name')) {
            return [];
        }

        $profile = PlatformLegalProfile::query()
            ->where('profile_key', PlatformLegalProfile::DEFAULT_KEY)
            ->first();

        if (! $profile) {
            return [];
        }

        return [
            'owner_bank_name' => $profile->bank_name,
            'owner_bank_account_number' => $profile->bank_account_number,
            'owner_bank_account_holder' => $profile->bank_account_holder,
        ];
    }

    private function dispatchTransactionTicketEmail(Cart $cart): void
    {
        try {
            if ($cart->payment_type === 'cash') {
                $cash = Cash::where('uid', $cart->uid)->first();

                if ($cash && filter_var($cash->email, FILTER_VALIDATE_EMAIL)) {
                    dispatch(new sendEmailTrnsaksi($cash->email, $cash->name, $cart->uid));
                }

                return;
            }

            $user = User::where('uid', $cart->user_uid)->first();

            if ($user) {
                dispatch(new sendEmailETransaksi($user, $cart));
            }
        } catch (\Throwable $exception) {
            Log::error('Gagal menjadwalkan email setelah konfirmasi transaksi.', [
                'cart_uid' => $cart->uid,
                'payment_type' => $cart->payment_type,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function editPro(Request $request)
    {

        $validate = Validator::make($request->all(), [
            'nama' => 'required|string',
            'nomor' => 'required|numeric',
            'email' => 'required|email',
            'date' => 'required|string',
            'gender' => 'required|string',
            'provinsi' => 'required|string',
            'alamat' => 'required|string',
            'img' => SecureImageStorage::rules(),
        ]);

        $validate->validate();
        $user = User::where('uid', Auth::user()->uid)->first();
        // dd($user);
        $user->name = $request->nama;
        $user->nomor = $request->nomor;
        $user->email = $request->email;
        $user->birthday = $request->date;
        $user->gender = $request->gender;
        $user->kota = $request->provinsi;
        $user->alamat = $request->alamat;

        $oldImage = null;
        if ($request->hasFile('img')) {
            $oldImage = $user->gambar;
            $user->gambar = $this->images->storeBasename($request->file('img'), 'user');
        }

        try {
            $user->save();
            $this->images->delete('user', $oldImage);

            return redirect()->back()->with('editProfile', 'Informasi Berhasil Di Update');
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->back()->with('error', 'Gagal Update. Silahkan coba lagi.');
        }
    }

    public function editRekening(Request $request)
    {

        $rek = Bank::where('uid', Auth::user()->uid)->first();
        if ($rek) {
            $rek->nama = $request->nama;
            $rek->bank = $request->bank;
            $rek->norek = $request->norek;
            // $rek->save();
        }
        try {
            $rek->save();

            return redirect()->back()->with('editRek', 'Rekening Berhasil Di Update');
        } catch (\Exception $e) {
            DB::rollback();

            return redirect()->back()->with('error', 'Gagal Update. Silahkan coba lagi.');
        }
    }

    public function editContact(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'sosmed' => 'string',
            'nama' => 'string',
            'link' => 'string|max:255|nullable',
            'icon' => SecureImageStorage::rules(),
        ]);
        $validate->validate();
        $con = Contact::where('id', $request->id)->first();
        $con->sosmed = $request->sosmed;
        $con->name = $request->nama;
        $con->link = $request->link == null ? '' : $request->link;
        $oldIcon = null;
        if ($request->hasFile('icon')) {
            $oldIcon = $con->icon;
            $con->icon = $this->images->storeBasename($request->file('icon'), 'sosmed');
        }
        $con->save();
        $this->images->delete('sosmed', $oldIcon);

        return redirect()->back()->with('success', 'Contact Berhasil Di Ubah');
    }
}

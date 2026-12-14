<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OAuthExchangeCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        // 1. Validasi input
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // 2. Cari user berdasarkan email
        $email = Str::lower(trim((string) $request->email));
        $user = User::where('email', $email)->first();

        // 3. Cek apakah user ada dan passwordnya cocok
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah!',
            ], 401);
        }

        // 4. Batasi akses hanya untuk role 'staff' atau 'penyewa'
        if ($denied = $this->ensureScannerAccess($user)) {
            return $denied;
        }

        RateLimiter::clear($email.':'.$request->ip());

        return $this->issueScannerLoginResponse($user);
    }

    public function exchangeGoogleCode(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => ['required', 'string', 'min:32', 'max:128'],
        ], [
            'code.required' => 'Code wajib diisi.',
            'code.string' => 'Code tidak valid.',
            'code.min' => 'Code tidak valid.',
            'code.max' => 'Code tidak valid.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Code tidak valid atau kedaluwarsa.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $codeHash = hash('sha256', trim((string) $validator->validated()['code']));

        $result = DB::transaction(function () use ($codeHash) {
            $record = OAuthExchangeCode::where('code_hash', $codeHash)
                ->where('app', 'scan')
                ->lockForUpdate()
                ->first();

            if (! $record) {
                return ['status' => 422, 'message' => 'Code tidak valid atau kedaluwarsa.'];
            }

            if ($record->used_at !== null) {
                return ['status' => 401, 'message' => 'Code sudah digunakan.'];
            }

            if ($record->expires_at->isPast()) {
                return ['status' => 422, 'message' => 'Code tidak valid atau kedaluwarsa.'];
            }

            $record->forceFill(['used_at' => now()])->save();

            return ['status' => 200, 'user_id' => $record->user_id];
        });

        if ($result['status'] !== 200) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], $result['status']);
        }

        $user = User::find($result['user_id']);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak ditemukan.',
            ], 422);
        }

        if ($denied = $this->ensureScannerAccess($user)) {
            return $denied;
        }

        return $this->issueScannerLoginResponse($user);
    }

    // Sekalian kita buatkan fungsi Logout
    public function logout(Request $request): JsonResponse
    {
        // Hapus token yang sedang digunakan
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil!',
        ], 200);
    }

    private function ensureScannerAccess(User $user): ?JsonResponse
    {
        if (! in_array($user->role, ['staff', 'penyewa'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak! Aplikasi ini hanya untuk petugas scanner.',
            ], 403);
        }

        if ($user->role === 'staff' && ! $user->parent_uid) {
            return response()->json([
                'success' => false,
                'message' => 'Akun staff belum terhubung ke penyewa.',
            ], 403);
        }

        return null;
    }

    private function issueScannerLoginResponse(User $user): JsonResponse
    {
        $token = $user->createToken('scanner-app-token')->plainTextToken;
        $owner = $user->role === 'staff'
            ? User::where('uid', $user->parent_uid)->first()
            : $user;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil!',
            'data' => [
                'user' => [
                    'uid' => $user->uid,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'parent_uid' => $user->parent_uid,
                    'owner_uid' => $owner?->uid,
                    'owner_name' => $owner?->name,
                    'gambar' => $user->gambar,
                ],
                'token' => $token,
            ],
        ], 200);
    }
}

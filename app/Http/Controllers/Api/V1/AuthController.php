<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use App\Services\Auth\AkunNonaktifService;
use App\Services\Auth\TokenApiService;
use App\Support\ApiError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function login(
        Request $request,
        TokenApiService $tokenService,
        AkunNonaktifService $akunNonaktif,
        CatatAudit $audit,
    ): JsonResponse {
        $validated = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = mb_strtolower($validated['username']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return ApiError::response(
                'too_many_attempts',
                "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
                429
            );
        }

        $user = Pengguna::query()->where('username', $validated['username'])->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password_hash)) {
            RateLimiter::hit($throttleKey, 60);
            $audit->log(null, 'login_failed', 'pengguna', null, ['username' => $validated['username']]);

            return ApiError::response('unauthenticated', 'Username atau kata sandi tidak sesuai.', 401);
        }

        if ($akunNonaktif->isDisabled($user->id)) {
            return ApiError::response('unauthenticated', 'Akun ini telah dinonaktifkan oleh Administrator.', 401);
        }

        RateLimiter::clear($throttleKey);
        $token = $tokenService->issueToken($user);
        $audit->log($user, 'login_api', 'pengguna', $user->id);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'role' => $user->role->value,
        ]);
    }

    public function logout(Request $request, TokenApiService $tokenService, CatatAudit $audit): Response
    {
        $bearer = $request->bearerToken();
        if (is_string($bearer) && $bearer !== '') {
            $tokenService->revokeToken($bearer);
        }
        $user = $request->user();
        $audit->log($user instanceof Pengguna ? $user : null, 'logout_api', 'pengguna', $user instanceof Pengguna ? $user->id : null);

        return response()->noContent();
    }
}

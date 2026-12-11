<?php

namespace App\Http\Middleware;

use App\Services\Auth\AkunNonaktifService;
use App\Services\Auth\TokenApiService;
use App\Support\ApiError;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function __construct(
        private readonly TokenApiService $tokenService,
        private readonly AkunNonaktifService $akunNonaktif,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        if (! is_string($bearer) || $bearer === '') {
            return ApiError::response('unauthenticated', 'Autentikasi diperlukan. Silakan login terlebih dahulu.', 401);
        }

        $user = $this->tokenService->resolveUser($bearer);
        if ($user === null || $this->akunNonaktif->isDisabled($user->id)) {
            return ApiError::response('unauthenticated', 'Token tidak valid atau akun dinonaktifkan.', 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);

        return $next($request);
    }
}

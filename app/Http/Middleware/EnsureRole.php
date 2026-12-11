<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Services\Auth\AkunNonaktifService;
use App\Support\ApiError;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function __construct(
        private readonly AkunNonaktifService $akunNonaktif,
    ) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user instanceof Pengguna) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiError::response('unauthenticated', 'Autentikasi diperlukan.', 401);
            }

            return redirect()->route('login');
        }

        if ($this->akunNonaktif->isDisabled($user->id)) {
            Auth::logout();
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiError::response('unauthenticated', 'Akun telah dinonaktifkan.', 401);
            }

            return redirect()->route('login')->withErrors(['username' => 'Akun Anda dinonaktifkan oleh Admin.']);
        }

        $allowed = array_map(static fn (string $r): Peran => Peran::from($r), $roles);
        if (! in_array($user->role, $allowed, true)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiError::response('forbidden', 'Anda tidak memiliki hak akses untuk tindakan ini.', 403);
            }
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}

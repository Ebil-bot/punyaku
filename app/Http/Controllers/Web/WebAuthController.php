<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use App\Services\Auth\AkunNonaktifService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Inertia\Response;

class WebAuthController extends Controller
{
    public function showLogin(): Response|RedirectResponse
    {
        $user = Auth::user();
        if ($user instanceof Pengguna) {
            return redirect($user->role->dashboardPath());
        }

        return Inertia::render('Auth/Login');
    }

    public function login(
        Request $request,
        AkunNonaktifService $akunNonaktif,
        CatatAudit $audit,
    ): RedirectResponse {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = mb_strtolower($credentials['username']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['username' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."]);
        }

        $user = Pengguna::query()->where('username', $credentials['username'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password_hash)) {
            RateLimiter::hit($throttleKey, 60);
            $audit->log(null, 'login_web_failed', 'pengguna', null, ['username' => $credentials['username']]);

            return back()
                ->withErrors(['username' => 'Username atau kata sandi tidak cocok. Periksa kembali lalu coba masuk lagi.']);
        }

        if ($akunNonaktif->isDisabled($user->id)) {
            return back()
                ->withErrors(['username' => 'Akun Anda berstatus nonaktif. Hubungi Administrator.']);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user);
        $request->session()->regenerate();
        $audit->log($user, 'login_web', 'pengguna', $user->id);

        return redirect()->intended($user->role->dashboardPath());
    }

    public function logout(Request $request, CatatAudit $audit): RedirectResponse
    {
        $user = $request->user();
        $audit->log($user instanceof Pengguna ? $user : null, 'logout_web', 'pengguna', $user instanceof Pengguna ? $user->id : null);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

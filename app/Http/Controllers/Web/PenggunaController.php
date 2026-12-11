<?php

namespace App\Http\Controllers\Web;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use App\Services\Auth\AkunNonaktifService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PenggunaController extends Controller
{
    public function index(AkunNonaktifService $akunNonaktif): Response
    {
        $disabledIds = $akunNonaktif->disabledUserIds();
        $users = Pengguna::query()->orderBy('id')->get()->map(static fn (Pengguna $u): array => [
            'id' => $u->id,
            'username' => $u->username,
            'role' => $u->role->value,
            'is_active' => ! in_array($u->id, $disabledIds, true),
        ])->values();

        $roles = array_map(static fn (Peran $r): array => [
            'value' => $r->value,
            'label' => $r->label(),
        ], Peran::cases());

        return Inertia::render('KelolaPengguna', [
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    public function store(StoreUserRequest $request, CatatAudit $audit): RedirectResponse
    {
        $validated = $request->validated();
        $rounds = max(12, (int) config('hashing.bcrypt.rounds', 12));
        $user = Pengguna::query()->create([
            'username' => $validated['username'],
            'password_hash' => Hash::make($validated['password'], ['rounds' => $rounds]),
            'role' => Peran::from($validated['role']),
        ]);

        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'create_user_ui', 'pengguna', $user->id, [
            'new_role' => $user->role->value,
        ]);

        return back()->with('status', "Akun {$user->username} berhasil ditambahkan.");
    }

    public function updateRole(Request $request, Pengguna $user, CatatAudit $audit): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::enum(Peran::class)],
        ]);
        $parsed = Peran::from($validated['role']);
        $user->update(['role' => $parsed]);

        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'update_user_role_ui', 'pengguna', $user->id, [
            'role' => $parsed->value,
        ]);

        return back()->with('status', "Peran {$user->username} diubah ke {$parsed->label()}.");
    }

    public function toggleActive(
        Request $request,
        Pengguna $user,
        AkunNonaktifService $akunNonaktif,
        CatatAudit $audit,
    ): RedirectResponse {
        $currentlyDisabled = $akunNonaktif->isDisabled($user->id);
        $akunNonaktif->setDisabled($user->id, ! $currentlyDisabled);

        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'toggle_user_active_ui', 'pengguna', $user->id, [
            'is_active' => $currentlyDisabled,
        ]);

        return back()->with('status', "Status akun {$user->username} diperbarui.");
    }

    public function resetPassword(Request $request, Pengguna $user, CatatAudit $audit): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        $rounds = max(12, (int) config('hashing.bcrypt.rounds', 12));
        $user->update([
            'password_hash' => Hash::make($validated['password'], ['rounds' => $rounds]),
        ]);

        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'reset_user_password_ui', 'pengguna', $user->id);

        return back()->with('status', "Kata sandi {$user->username} berhasil direset.");
    }
}

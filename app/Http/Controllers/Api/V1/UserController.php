<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Pengguna;
use App\Services\Audit\CatatAudit;
use App\Services\Auth\AkunNonaktifService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(AkunNonaktifService $akunNonaktif): JsonResponse
    {
        $disabledIds = $akunNonaktif->disabledUserIds();
        $users = Pengguna::query()->orderBy('id')->get()->map(static fn (Pengguna $u): array => [
            'id' => $u->id,
            'username' => $u->username,
            'role' => $u->role->value,
            'is_active' => ! in_array($u->id, $disabledIds, true),
            'created_at' => $u->created_at->toIso8601String(),
        ]);

        return response()->json($users);
    }

    public function store(StoreUserRequest $request, CatatAudit $audit): JsonResponse
    {
        $validated = $request->validated();

        $rounds = max(12, (int) config('hashing.bcrypt.rounds', 12));
        $user = Pengguna::query()->create([
            'username' => $validated['username'],
            'password_hash' => Hash::make($validated['password'], ['rounds' => $rounds]),
            'role' => Peran::from($validated['role']),
        ]);

        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'create_user', 'pengguna', $user->id, [
            'new_role' => $user->role->value,
        ]);

        return response()->json([
            'id' => $user->id,
            'username' => $user->username,
            'role' => $user->role->value,
            'is_active' => true,
            'created_at' => $user->created_at->toIso8601String(),
        ], 201);
    }

    public function update(
        UpdateUserRequest $request,
        Pengguna $user,
        AkunNonaktifService $akunNonaktif,
        CatatAudit $audit,
    ): JsonResponse {
        $validated = $request->validated();

        if (isset($validated['role'])) {
            $user->role = Peran::from($validated['role']);
        }
        if (isset($validated['password'])) {
            $rounds = max(12, (int) config('hashing.bcrypt.rounds', 12));
            $user->password_hash = Hash::make($validated['password'], ['rounds' => $rounds]);
        }
        $user->save();

        if (array_key_exists('is_active', $validated)) {
            $akunNonaktif->setDisabled($user->id, ! (bool) $validated['is_active']);
        }

        $actor = $request->user();
        $audit->log($actor instanceof Pengguna ? $actor : null, 'update_user', 'pengguna', $user->id, [
            'role' => $user->role->value,
            'is_active' => ! $akunNonaktif->isDisabled($user->id),
        ]);

        return response()->json([
            'id' => $user->id,
            'username' => $user->username,
            'role' => $user->role->value,
            'is_active' => ! $akunNonaktif->isDisabled($user->id),
            'created_at' => $user->created_at->toIso8601String(),
        ]);
    }
}

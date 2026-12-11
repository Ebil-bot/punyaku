<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user instanceof Pengguna ? [
                    'id' => $user->id,
                    'username' => $user->username,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                ] : null,
            ],
            'flash' => [
                'status' => $request->session()->get('status'),
                'importSummary' => $request->session()->get('importSummary'),
                'uploadErrors' => $request->session()->get('uploadErrors', []),
                'classificationResult' => $request->session()->get('classificationResult'),
                'stage2Result' => $request->session()->get('stage2Result'),
                'mlError' => $request->session()->get('mlError'),
                'createdEtiketId' => $request->session()->get('createdEtiketId'),
            ],
        ];
    }
}

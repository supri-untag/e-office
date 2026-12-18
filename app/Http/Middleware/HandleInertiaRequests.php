<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [...parent::share($request),
            'auth' => ['user' => $user ? [...$user->only('id', 'uuid', 'name', 'email', 'unit_id'), 'unit' => $user->unit?->name, 'roles' => $user->getRoleNames(), 'permissions' => $user->getAllPermissions()->pluck('name')] : null],
            'flash' => ['success' => fn () => $request->session()->get('success')],
            'notifications' => fn () => $user?->notifications()->latest()->limit(12)->get(['id', 'data', 'read_at', 'created_at']) ?? [],
            'unreadNotifications' => fn () => $user?->unreadNotifications()->count() ?? 0,
        ];
    }
}

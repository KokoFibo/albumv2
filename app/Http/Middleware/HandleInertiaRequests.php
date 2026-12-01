<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $u = $request->user();
        return [
            ...parent::share($request),
            'auth' => $u ? [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role,
                'avatar' => $u->avatarUrl(), 'used' => $u->used_bytes, 'quota' => $u->quota_bytes,
            ] : null,
            'flash' => ['toast' => fn () => $request->session()->get('toast')],
            'appName' => config('app.name'),
        ];
    }
}

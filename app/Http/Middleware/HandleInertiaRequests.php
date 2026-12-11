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

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? array_merge($user->toArray(), [
                    'two_factor_confirmed_at' => $user->two_factor_confirmed_at?->toISOString(),
                    'has_password' => $user->password !== null,
                ]) : null,
                // What the pages may offer; the routes enforce it.
                'can' => [
                    'manageCatalog' => $user?->can('manage-catalog') ?? false,
                ],
            ],
            'flash' => [
                'success' => function () use ($request) {
                    if ($request->session()->has('success')) {
                        return $request->session()->get('success');
                    }

                    $status = $request->session()->get('status');
                    if (!$status) {
                        return null;
                    }

                    $translationKey = 'app.status.' . $status;
                    $translated = __($translationKey);

                    // If __() returns the key itself, the translation doesn't exist;
                    // fall back to the raw status string (human-readable slug).
                    return $translated !== $translationKey ? $translated : $status;
                },
                'error' => fn () => $request->session()->get('error'),
            ],
            'translations' => __('app'),
            'locale' => app()->getLocale(),
        ];
    }
}


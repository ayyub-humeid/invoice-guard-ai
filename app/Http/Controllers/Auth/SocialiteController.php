<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class SocialiteController extends Controller
{
    /**
     * Redirect the user to the Google authentication page.
     */
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Obtain the user information from Google.
     */
    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();

            // Google signs in existing accounts only; it never creates one.
            if (! $user) {
                return redirect('/login')->with('error', __('app.errors.google_no_account'));
            }

            if (! $user->isActive()) {
                return redirect('/login')->with('error', __('app.errors.account_deactivated'));
            }

            // Update google_id and avatar if missing
            if (! $user->google_id) {
                $user->forceFill([
                    'google_id' => $googleUser->getId(),
                    'avatar'    => $googleUser->getAvatar(),
                ])->save();
            }

            Auth::login($user, true); // login and remember

            return redirect()->intended(config('fortify.home', '/'));
        } catch (\Exception $e) {
            return redirect('/login')->with('error', __('app.errors.google_failed'));
        }
    }
}

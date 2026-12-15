<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

/**
 * "Sign in with Google" for staff. Only verified accounts on the institutional
 * domain whose email the QA office registered under Accounts get in.
 * Accreditors never come through here; they use their share link + code.
 */
class GoogleController extends Controller
{
    public function redirect(Request $request)
    {
        abort_unless(filled(config('services.google.client_id')), 404);

        // Opened as a popup from a login page shown inside a frame (CPSU ONE's in-app tab):
        // Google refuses to run inside frames, so sign-in happens in this popup instead.
        $request->session()->put('google_popup', $request->boolean('popup'));

        return $this->driver()
            ->with(array_filter(['hd' => config('oas.allowed_domain'), 'prompt' => 'select_account']))
            ->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $google = $this->driver()->user();
        } catch (\Throwable $e) {
            Log::notice('Google sign-in failed', ['error' => $e->getMessage()]);

            return $this->deny('Google sign-in was cancelled or expired. Please try again.');
        }

        $email = mb_strtolower((string) $google->getEmail());
        $domain = mb_strtolower((string) config('oas.allowed_domain'));

        if (! ($google->user['email_verified'] ?? false)) {
            return $this->deny('That Google account has no verified email.');
        }
        if ($domain && ! str_ends_with($email, '@' . $domain)) {
            return $this->deny("Use your institutional account (@{$domain}).");
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user || $user->getRoleNames()->isEmpty()) {
            return $this->deny("{$email} isn't registered in the accreditation system. Ask the QA office to add your account.");
        }
        if ($user->google_sub && $user->google_sub !== $google->getId()) {
            return $this->deny('This email is linked to a different Google account. Contact the QA office.');
        }

        $user->forceFill(['google_sub' => $google->getId(), 'last_login_at' => now()])->save();
        Auth::login($user);
        $request->session()->regenerate();

        if ($request->session()->pull('google_popup')) {
            // Tell the framed login page (it is waiting) and close the popup.
            return response()->view('auth.google-popup', ['to' => $request->session()->pull('url.intended', route('dashboard'))]);
        }

        return redirect()->intended(route('dashboard'));
    }

    /** For the framed login page: has the popup finished signing this browser in yet? */
    public function check(Request $request)
    {
        return response()->json(['signed_in' => $request->user() !== null])->header('Cache-Control', 'no-store');
    }

    private function driver()
    {
        return Socialite::driver('google')->redirectUrl(route('auth.google.callback'));
    }

    private function deny(string $message)
    {
        session()->forget('google_popup'); // the popup then simply shows the login page with this message

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function showLogin() { return Inertia::render('Auth/Login'); }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:190', 'password' => 'required|string|max:200', 'remember' => 'nullable|boolean']);
        $key = 'login:'.Str::lower($d['email']).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['email' => "Too many attempts. Try again in {$s} seconds."]);
        }
        $user = User::where('email', Str::lower($d['email']))->first();
        if (!$user || !password_verify($d['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Incorrect email or password.']);
        }
        if ($user->status !== 'active') {
            throw ValidationException::withMessages(['email' => 'This account has been suspended. Please contact the administrator.']);
        }
        RateLimiter::clear($key);
        Auth::login($user, (bool) ($d['remember'] ?? false));
        $r->session()->regenerate();
        $user->forceFill(['last_active_at' => now()])->saveQuietly();
        return redirect('/');   // always land on Home
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/login');
    }

    // ---- forgot / reset password
    public function showForgot() { return Inertia::render('Auth/Forgot'); }

    public function sendReset(Request $r)
    {
        $r->validate(['email' => 'required|email|max:190']);
        Password::sendResetLink(['email' => Str::lower($r->input('email'))]);   // our own mail template, see User model
        // Same answer whether or not the address exists, so the form cannot be used to find out who is a member
        return back()->with('toast', ['type' => 'success', 'message' => 'If that address belongs to a member, a reset link is on its way.']);
    }

    public function showReset(Request $r, string $token)
    {
        return Inertia::render('Auth/Reset', ['token' => $token, 'email' => (string) $r->query('email')]);
    }

    public function reset(Request $r)
    {
        $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|string|min:8|max:128|confirmed']);
        $status = Password::reset(
            $r->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            }
        );
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired. Please request a new one.']);
        }
        return redirect('/login')->with('toast', ['type' => 'success', 'message' => 'Your password was changed. You can sign in now.']);
    }

    // ---- invitations (the only way to get an account)
    private function findInvitation(?string $token): ?Invitation
    {
        if (!$token || strlen($token) > 100) return null;
        $inv = Invitation::where('token_hash', hash('sha256', $token))->first();
        if (!$inv || $inv->state() !== 'pending') return null;
        if (User::where('email', $inv->email)->exists()) return null;
        return $inv;
    }

    public function showInvite(Request $r)
    {
        $inv = $this->findInvitation((string) $r->query('token'));
        return Inertia::render('Auth/Accept', ['token' => (string) $r->query('token'), 'email' => $inv?->email, 'valid' => (bool) $inv]);
    }

    public function acceptInvite(Request $r)
    {
        $d = $r->validate(['token' => 'required|string', 'name' => 'required|string|min:2|max:80', 'password' => 'required|string|min:8|max:128|confirmed']);
        $inv = $this->findInvitation($d['token']);
        if (!$inv) throw ValidationException::withMessages(['name' => 'This invitation is invalid or has expired.']);
        $user = DB::transaction(function () use ($inv, $d) {
            $u = User::create(['name' => trim($d['name']), 'email' => $inv->email, 'password' => $d['password'], 'role' => 'member', 'status' => 'active', 'quota_bytes' => $inv->quota_bytes, 'email_verified_at' => now()]);
            $inv->update(['accepted_at' => now()]);
            return $u;
        });
        Auth::login($user);
        $r->session()->regenerate();
        return redirect('/')->with('toast', ['type' => 'success', 'message' => 'Welcome! Your account is ready.']);
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\EmailChangeMail;
use App\Models\Photo;
use App\Models\User;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function show(Request $r)
    {
        $u = $r->user();
        return Inertia::render('Profile', ['profile' => ['name' => $u->name, 'email' => $u->email, 'avatar' => $u->avatarUrl(), 'joined' => $u->created_at->toIso8601String(), 'role' => $u->role]]);
    }

    public function update(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|min:2|max:80']);
        $r->user()->update(['name' => trim($d['name'])]);
        return back()->with('toast', ['type' => 'success', 'message' => 'Your name was updated.']);
    }

    /** The browser sends a 256 px square WebP (already cropped), so the file is tiny. */
    public function avatar(Request $r)
    {
        $r->validate(['avatar' => 'required|file|mimetypes:image/webp,image/jpeg,image/png|max:1024']);
        $u = $r->user();
        $old = $u->avatar_key;
        $ext = $r->file('avatar')->getMimeType() === 'image/webp' ? 'webp' : ($r->file('avatar')->getMimeType() === 'image/png' ? 'png' : 'jpg');
        $key = "users/{$u->id}/avatar-".Str::lower(Str::random(8)).".{$ext}";
        Storage::disk('r2')->put($key, $r->file('avatar')->get(), ['ContentType' => $r->file('avatar')->getMimeType()]);
        $u->update(['avatar_key' => $key]);
        if ($old) Media::delete([$old]);
        return back()->with('toast', ['type' => 'success', 'message' => 'Profile photo updated.']);
    }

    public function removeAvatar(Request $r)
    {
        $u = $r->user();
        if ($u->avatar_key) { Media::delete([$u->avatar_key]); $u->update(['avatar_key' => null]); }
        return back()->with('toast', ['type' => 'success', 'message' => 'Profile photo removed.']);
    }

    // ---- change email: confirm with the password, then confirm the new address from its inbox
    public function requestEmail(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:190|unique:users,email', 'password' => 'required|string']);
        if (!Hash::check($d['password'], $r->user()->password)) throw ValidationException::withMessages(['password' => 'That password is not correct.']);
        $link = URL::temporarySignedRoute('email.confirm', now()->addMinutes(60), ['user' => $r->user()->id, 'e' => Crypt::encryptString(Str::lower($d['email']))]);
        Mail::to(Str::lower($d['email']))->send(new EmailChangeMail($r->user()->name, $link));
        return back()->with('toast', ['type' => 'success', 'message' => 'We sent a confirmation link to the new address.']);
    }

    public function confirmEmail(Request $r, User $user)
    {
        try { $new = Crypt::decryptString((string) $r->query('e')); } catch (\Throwable) { abort(403); }
        if (User::where('email', $new)->where('id', '!=', $user->id)->exists()) {
            return redirect('/login')->with('toast', ['type' => 'error', 'message' => 'That address is already in use.']);
        }
        $user->forceFill(['email' => $new, 'email_verified_at' => now()])->save();
        return redirect('/profile')->with('toast', ['type' => 'success', 'message' => 'Your email address was changed.']);
    }

    public function password(Request $r)
    {
        $d = $r->validate(['current' => 'required|string', 'password' => 'required|string|min:8|max:128|confirmed']);
        if (!Hash::check($d['current'], $r->user()->password)) throw ValidationException::withMessages(['current' => 'That password is not correct.']);
        $r->user()->forceFill(['password' => $d['password']])->save();
        return back()->with('toast', ['type' => 'success', 'message' => 'Your password was changed.']);
    }

    public function settings(Request $r)
    {
        $u = $r->user();
        $live = Photo::ready()->where('user_id', $u->id);
        $trashed = Photo::onlyTrashed()->ready()->where('user_id', $u->id);
        $sessions = DB::table('sessions')->where('user_id', $u->id)->orderByDesc('last_activity')->limit(10)->get(['id', 'user_agent', 'last_activity'])
            ->map(fn ($x) => ['id' => $x->id, 'agent' => (string) $x->user_agent, 'at' => Carbon::createFromTimestamp($x->last_activity)->toIso8601String(), 'current' => $x->id === $r->session()->getId()]);
        return Inertia::render('Settings', [
            'me' => ['name' => $u->name, 'email' => $u->email, 'verified' => (bool) $u->email_verified_at],
            'storage' => [
                'used' => $u->used_bytes, 'quota' => $u->quota_bytes,
                'originals' => (int) (clone $live)->sum('size'),
                'variants' => (int) (clone $live)->selectRaw('coalesce(sum(sm_size + md_size + lg_size),0) as b')->value('b'),
                'trash' => (int) (clone $trashed)->selectRaw('coalesce(sum(size + sm_size + md_size + lg_size),0) as b')->value('b'),
                'photos' => (clone $live)->count(), 'albums' => $u->albums()->count(),
            ],
            'sessions' => $sessions,
        ]);
    }

    public function signOutOthers(Request $r)
    {
        DB::table('sessions')->where('user_id', $r->user()->id)->where('id', '!=', $r->session()->getId())->delete();
        return back()->with('toast', ['type' => 'success', 'message' => 'Other devices were signed out.']);
    }
}

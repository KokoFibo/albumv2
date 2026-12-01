<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\ShareLink;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShareController extends Controller
{
    private function owned(Request $r, Album $album): Album
    {
        abort_unless($album->user_id === $r->user()->id, 404, 'Album not found.');
        return $album;
    }

    public function show(Request $r, Album $album)
    {
        $this->owned($r, $album);
        return [
            'members' => DB::table('album_members as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.album_id', $album->id)
                ->orderBy('u.name')->get(['u.id', 'u.name', 'm.role', 'm.can_download as download']),
            // active members this album is not shared with yet (names only)
            'candidates' => User::where('status', 'active')->where('id', '!=', $album->user_id)
                ->whereNotIn('id', DB::table('album_members')->where('album_id', $album->id)->select('user_id'))
                ->orderBy('name')->get(['id', 'name']),
            'links' => ShareLink::where('album_id', $album->id)->whereNull('revoked_at')->where('expires_at', '>', now())->latest()
                ->get()->map(fn ($l) => ['id' => $l->id, 'allowDownload' => $l->allow_download, 'expiresAt' => $l->expires_at->toIso8601String(), 'createdAt' => $l->created_at->toIso8601String()]),
        ];
    }

    public function addMember(Request $r, Album $album)
    {
        $this->owned($r, $album);
        $d = $r->validate(['userId' => 'required|integer', 'role' => 'required|in:viewer,editor', 'download' => 'nullable|boolean']);
        $target = User::whereKey($d['userId'])->where('status', 'active')->first();
        abort_unless($target, 422, 'That member is not available.');
        abort_if($target->id === $r->user()->id, 422, 'You already own this album.');
        DB::table('album_members')->updateOrInsert(
            ['album_id' => $album->id, 'user_id' => $target->id],
            ['role' => $d['role'], 'can_download' => (bool) ($d['download'] ?? false), 'created_at' => now(), 'updated_at' => now()],
        );
        return ['name' => $target->name];
    }

    public function updateMember(Request $r, Album $album, User $user)
    {
        $this->owned($r, $album);
        $d = $r->validate(['role' => 'sometimes|in:viewer,editor', 'download' => 'sometimes|boolean']);
        $set = [];
        if (isset($d['role'])) $set['role'] = $d['role'];
        if (array_key_exists('download', $d)) $set['can_download'] = (bool) $d['download'];
        abort_if(!$set, 422, 'Nothing to change.');
        $n = DB::table('album_members')->where('album_id', $album->id)->where('user_id', $user->id)->update($set + ['updated_at' => now()]);
        abort_unless($n >= 0 && DB::table('album_members')->where('album_id', $album->id)->where('user_id', $user->id)->exists(), 404);
        return ['ok' => true];
    }

    /** The owner removes someone, or a member leaves the album by themselves. */
    public function removeMember(Request $r, Album $album, User $user)
    {
        abort_unless($album->user_id === $r->user()->id || $user->id === $r->user()->id, 404);
        DB::table('album_members')->where('album_id', $album->id)->where('user_id', $user->id)->delete();
        return ['ok' => true];
    }

    /** Guest link: no password, valid for exactly one hour, revocable. */
    public function createLink(Request $r, Album $album)
    {
        $this->owned($r, $album);
        $active = ShareLink::where('album_id', $album->id)->whereNull('revoked_at')->where('expires_at', '>', now())->count();
        abort_if($active >= 10, 409, 'This album already has 10 active links. Revoke one first.');
        $d = $r->validate(['amount' => 'nullable|integer|min:1|max:10000', 'unit' => 'nullable|in:hours,days,months']);
        $amount = (int) ($d['amount'] ?? 1);
        $expires = match ($d['unit'] ?? 'hours') { 'days' => now()->addDays($amount), 'months' => now()->addMonthsNoOverflow($amount), default => now()->addHours($amount) };
        abort_if($expires->gt(now()->addMonthsNoOverflow(12)), 422, 'A guest link can be valid for 12 months at most.');
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $link = ShareLink::create([
            'album_id' => $album->id, 'token_hash' => hash('sha256', $token),
            'allow_download' => $r->boolean('allowDownload'), 'expires_at' => $expires,
        ]);
        return ['id' => $link->id, 'expiresAt' => $link->expires_at->toIso8601String(), 'url' => url('/s').'#'.$token];
    }

    public function revokeLink(Request $r, ShareLink $link)
    {
        $album = Album::findOrFail($link->album_id);
        $this->owned($r, $album);
        $link->update(['revoked_at' => now()]);
        return ['ok' => true];
    }
}

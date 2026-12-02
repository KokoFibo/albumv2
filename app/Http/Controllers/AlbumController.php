<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AlbumController extends Controller
{
    /** Card data for the albums grid. */
    public static function albumCard(Album $a, array $counts, array $covers, ?User $viewer = null, array $roles = [], array $shares = []): array
    {
        $c = $covers[$a->id] ?? null;
        $mine = !$viewer || $a->user_id === $viewer->id;
        return [
            'id' => $a->id, 'name' => $a->name, 'description' => $a->description,
            'count' => (int) ($counts[$a->id] ?? 0), 'updatedAt' => $a->updated_at->toIso8601String(),
            'cover' => $c ? $c->card() : null,
            'mine' => $mine, 'role' => $mine ? 'owner' : ($roles[$a->id] ?? 'viewer'),
            'sharedWith' => $mine ? (int) ($shares[$a->id] ?? 0) : null,   // how many members this album is shared with
            'ownerName' => optional($a->owner)->name,
        ];
    }

    private static function roles(User $u, Collection $albums): array
    {
        return DB::table('album_members')->where('user_id', $u->id)->whereIn('album_id', $albums->pluck('id'))->pluck('role', 'album_id')->all();
    }

    /** album id => number of members it is shared with */
    public static function shareCounts(Collection $albums): array
    {
        return DB::table('album_members')->whereIn('album_id', $albums->pluck('id'))->selectRaw('album_id, count(*) as c')->groupBy('album_id')->pluck('c', 'album_id')->all();
    }

    private function cards(Request $r, Collection $albums): array
    {
        [$counts, $covers] = Album::summaries($albums);
        $roles = self::roles($r->user(), $albums);
        $shares = self::shareCounts($albums);
        return $albums->map(fn ($a) => self::albumCard($a, $counts, $covers, $r->user(), $roles, $shares))->values()->all();
    }

    public function index(Request $r)
    {
        $albums = Album::accessibleTo($r->user())->with('owner')->orderByDesc('updated_at')->get();
        return Inertia::render('Albums/Index', ['albums' => $this->cards($r, $albums)]);
    }

    public function shared(Request $r)
    {
        $albums = Album::accessibleTo($r->user())->where('albums.user_id', '!=', $r->user()->id)->with('owner')->orderByDesc('updated_at')->get();
        return Inertia::render('Albums/Shared', ['albums' => $this->cards($r, $albums)]);
    }

    /** Albums I can add photos to (for the "Add to album" picker). */
    public function options(Request $r)
    {
        $u = $r->user();
        return Album::accessibleTo($u)->orderBy('name')->get()->filter(fn ($a) => in_array($a->roleFor($u), ['owner', 'editor']))
            ->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'mine' => $a->user_id === $u->id])->values();
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|min:1|max:120', 'description' => 'nullable|string|max:500']);
        $album = Album::create(['user_id' => $r->user()->id, 'name' => trim($d['name']), 'description' => $d['description'] ?? null]);
        if ($r->wantsJson()) return ['id' => $album->id, 'name' => $album->name];
        return back()->with('toast', ['type' => 'success', 'message' => 'Album saved.']);
    }

    public function show(Request $r, Album $album)
    {
        $u = $r->user();
        $role = $album->roleFor($u);
        abort_unless($role, 404);
        [$counts, $covers] = Album::summaries(collect([$album]));
        return Inertia::render('Albums/Show', ['album' => [
            'id' => $album->id, 'name' => $album->name, 'description' => $album->description, 'role' => $role,
            'canDownload' => $album->canDownload($u), 'owner' => $album->owner->name, 'count' => (int) ($counts[$album->id] ?? 0),
            'updatedAt' => $album->updated_at->toIso8601String(), 'cover' => optional($covers[$album->id] ?? null)->card(),
            'sharedWith' => $role === 'owner' ? (int) (self::shareCounts(collect([$album]))[$album->id] ?? 0) : null,
        ], 'openShare' => $r->boolean('share') && $role === 'owner']);
    }

    public function update(Request $r, Album $album)
    {
        abort_unless(in_array($album->roleFor($r->user()), ['owner', 'editor'], true), 404);
        $d = $r->validate(['name' => 'required|string|min:1|max:120', 'description' => 'nullable|string|max:500']);
        $album->update(['name' => trim($d['name']), 'description' => $d['description'] ?? null]);
        return back()->with('toast', ['type' => 'success', 'message' => 'Album saved.']);
    }

    public function destroy(Request $r, Album $album)
    {
        abort_unless($album->user_id === $r->user()->id, 404);
        $album->delete();   // the photos stay in the library
        return redirect('/albums')->with('toast', ['type' => 'success', 'message' => 'Album deleted. Its photos are still in your library.']);
    }

    public function addPhotos(Request $r, Album $album)
    {
        $u = $r->user();
        abort_unless(in_array($album->roleFor($u), ['owner', 'editor'], true), 404);
        $ids = PhotoController::idsFrom($r);
        $own = Photo::ready()->where('user_id', $u->id)->whereIn('id', $ids)->pluck('id');
        $pos = (int) DB::table('album_photo')->where('album_id', $album->id)->max('position');
        $rows = $own->values()->map(fn ($id, $i) => ['album_id' => $album->id, 'photo_id' => $id, 'position' => $pos + $i + 1, 'added_at' => now()])->all();
        DB::table('album_photo')->insertOrIgnore($rows);
        $album->touch();
        return ['added' => count($rows)];
    }

    public function removePhotos(Request $r, Album $album)
    {
        $u = $r->user();
        $role = $album->roleFor($u);
        abort_unless(in_array($role, ['owner', 'editor'], true), 404);
        $ids = PhotoController::idsFrom($r);
        if ($role === 'editor') $ids = Photo::where('user_id', $u->id)->whereIn('id', $ids)->pluck('id')->all();   // editors only take out their own photos
        $n = DB::table('album_photo')->where('album_id', $album->id)->whereIn('photo_id', $ids)->delete();
        $album->touch();
        return ['removed' => $n];
    }

    public function cover(Request $r, Album $album)
    {
        abort_unless($album->user_id === $r->user()->id, 404);
        $d = $r->validate(['photoId' => 'required|string|size:26']);
        abort_unless(DB::table('album_photo')->where('album_id', $album->id)->where('photo_id', $d['photoId'])->exists(), 404);
        $album->update(['cover_photo_id' => $d['photoId']]);
        return ['ok' => true];
    }
}

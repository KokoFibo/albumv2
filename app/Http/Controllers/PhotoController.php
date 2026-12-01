<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Photo;
use App\Models\User;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PhotoController extends Controller
{
    public function page() { return Inertia::render('Photos', ['mode' => 'photos']); }
    public function favoritesPage() { return Inertia::render('Photos', ['mode' => 'favorites']); }

    /** One page of photos (JSON). Used by the grid for infinite scroll. */
    public function list(Request $r)
    {
        $u = $r->user();
        $mode = $r->query('mode', 'photos');
        $page = max(0, (int) $r->query('page', 0));
        $limit = min(60, max(1, (int) $r->query('limit', 60)));
        $dl = false;

        if ($mode === 'album') {
            $album = Album::accessibleTo($u)->findOrFail((string) $r->query('albumId'));
            $q = $album->photoQuery();
            $dl = $album->canDownload($u);
        } else {
            $q = Photo::query()->ready()->where('photos.user_id', $u->id);
            if ($mode === 'favorites') {
                $q->whereIn('photos.id', DB::table('favorites')->where('user_id', $u->id)->select('photo_id'));
            }
        }
        $term = trim(str_replace(['%', '_', '\\'], ' ', (string) $r->query('q', '')));
        if ($term !== '') $q->where('photos.filename', 'like', '%'.mb_substr($term, 0, 100).'%');

        match ($r->query('sort', 'new')) {
            'old' => $q->orderBy('photos.taken_at'),
            'name' => $q->orderBy('photos.filename'),
            default => $q->orderByDesc('photos.taken_at'),
        };
        $rows = $q->orderBy('photos.id')->offset($page * $limit)->limit($limit + 1)->get();
        $more = $rows->count() > $limit;
        $rows = $rows->take($limit);
        $fav = DB::table('favorites')->where('user_id', $u->id)->whereIn('photo_id', $rows->pluck('id'))->pluck('photo_id')->all();

        return ['photos' => $rows->map(fn ($p) => $p->card($u, $fav, $dl))->values(), 'more' => $more];
    }

    /** The same file (name and exact size) that is already in the library, or still being uploaded. */
    private function findDuplicate(User $u, string $filename, int $size): ?Photo
    {
        return Photo::where('user_id', $u->id)->where('filename', Str::limit(basename($filename), 250, ''))->where('size', $size)
            ->where(fn ($q) => $q->where('status', 'ready')->orWhere(fn ($w) => $w->where('status', 'pending')->where('created_at', '>', now()->subHours(2))))
            ->first();
    }

    /** Cheap check before the browser spends time resizing a file that is already uploaded. */
    public function check(Request $r)
    {
        $d = $r->validate(['filename' => 'required|string|max:255', 'size' => 'required|integer|min:1']);
        $dup = $this->findDuplicate($r->user(), $d['filename'], $d['size']);
        return $dup ? ['duplicate' => true, 'id' => $dup->id, 'ready' => $dup->status === 'ready'] : ['duplicate' => false];
    }

    /** Step 1 of an upload: reserve the photo and hand out one-time upload URLs straight to R2. */
    public function prepare(Request $r)
    {
        $u = $r->user();
        $d = $r->validate([
            'filename' => 'required|string|max:255',
            'mime' => 'required|in:image/jpeg,image/png,image/webp',
            'size' => 'required|integer|min:1|max:'.config('album.max_original_bytes'),
            'width' => 'required|integer|min:1|max:30000',
            'height' => 'required|integer|min:1|max:30000',
            'variantMime' => 'required|in:image/webp,image/jpeg',
            'variants.sm' => 'required|integer|min:1|max:'.config('album.max_variant_bytes'),
            'variants.md' => 'required|integer|min:1|max:'.config('album.max_variant_bytes'),
            'variants.lg' => 'required|integer|min:1|max:'.config('album.max_variant_bytes'),
        ]);
        if ($dup = $this->findDuplicate($u, $d['filename'], $d['size'])) {   // also guards against two uploads of the same file at the same moment
            return ['duplicate' => true, 'id' => $dup->id, 'ready' => $dup->status === 'ready'];
        }
        $total = $d['size'] + array_sum($d['variants']);
        abort_if($u->used_bytes + $total > $u->quota_bytes, 422, 'Not enough storage space left.');

        $id = Str::lower((string) Str::ulid());
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$d['mime']];
        $vext = $d['variantMime'] === 'image/webp' ? 'webp' : 'jpg';
        $base = "users/{$u->id}/{$id}";
        $photo = new Photo([
            'user_id' => $u->id, 'filename' => Str::limit(basename($d['filename']), 250, ''), 'mime' => $d['mime'], 'size' => $d['size'],
            'width' => $d['width'], 'height' => $d['height'], 'variant_mime' => $d['variantMime'], 'status' => 'pending',
            'original_key' => "{$base}/original.{$ext}", 'sm_key' => "{$base}/sm.{$vext}", 'md_key' => "{$base}/md.{$vext}", 'lg_key' => "{$base}/lg.{$vext}",
        ]);
        $photo->id = $id;
        $photo->save();

        return [
            'id' => $id,
            'uploads' => [
                'original' => Media::uploadUrl($photo->original_key, $d['mime']),
                'sm' => Media::uploadUrl($photo->sm_key, $d['variantMime']),
                'md' => Media::uploadUrl($photo->md_key, $d['variantMime']),
                'lg' => Media::uploadUrl($photo->lg_key, $d['variantMime']),
            ],
        ];
    }

    /** Step 2: the browser finished uploading. Verify the files really exist and are real images, then publish the photo. */
    public function complete(Request $r, Photo $photo)
    {
        abort_unless($photo->user_id === $r->user()->id && $photo->status === 'pending', 404);
        $d = $r->validate([
            'takenAt' => 'nullable|date', 'lqip' => 'nullable|string|max:6000', 'exif' => 'nullable|array',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180',
        ]);
        $disk = Storage::disk('r2');
        $sizes = [];
        foreach (['original' => 'original_key', 'sm' => 'sm_key', 'md' => 'md_key', 'lg' => 'lg_key'] as $k => $col) {
            try { $ok = $disk->exists($photo->$col); } catch (\Throwable) { $ok = false; }
            if (!$ok) $this->abandon($photo, 'The upload did not finish. Please try again.');
            $sizes[$k] = (int) $disk->size($photo->$col);
            $max = $k === 'original' ? config('album.max_original_bytes') : config('album.max_variant_bytes');
            if ($sizes[$k] < 1 || $sizes[$k] > $max) $this->abandon($photo, 'The file is too large.');
            $mime = $k === 'original' ? $photo->mime : $photo->variant_mime;
            $head = Media::head($photo->$col);
            if ($head === null || !Media::magicOk($head, $mime)) $this->abandon($photo, 'That file is not a valid image.');
        }
        $total = array_sum($sizes);

        DB::transaction(function () use ($photo, $d, $sizes, $total, $r) {
            $user = User::whereKey($r->user()->id)->lockForUpdate()->first();
            if ($user->used_bytes + $total > $user->quota_bytes) $this->abandon($photo, 'Not enough storage space left.');
            $exif = collect(Arr::only((array) ($d['exif'] ?? []), ['Make', 'Model', 'LensModel', 'FNumber', 'ExposureTime', 'ISO', 'FocalLength']))
                ->filter(fn ($v) => is_scalar($v))->map(fn ($v) => Str::limit((string) $v, 80, ''))->all();
            $photo->forceFill([
                'size' => $sizes['original'], 'sm_size' => $sizes['sm'], 'md_size' => $sizes['md'], 'lg_size' => $sizes['lg'],
                'taken_at' => isset($d['takenAt']) ? Carbon::parse($d['takenAt']) : now(),
                'exif' => $exif ?: null, 'lat' => $d['lat'] ?? null, 'lng' => $d['lng'] ?? null,
                'lqip' => isset($d['lqip']) && str_starts_with($d['lqip'], 'data:image/') ? $d['lqip'] : null,
                'status' => 'ready',
            ])->save();
            $user->increment('used_bytes', $total);
        });
        return ['photo' => $photo->fresh()->card($r->user())];
    }

    private function abandon(Photo $photo, string $message): never
    {
        Media::delete($photo->keys());
        $photo->forceDelete();
        abort(422, $message);
    }

    /** Details for the info panel. GPS is only ever returned to the owner. */
    public function show(Request $r, Photo $photo)
    {
        $u = $r->user();
        abort_unless($photo->visibleTo($u), 404);
        $mine = $photo->user_id === $u->id;
        return [
            'id' => $photo->id, 'name' => $photo->filename, 'mime' => $photo->mime, 'size' => $photo->size,
            'w' => $photo->width, 'h' => $photo->height, 'takenAt' => optional($photo->taken_at)->toIso8601String(),
            'uploadedAt' => $photo->created_at->toIso8601String(), 'exif' => $photo->exif ?? (object) [],
            'owner' => $mine ? null : $photo->user->name,
            'location' => $mine && $photo->lat !== null ? ['lat' => (float) $photo->lat, 'lng' => (float) $photo->lng] : null,
        ];
    }

    /** Owner: the untouched original file. Members with download rights: the 2560 px copy, which carries no metadata (no GPS). */
    public function download(Request $r, Photo $photo)
    {
        $u = $r->user();
        abort_unless($photo->visibleTo($u), 404);
        if ($photo->user_id === $u->id) {
            $key = $photo->original_key; $name = $photo->filename;
        } else {
            abort_unless($photo->memberCanDownload($u), 403, 'Downloads are not allowed for this album.');
            $key = $photo->lg_key;
            $name = pathinfo($photo->filename, PATHINFO_FILENAME).($photo->variant_mime === 'image/webp' ? '.webp' : '.jpg');
        }
        return redirect()->away(Media::url($key, ['bucket' => 300, 'download' => $name]));
    }

    public function trash(Request $r)
    {
        $ids = $this->ids($r);
        $n = Photo::where('user_id', $r->user()->id)->whereIn('id', $ids)->delete();   // soft delete: 30 days in Trash
        return ['moved' => $n];
    }

    public function favorite(Request $r, Photo $photo)
    {
        abort_unless($photo->visibleTo($r->user()), 404);
        DB::table('favorites')->insertOrIgnore(['user_id' => $r->user()->id, 'photo_id' => $photo->id, 'created_at' => now()]);
        return ['ok' => true];
    }

    public function unfavorite(Request $r, Photo $photo)
    {
        DB::table('favorites')->where('user_id', $r->user()->id)->where('photo_id', $photo->id)->delete();
        return ['ok' => true];
    }

    public static function idsFrom(Request $r): array
    {
        $r->validate(['ids' => 'required|array|min:1|max:500', 'ids.*' => 'string|size:26']);
        return array_values(array_unique($r->input('ids')));
    }

    private function ids(Request $r): array { return self::idsFrom($r); }
}

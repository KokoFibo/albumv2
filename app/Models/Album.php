<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Album extends Model
{
    use HasUlids;

    protected $guarded = [];

    public function owner() { return $this->belongsTo(User::class, 'user_id'); }

    public function scopeAccessibleTo(Builder $q, User $u): Builder
    {
        return $q->where(fn ($w) => $w->where('albums.user_id', $u->id)
            ->orWhereIn('albums.id', DB::table('album_members')->where('user_id', $u->id)->select('album_id')));
    }

    /** 'owner' | 'editor' | 'viewer' | null */
    public function roleFor(User $u): ?string
    {
        if ($this->user_id === $u->id) return 'owner';
        return DB::table('album_members')->where('album_id', $this->id)->where('user_id', $u->id)->value('role');
    }

    public function canDownload(User $u): bool
    {
        if ($this->user_id === $u->id) return true;
        return (bool) DB::table('album_members')->where('album_id', $this->id)->where('user_id', $u->id)->value('can_download');
    }

    /** Ready, not-trashed photo query for this album. */
    public function photoQuery(): Builder
    {
        return Photo::query()->ready()
            ->join('album_photo as ap', 'ap.photo_id', '=', 'photos.id')
            ->where('ap.album_id', $this->id)->select('photos.*');
    }

    /** Cover photo and photo count for a set of albums, in two queries. */
    public static function summaries(Collection $albums): array
    {
        $ids = $albums->pluck('id')->all();
        if (!$ids) return [[], []];
        $counts = DB::table('album_photo as ap')->join('photos as p', 'p.id', '=', 'ap.photo_id')
            ->whereIn('ap.album_id', $ids)->whereNull('p.deleted_at')->where('p.status', 'ready')
            ->selectRaw('ap.album_id as aid, count(*) as c')->groupBy('ap.album_id')->pluck('c', 'aid')->all();
        $covers = [];
        $explicit = $albums->pluck('cover_photo_id')->filter()->all();
        $byId = $explicit ? Photo::ready()->whereIn('id', $explicit)->get()->keyBy('id') : collect();
        foreach ($albums as $a) {
            if ($a->cover_photo_id && isset($byId[$a->cover_photo_id])) { $covers[$a->id] = $byId[$a->cover_photo_id]; continue; }
            $covers[$a->id] = Photo::ready()->join('album_photo as ap', 'ap.photo_id', '=', 'photos.id')
                ->where('ap.album_id', $a->id)->orderBy('ap.position')->orderBy('ap.added_at')->select('photos.*')->first();
        }
        return [$counts, $covers];
    }
}

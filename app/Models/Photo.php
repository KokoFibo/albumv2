<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Photo extends Model
{
    use HasUlids, SoftDeletes;

    protected $guarded = [];
    protected $casts = ['exif' => 'array', 'taken_at' => 'datetime', 'size' => 'integer', 'width' => 'integer', 'height' => 'integer'];

    public function user() { return $this->belongsTo(User::class); }

    public function scopeReady(Builder $q): Builder { return $q->where('photos.status', 'ready'); }

    public function keys(): array { return [$this->original_key, $this->sm_key, $this->md_key, $this->lg_key]; }

    public function totalBytes(): int { return $this->size + $this->sm_size + $this->md_size + $this->lg_size; }

    /** Owner, or a member of an album that contains this photo. */
    public function visibleTo(User $u): bool
    {
        if ($this->status !== 'ready') return false;
        if ($this->user_id === $u->id) return true;
        if ($this->deleted_at) return false;
        return $this->memberRow($u) !== null;
    }

    /** Does this member (not owner) have download rights through any album that contains the photo? */
    public function memberCanDownload(User $u): bool
    {
        $row = $this->memberRow($u, true);
        return $row !== null;
    }

    private function memberRow(User $u, bool $needDownload = false)
    {
        $q = DB::table('album_photo as ap')
            ->join('album_members as m', 'm.album_id', '=', 'ap.album_id')
            ->where('ap.photo_id', $this->id)->where('m.user_id', $u->id);
        if ($needDownload) $q->where('m.can_download', true);
        return $q->first();
    }

    /** What the grid and the viewer need. Three sizes let the browser pick the smallest sharp one (srcset). */
    public function card(?User $u = null, array $favIds = [], bool $dl = false): array
    {
        return [
            'id' => $this->id,
            'name' => $this->filename,
            'w' => $this->width, 'h' => $this->height,
            'takenAt' => optional($this->taken_at)->toIso8601String(),
            'size' => $this->size,
            'fav' => in_array($this->id, $favIds, true),
            'mine' => $u && $u->id === $this->user_id,
            'dl' => $dl || ($u && $u->id === $this->user_id),
            'lqip' => $this->lqip,
            'sm' => Media::url($this->sm_key), 'md' => Media::url($this->md_key), 'lg' => Media::url($this->lg_key),
        ];
    }
}

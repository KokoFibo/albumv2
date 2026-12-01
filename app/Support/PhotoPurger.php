<?php

namespace App\Support;

use App\Models\Photo;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PhotoPurger
{
    /** Deletes the files from R2 first, then the rows, then gives the storage back to the owners. Returns bytes freed. */
    public static function purge(Collection $photos): int
    {
        if ($photos->isEmpty()) return 0;
        Media::delete($photos->flatMap(fn (Photo $p) => $p->keys())->all());
        $freed = 0;
        foreach ($photos->groupBy('user_id') as $uid => $group) {
            $bytes = $group->sum(fn (Photo $p) => $p->status === 'ready' ? $p->totalBytes() : 0);
            $freed += $bytes;
            DB::table('users')->where('id', $uid)->update(['used_bytes' => DB::raw('greatest(0, used_bytes - '.(int) $bytes.')')]);
        }
        Photo::withTrashed()->whereIn('id', $photos->pluck('id'))->forceDelete();
        return $freed;
    }

    /** Removes every photo and the avatar of one member (used when an admin deletes the member). */
    public static function purgeUser(User $user): void
    {
        Photo::withTrashed()->where('user_id', $user->id)->chunkById(200, fn ($chunk) => self::purge($chunk));
        if ($user->avatar_key) Media::delete([$user->avatar_key]);
    }
}

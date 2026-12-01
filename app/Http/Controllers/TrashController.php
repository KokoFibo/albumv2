<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use App\Support\PhotoPurger;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TrashController extends Controller
{
    public function page() { return Inertia::render('Trash', ['days' => config('album.trash_days')]); }

    public function items(Request $r)
    {
        $days = config('album.trash_days');
        return Photo::onlyTrashed()->ready()->where('user_id', $r->user()->id)->orderByDesc('deleted_at')->limit(1000)->get()
            ->map(fn ($p) => $p->card($r->user()) + ['daysLeft' => max(0, (int) ceil(($p->deleted_at->timestamp + $days * 86400 - time()) / 86400))])->values();
    }

    public function restore(Request $r)
    {
        $n = Photo::onlyTrashed()->where('user_id', $r->user()->id)->whereIn('id', PhotoController::idsFrom($r))->restore();
        return ['restored' => $n];
    }

    public function destroy(Request $r)
    {
        $photos = Photo::onlyTrashed()->where('user_id', $r->user()->id)->whereIn('id', PhotoController::idsFrom($r))->get();
        return ['deleted' => $photos->count(), 'freed' => PhotoPurger::purge($photos)];
    }

    public function empty(Request $r)
    {
        $freed = 0; $n = 0;
        Photo::onlyTrashed()->where('user_id', $r->user()->id)->chunkById(200, function ($chunk) use (&$freed, &$n) {
            $n += $chunk->count();
            $freed += PhotoPurger::purge($chunk);
        });
        return ['deleted' => $n, 'freed' => $freed];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Album;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function __invoke(Request $r)
    {
        $albums = Album::accessibleTo($r->user())->with('owner')->orderByDesc('updated_at')->limit(4)->get();
        [$counts, $covers] = Album::summaries($albums);
        $roles = \Illuminate\Support\Facades\DB::table('album_members')->where('user_id', $r->user()->id)->whereIn('album_id', $albums->pluck('id'))->pluck('role', 'album_id')->all();
        $shares = AlbumController::shareCounts($albums);
        return Inertia::render('Home', [
            'albums' => $albums->map(fn ($a) => AlbumController::albumCard($a, $counts, $covers, $r->user(), $roles, $shares))->values(),
        ]);
    }
}

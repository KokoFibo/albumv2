<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\ShareLink;
use App\Support\Media;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GuestController extends Controller
{
    public function page() { return Inertia::render('Guest'); }

    /** What a guest sees: the photos of one album. No metadata, no GPS, nothing else. */
    public function open(Request $r)
    {
        $t = (string) $r->input('token', '');
        $gone = fn () => abort(404, 'This link has expired or is no longer available.');
        if (strlen($t) < 20 || strlen($t) > 100) $gone();
        $link = ShareLink::where('token_hash', hash('sha256', $t))->whereNull('revoked_at')->where('expires_at', '>', now())->first();
        if (!$link) $gone();
        $album = Album::find($link->album_id) ?? $gone();
        $until = $link->expires_at->timestamp;   // image URLs never outlive the link

        $photos = $album->photoQuery()->orderBy('ap.position')->orderBy('photos.taken_at')->get()->map(function ($p) use ($until, $link) {
            $name = pathinfo($p->filename, PATHINFO_FILENAME).($p->variant_mime === 'image/webp' ? '.webp' : '.jpg');
            return [
                'id' => $p->id, 'w' => $p->width, 'h' => $p->height, 'lqip' => $p->lqip,
                'sm' => Media::url($p->sm_key, ['bucket' => 600, 'until' => $until]),
                'md' => Media::url($p->md_key, ['bucket' => 600, 'until' => $until]),
                'lg' => Media::url($p->lg_key, ['bucket' => 600, 'until' => $until]),
                'download' => $link->allow_download ? Media::url($p->lg_key, ['bucket' => 600, 'until' => $until, 'download' => $name]) : null,
            ];
        })->values();

        return ['album' => ['name' => $album->name, 'description' => $album->description, 'count' => $photos->count()], 'expiresAt' => $link->expires_at->toIso8601String(), 'allowDownload' => $link->allow_download, 'photos' => $photos];
    }
}

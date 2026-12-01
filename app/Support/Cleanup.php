<?php

namespace App\Support;

use App\Models\Invitation;
use App\Models\JobRun;
use App\Models\Photo;
use App\Models\ShareLink;

class Cleanup
{
    /** Daily job: empties Trash after 30 days, drops unfinished uploads, forgets old links and invitations. */
    public static function run(): array
    {
        $run = JobRun::create(['job' => 'cleanup', 'started_at' => now(), 'ok' => false]);
        $sum = ['trashed' => 0, 'pending' => 0, 'links' => 0, 'invitations' => 0, 'freed' => 0];
        try {
            Photo::onlyTrashed()->where('deleted_at', '<', now()->subDays(config('album.trash_days')))->chunkById(200, function ($c) use (&$sum) {
                $sum['trashed'] += $c->count(); $sum['freed'] += PhotoPurger::purge($c);
            });
            Photo::where('status', 'pending')->where('created_at', '<', now()->subDay())->chunkById(200, function ($c) use (&$sum) {
                $sum['pending'] += $c->count(); PhotoPurger::purge($c);
            });
            $sum['links'] = ShareLink::where('expires_at', '<', now()->subDay())->delete();
            $sum['invitations'] = Invitation::whereNull('accepted_at')->where('expires_at', '<', now()->subDays(30))->delete();
            $run->update(['ok' => true, 'summary' => $sum, 'finished_at' => now()]);
        } catch (\Throwable $e) {
            report($e);
            $run->update(['ok' => false, 'summary' => ['error' => mb_substr($e->getMessage(), 0, 300)], 'finished_at' => now()]);
            throw $e;
        }
        return $sum;
    }
}

<?php

namespace App\Console\Commands;

use App\Support\Cleanup;
use Illuminate\Console\Command;

class AlbumCleanup extends Command
{
    protected $signature = 'album:cleanup';
    protected $description = 'Empty old Trash, remove unfinished uploads, forget expired links and invitations';

    public function handle(): int
    {
        $s = Cleanup::run();
        $this->info('Cleanup done: '.json_encode($s));
        return self::SUCCESS;
    }
}

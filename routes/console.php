<?php

use Illuminate\Support\Facades\Schedule;

// Needs one cron line on the server:  * * * * * cd /var/www/album && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('album:cleanup')->dailyAt('03:00');

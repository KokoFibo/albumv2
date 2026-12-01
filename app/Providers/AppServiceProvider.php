<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Cloudflare R2 through its S3-compatible API. The bucket stays private: the browser only ever sees signed URLs.
        config(['filesystems.disks.r2' => [
            'driver' => 's3',
            'key' => config('album.r2.key'),
            'secret' => config('album.r2.secret'),
            'region' => 'auto',
            'bucket' => config('album.r2.bucket'),
            'endpoint' => 'https://'.config('album.r2.account').'.r2.cloudflarestorage.com',
            'use_path_style_endpoint' => true,
            'visibility' => 'private',
            'throw' => true,
            // R2 does not understand the newer default checksums of the AWS SDK
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
        ]]);
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}

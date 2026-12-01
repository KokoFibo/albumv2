<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Signed, short-lived R2 URLs. The bucket stays private; nothing is ever public. */
class Media
{
    /**
     * The signature is made from a fixed start time (the beginning of a time window), so the very same URL is
     * returned for every request inside that window. That lets the browser cache images instead of
     * downloading them again on every page load.
     *
     * Options: bucket (window in seconds, default 6 h), until (unix time cap), download (file name -> attachment).
     */
    public static function url(?string $key, array $o = []): ?string
    {
        if (!$key) return null;
        $client = Storage::disk('r2')->getClient();
        $window = (int) ($o['bucket'] ?? 21600);
        $start = intdiv(time(), $window) * $window;
        $expires = $start + $window * 2;
        if (isset($o['until'])) $expires = min($expires, (int) $o['until']);
        $args = ['Bucket' => config('filesystems.disks.r2.bucket'), 'Key' => $key];
        if (!empty($o['download'])) {
            $name = preg_replace('/[^\w.\- ]+/u', '_', $o['download']);
            $args['ResponseContentDisposition'] = 'attachment; filename="'.$name.'"';
        }
        $request = $client->createPresignedRequest($client->getCommand('GetObject', $args), $expires, ['start_time' => $start]);
        return (string) $request->getUri();
    }

    /** A URL the browser uses to upload straight to R2 (PUT). */
    public static function uploadUrl(string $key, string $mime, int $minutes = 30): array
    {
        $r = Storage::disk('r2')->temporaryUploadUrl($key, now()->addMinutes($minutes), ['ContentType' => $mime]);
        return ['url' => $r['url'], 'headers' => ['Content-Type' => $mime]];
    }

    /** First bytes of an object, used to check that a file really is the image type it claims to be. */
    public static function head(string $key, int $bytes = 16): ?string
    {
        try {
            $client = Storage::disk('r2')->getClient();
            $r = $client->getObject(['Bucket' => config('filesystems.disks.r2.bucket'), 'Key' => $key, 'Range' => 'bytes=0-'.($bytes - 1)]);
            return (string) $r['Body'];
        } catch (\Throwable) {
            return null;
        }
    }

    public static function magicOk(string $b, string $mime): bool
    {
        return match ($mime) {
            'image/jpeg' => str_starts_with($b, "\xFF\xD8\xFF"),
            'image/png' => str_starts_with($b, "\x89PNG\r\n\x1A\n"),
            'image/webp' => strlen($b) >= 12 && substr($b, 0, 4) === 'RIFF' && substr($b, 8, 4) === 'WEBP',
            default => false,
        };
    }

    public static function delete(array $keys): void
    {
        $keys = array_values(array_filter($keys));
        if (!$keys) return;
        $client = Storage::disk('r2')->getClient();
        foreach (array_chunk($keys, 500) as $chunk) {
            try {
                $client->deleteObjects(['Bucket' => config('filesystems.disks.r2.bucket'), 'Delete' => ['Objects' => array_map(fn ($k) => ['Key' => $k], $chunk), 'Quiet' => true]]);
            } catch (\Throwable) {
                foreach ($chunk as $k) { try { Storage::disk('r2')->delete($k); } catch (\Throwable) {} }
            }
        }
    }
}

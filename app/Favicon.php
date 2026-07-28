<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * Fetches and caches a listing's favicon into public/favicons/{id}.{ext}.
 * Best-effort by design: a directory must never fail to save a listing just
 * because a remote icon was slow or missing.
 */
final class Favicon
{
    private const MAX_BYTES = 512000;   // 500 KB ceiling on a favicon
    private const ALLOWED = [
        'image/png'     => 'png',
        'image/x-icon'  => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
        'image/jpeg'    => 'jpg',
        'image/gif'     => 'gif',
        'image/svg+xml' => 'svg',
        'image/webp'    => 'webp',
    ];

    /** @return string|null public path (e.g. /favicons/12.png), or null on failure */
    public static function fetchFor(int $listingId, string $siteUrl, string $publicDir, int $timeout = 8): ?string
    {
        $host = parse_url($siteUrl, PHP_URL_HOST);
        $scheme = parse_url($siteUrl, PHP_URL_SCHEME);
        if (!is_string($host) || $host === '' || !in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $dir = rtrim($publicDir, '/') . '/favicons';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return null;
        }

        foreach (self::candidates($scheme, $host, $siteUrl) as $candidate) {
            $fetched = self::get($candidate, $timeout);
            if ($fetched === null) {
                continue;
            }
            [$body, $mime] = $fetched;
            $ext = self::ALLOWED[$mime] ?? null;
            if ($ext === null || $body === '') {
                continue;
            }
            // Reject anything that is not actually an image (SVG has no getimagesizefromstring)
            if ($ext !== 'svg' && @getimagesizefromstring($body) === false) {
                continue;
            }
            foreach (self::ALLOWED as $old) {           // drop any previous extension
                @unlink("$dir/$listingId.$old");
            }
            if (file_put_contents("$dir/$listingId.$ext", $body) === false) {
                return null;
            }
            return "/favicons/$listingId.$ext";
        }

        return null;
    }

    public static function delete(int $listingId, string $publicDir): void
    {
        foreach (array_unique(array_values(self::ALLOWED)) as $ext) {
            @unlink(rtrim($publicDir, '/') . "/favicons/$listingId.$ext");
        }
    }

    /** @return list<string> icon URLs to try, best first */
    private static function candidates(string $scheme, string $host, string $siteUrl): array
    {
        $urls = [];
        // 1) whatever the page declares
        $html = self::get($siteUrl, 5, 120000);
        if ($html !== null && stripos($html[1], 'text/html') !== false) {
            if (preg_match_all('#<link[^>]+rel=["\'][^"\']*icon[^"\']*["\'][^>]*>#i', $html[0], $m)) {
                foreach ($m[0] as $tag) {
                    if (preg_match('#href=["\']([^"\']+)["\']#i', $tag, $h)) {
                        $abs = self::absolutize(trim($h[1]), $siteUrl);
                        if ($abs !== null) {
                            $urls[] = $abs;
                        }
                    }
                }
            }
        }
        // 2) the conventional locations
        $urls[] = "$scheme://$host/favicon.ico";
        $urls[] = "$scheme://$host/favicon.png";
        return array_slice(array_values(array_unique($urls)), 0, 4);
    }

    private static function absolutize(string $href, string $base): ?string
    {
        if ($href === '' || str_starts_with($href, 'data:')) {
            return null;
        }
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        $p = parse_url($base);
        if (!isset($p['scheme'], $p['host'])) {
            return null;
        }
        $origin = $p['scheme'] . '://' . $p['host'];
        if (str_starts_with($href, '//')) {
            return $p['scheme'] . ':' . $href;
        }
        return $origin . '/' . ltrim($href, '/');
    }

    /** @return array{0:string,1:string}|null [body, content-type] */
    private static function get(string $url, int $timeout, int $maxBytes = self::MAX_BYTES): ?array
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_USERAGENT      => 'c00d-directory/2.0 favicon fetcher',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_NOPROGRESS     => false,
            CURLOPT_PROGRESSFUNCTION => static function ($ch, $dlTotal, $dlNow) use ($maxBytes) {
                return ($dlNow > $maxBytes || $dlTotal > $maxBytes) ? 1 : 0;   // abort oversize
            },
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $mime = (string) (curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: '');

        if (!is_string($body) || $status < 200 || $status >= 300) {
            return null;
        }
        $mime = strtolower(trim(explode(';', $mime)[0]));
        return [$body, $mime];
    }
}

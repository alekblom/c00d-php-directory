<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * Read-mostly JSON API.
 *
 * Exists so the directory can be run headless: a JavaScript front end, a mobile
 * app, or a static-site generator that fetches at build time. It is a thin
 * layer over Repo — the same queries the HTML pages use — so the two can never
 * disagree about what is published.
 *
 * Design notes:
 *  - Reads need no key. This is public data; the HTML pages serve it to anyone
 *    already. A key here would be security theatre while /c/{slug} stays open.
 *  - Writes (submissions) reuse the HTML form's guards exactly: honeypot is not
 *    applicable, but fill-time is replaced by the per-IP hourly cap, and
 *    submissions still arrive unpublished.
 *  - Every response carries an ETag. Static build pipelines re-fetch on every
 *    build; a 304 keeps that cheap.
 */
final class Api
{
    public const VERSION = 'v1';

    /** Hard ceiling regardless of what the client asks for. */
    private const MAX_PER_PAGE = 100;

    // ------------------------------------------------------------ output ---

    /**
     * Send a JSON response and stop.
     *
     * @param array<string,mixed> $payload
     * @param array<string,string> $headers
     */
    public static function send(array $payload, int $status = 200, array $headers = []): never
    {
        $body = json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($body === false) {
            $body = '{"error":{"code":"encoding_failed","message":"Response could not be encoded."}}';
            $status = 500;
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        self::cors();

        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }

        // Conditional GET — a build pipeline that re-fetches unchanged data
        // should pay for headers only.
        if ($status === 200) {
            $etag = '"' . substr(hash('sha256', $body), 0, 32) . '"';
            header('ETag: ' . $etag);
            header('Cache-Control: public, max-age=60');

            $sent = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
            if ($sent !== '' && $sent === $etag) {
                http_response_code(304);
                exit;
            }
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            exit;
        }

        echo $body;
        exit;
    }

    /** @param array<string,mixed> $extra */
    public static function error(string $code, string $message, int $status, array $extra = []): never
    {
        self::send(['error' => ['code' => $code, 'message' => $message] + $extra], $status);
    }

    /**
     * Cross-origin headers.
     *
     * A headless front end is by definition on another origin, so this is not
     * optional. Reads default to `*` because the data is public anyway;
     * narrowing it is available for anyone who wants it.
     */
    public static function cors(): void
    {
        $allowed = trim((string) Settings::get('api_cors_origins', '*'));
        $origin  = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));

        if ($allowed === '*' || $allowed === '') {
            header('Access-Control-Allow-Origin: *');
        } elseif ($origin !== '') {
            $list = array_filter(array_map('trim', explode(',', $allowed)));
            if (in_array($origin, $list, true)) {
                header('Access-Control-Allow-Origin: ' . $origin);
                // The response differs per origin, so caches must key on it.
                header('Vary: Origin');
            }
        }

        header('Access-Control-Allow-Methods: GET, POST, HEAD, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Access-Control-Max-Age: 86400');
    }

    // ------------------------------------------------------------- input ---

    public static function page(): int
    {
        return max(1, (int) ($_GET['page'] ?? 1));
    }

    public static function perPage(): int
    {
        $requested = (int) ($_GET['per_page'] ?? Settings::int('per_page'));
        return max(1, min(self::MAX_PER_PAGE, $requested));
    }

    public static function sort(): string
    {
        $sort = (string) ($_GET['sort'] ?? 'top');
        return array_key_exists($sort, Repo::SORTS) ? $sort : 'top';
    }

    /**
     * Read a JSON or form-encoded request body.
     *
     * @return array<string,mixed>
     */
    public static function body(): array
    {
        $type = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

        if (str_contains($type, 'application/json')) {
            $raw = file_get_contents('php://input') ?: '';
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }

        return $_POST;
    }

    // -------------------------------------------------------- serialising ---

    /**
     * Shape one listing for output.
     *
     * Only published data is ever exposed: internal columns (status, submitter
     * email, moderation notes) are omitted rather than filtered, so a new
     * column cannot leak by being forgotten here.
     *
     * @param array<string,mixed> $row
     * @param array<int,array<string,mixed>> $fieldValues values keyed by field id
     * @return array<string,mixed>
     */
    public static function listing(array $row, array $fieldValues = [], bool $detail = false): array
    {
        $out = [
            'id'          => (int) $row['id'],
            'slug'        => (string) $row['slug'],
            'name'        => (string) $row['name'],
            'url'         => (string) $row['url'],
            'description' => (string) ($row['description'] ?? ''),
            'favicon'     => self::absolute((string) ($row['favicon'] ?? '')),
            'rating'      => isset($row['rating_score']) && $row['rating_score'] !== null && $row['rating_score'] !== ''
                ? round((float) $row['rating_score'], 1)
                : null,
            'clicks'      => (int) ($row['clicks'] ?? 0),
            'featured'    => (bool) ($row['featured'] ?? false),
            'created_at'  => (string) ($row['created_at'] ?? ''),
            'links'       => [
                'self'  => self::url('/api/' . self::VERSION . '/listings/' . $row['slug']),
                'html'  => self::url('/l/' . $row['slug']),
                'visit' => self::url('/visit/' . (int) $row['id']),
            ],
        ];

        if (isset($row['category_id'])) {
            $out['category_id'] = $row['category_id'] === null ? null : (int) $row['category_id'];
        }
        if (isset($row['category_slug'])) {
            $out['category'] = [
                'slug' => (string) $row['category_slug'],
                'name' => (string) ($row['category_name'] ?? ''),
            ];
        }

        if ($fieldValues) {
            $out['fields'] = $fieldValues;
        }

        return Hooks::applyFilters('api_listing', $out, $row, $detail);
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    public static function category(array $row): array
    {
        $out = [
            'id'          => (int) $row['id'],
            'slug'        => (string) $row['slug'],
            'name'        => (string) $row['name'],
            'description' => (string) ($row['description'] ?? ''),
            'icon'        => (string) ($row['icon'] ?? ''),
            'count'       => isset($row['listing_count']) ? (int) $row['listing_count'] : null,
            'links'       => [
                'self' => self::url('/api/' . self::VERSION . '/categories/' . $row['slug']),
                'html' => self::url('/c/' . $row['slug']),
            ],
        ];

        return Hooks::applyFilters('api_category', $out, $row);
    }

    /**
     * Field values for one listing, labelled and keyed for a client that has
     * never seen the admin's field definitions.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function fieldValues(int $listingId, array $fields): array
    {
        $values = Repo::fieldValues($listingId);
        $out    = [];

        foreach ($fields as $field) {
            $vals = $values[(int) $field['id']] ?? [];
            if (!$vals) {
                continue;
            }
            $multi = in_array($field['type'], ['multiselect'], true);
            $out[] = [
                'key'   => (string) $field['key'],
                'label' => (string) $field['label'],
                'type'  => (string) $field['type'],
                'value' => $multi ? array_values($vals) : (string) reset($vals),
            ];
        }

        return $out;
    }

    /**
     * Pagination metadata.
     *
     * @return array<string,int>
     */
    public static function meta(int $total, int $page, int $perPage): array
    {
        return [
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'pages'    => $perPage > 0 ? (int) ceil($total / $perPage) : 0,
        ];
    }

    // ------------------------------------------------------------- helpers ---

    /** Absolute URL for a site-relative path. */
    public static function url(string $path): string
    {
        $scheme = (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off') ? 'https' : 'http';
        $host   = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

        return $scheme . '://' . $host . url($path);
    }

    /** Stored favicons are site-relative; a headless client needs them absolute. */
    private static function absolute(string $path): string
    {
        if ($path === '' || preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return self::url('/' . ltrim($path, '/'));
    }
}

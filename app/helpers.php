<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

function config(string $key, mixed $default = null): mixed
{
    global $config;
    return $config[$key] ?? $default;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || $sent === '' || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }
}

/**
 * Render a template inside layout.php
 *
 * @param array<string, mixed> $data
 */
function view(string $template, array $data = [], string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    $templateFile = C00D_ROOT . '/templates/' . $template . '.php';
    if (!is_file($templateFile)) {
        http_response_code(500);
        echo 'Template not found: ' . e($template);
        exit;
    }
    ob_start();
    require $templateFile;
    $content = ob_get_clean();
    $layoutFile = C00D_ROOT . '/templates/' . $layout . '.php';
    require is_file($layoutFile) ? $layoutFile : C00D_ROOT . '/templates/layout.php';
}

/** Base URL path when app lives in a subdirectory (e.g. /myapp) */
function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    return ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
}

function url(string $path = '/'): string
{
    $path = $path === '/' ? '/' : '/' . ltrim($path, '/');
    return base_path() . $path;
}

function asset_url(string $relative): string
{
    return url('/' . ltrim($relative, '/'));
}

function request_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = is_string($uri) ? $uri : '/';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir !== '/' && $scriptDir !== '' && str_starts_with($path, $scriptDir)) {
        $path = substr($path, strlen($scriptDir)) ?: '/';
    }
    return rtrim($path, '/') ?: '/';
}

function flash_set(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function flash_get(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
}

/** URL-safe slug; falls back to a stable token when the name has no ASCII. */
function slugify(string $text): string
{
    $text = trim($text);
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if (is_string($converted) && $converted !== '') {
            $text = $converted;
        }
    }
    $text = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text));
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 90) : 'item-' . substr(bin2hex(random_bytes(4)), 0, 8);
}

/** Make a slug unique against a "does this exist?" callback. */
function unique_slug(string $base, callable $exists): string
{
    $slug = $base;
    $n = 2;
    while ($exists($slug)) {
        $slug = $base . '-' . $n++;
    }
    return $slug;
}

/** Accept only absolute http(s) URLs — blocks javascript:, data:, mailto: etc. */
function valid_url(string $url): bool
{
    if (!preg_match('#^https?://#i', $url)) {
        return false;
    }
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function host_of(string $url): string
{
    $h = parse_url($url, PHP_URL_HOST);
    return is_string($h) ? preg_replace('/^www\./i', '', $h) : $url;
}

/** Salted hash — we rate-limit per IP without ever storing a raw IP. */
function ip_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return substr(hash('sha256', 'c00d-directory|' . $ip), 0, 32);
}

/** Rating shown as "4.9" with the decimal styled smaller, like the reference layout. */
function rating_html(?string $score): string
{
    if ($score === null || $score === '') {
        return '';
    }
    $val = number_format((float) $score, 1);
    [$whole, $dec] = explode('.', $val);
    return '<span class="rating-score-value">' . e($whole)
         . '<span class="dot">.</span><span class="decimal">' . e($dec) . '</span></span>';
}

function excerpt(?string $text, int $chars = 160): string
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }
    return mb_strlen($text) > $chars ? mb_substr($text, 0, $chars - 1) . '…' : $text;
}
/**
 * Replace {company_name}-style placeholders in an admin-authored page body.
 * Values come from Settings so legal pages stay correct after a rename.
 */
function page_placeholders(string $html): string
{
    return strtr($html, [
        '{company_name}'    => e((string) Settings::get('company_name')),
        '{company_address}' => e((string) Settings::get('company_address')),
        '{contact_email}'   => e((string) Settings::get('contact_email')),
        '{site_name}'       => e((string) Settings::get('site_name')),
        '{site_url}'        => e(rtrim((string) (($_SERVER['HTTPS'] ?? '') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? ''), '/')),
    ]);
}

/**
 * Translate a UI string.
 *
 * This app ships English only; the function exists so every visible string has
 * a single point an add-on can hook. With nothing hooked it returns the source
 * unchanged, so the site is identical whether or not a translation add-on is
 * installed. {named} placeholders are substituted after translation.
 *
 * @param array<string,string|int> $vars
 */
function t(string $source, array $vars = []): string
{
    $out = class_exists('Hooks') ? (string) Hooks::applyFilters('translate', $source, $source) : $source;
    if ($vars) {
        $repl = [];
        foreach ($vars as $k => $v) {
            $repl['{' . $k . '}'] = (string) $v;
        }
        $out = strtr($out, $repl);
    }
    return $out;
}

/** HTML-escaped translation — use this in templates. */
function te(string $source, array $vars = []): string
{
    return e(t($source, $vars));
}

/**
 * Read-only demo mode.
 *
 * Lets anyone sign in to the admin and look at every screen while no write can
 * land. Set in config.php only, never in Settings — a visitor who could reach
 * the setting could turn the protection off, and the whole point is that they
 * cannot save anything.
 */
function is_demo(): bool
{
    return (bool) config('demo_mode', false);
}

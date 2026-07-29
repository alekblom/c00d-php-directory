<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * Minimal action/filter hooks plus an add-on loader.
 *
 * This is what lets a paid add-on (c00d PHP Directory Pro) install *on top of*
 * this Lite install rather than replacing it: drop a folder into addons/, it
 * gets loaded automatically and can register routes, admin pages, settings and
 * markup through the extension points documented in docs/ADDONS.md.
 *
 * Lite is MIT, so an add-on may be licensed however its author likes —
 * including proprietary. Keep the hook names stable; add-ons depend on them.
 */
final class Hooks
{
    /** @var array<string, array<int, list<callable>>> */
    private static array $actions = [];
    /** @var array<string, array<int, list<callable>>> */
    private static array $filters = [];
    /** @var list<array{slug:string,name:string,version:string,path:string}> */
    private static array $addons = [];

    public static function addAction(string $name, callable $fn, int $priority = 10): void
    {
        self::$actions[$name][$priority][] = $fn;
    }

    public static function doAction(string $name, mixed ...$args): void
    {
        if (!isset(self::$actions[$name])) {
            return;
        }
        $byPriority = self::$actions[$name];
        ksort($byPriority);
        foreach ($byPriority as $callbacks) {
            foreach ($callbacks as $fn) {
                $fn(...$args);
            }
        }
    }

    public static function addFilter(string $name, callable $fn, int $priority = 10): void
    {
        self::$filters[$name][$priority][] = $fn;
    }

    /** Pass $value through every registered filter and return the result. */
    public static function applyFilters(string $name, mixed $value, mixed ...$args): mixed
    {
        if (!isset(self::$filters[$name])) {
            return $value;
        }
        $byPriority = self::$filters[$name];
        ksort($byPriority);
        foreach ($byPriority as $callbacks) {
            foreach ($callbacks as $fn) {
                $value = $fn($value, ...$args);
            }
        }
        return $value;
    }

    /**
     * Load every addons/{slug}/addon.php. Each add-on should call
     * Hooks::register() with its metadata and then add its hooks.
     */
    public static function loadAddons(string $addonsDir): void
    {
        if (!is_dir($addonsDir)) {
            return;
        }
        $entries = glob(rtrim($addonsDir, '/') . '/*/addon.php') ?: [];
        sort($entries);
        foreach ($entries as $file) {
            if (basename(dirname($file))[0] === '_') {
                continue;                       // _disabled-example etc.
            }
            require_once $file;
        }
    }

    /** Called by an add-on so the admin can see what is installed. */
    public static function register(string $slug, string $name, string $version, string $path = ''): void
    {
        self::$addons[] = ['slug' => $slug, 'name' => $name, 'version' => $version, 'path' => $path];
    }

    /** @return list<array{slug:string,name:string,version:string,path:string}> */
    public static function addons(): array
    {
        return self::$addons;
    }

    /** Version of the host app, so add-ons can check compatibility. */
    public static function version(): string
    {
        static $v = null;
        if ($v === null) {
            $file = C00D_ROOT . '/VERSION';
            $v = is_file($file) ? trim((string) file_get_contents($file)) : '0.0.0';
        }
        return $v;
    }
}

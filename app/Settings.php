<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * Admin-editable settings, stored in the `settings` table.
 *
 * config.php supplies the defaults; anything saved here overrides it. That way
 * a site owner can change the look and behaviour from the browser without
 * editing files, while a fresh install still works with no settings rows.
 */
final class Settings
{
    /** @var array<string,string>|null */
    private static ?array $cache = null;

    /** Editable keys with their types and where the default comes from. */
    public const DEFS = [
        'site_name'         => ['type' => 'text',  'label' => 'Site name'],
        'site_tagline'      => ['type' => 'text',  'label' => 'Tagline'],
        'accent_color'      => ['type' => 'color', 'label' => 'Accent colour'],
        'default_theme'     => ['type' => 'choice', 'label' => 'Default theme',
                                'options' => ['dark' => 'Dark', 'light' => 'Light', 'system' => 'Follow visitor system setting']],
        'allow_theme_toggle'=> ['type' => 'bool',  'label' => 'Let visitors switch theme'],
        'show_favicons'     => ['type' => 'bool',  'label' => 'Show favicons in listing rows'],
        'show_ratings'      => ['type' => 'bool',  'label' => 'Show ratings in listing rows'],
        'show_descriptions' => ['type' => 'bool',  'label' => 'Show the hover description'],
        'per_category'      => ['type' => 'int',   'label' => 'Listings per category box (homepage)'],
        'per_page'          => ['type' => 'int',   'label' => 'Listings per page (category & search)'],
        'allow_submissions' => ['type' => 'bool',  'label' => 'Accept public submissions'],
        'footer_note'       => ['type' => 'text',  'label' => 'Extra footer text'],
        'company_name'      => ['type' => 'text',  'label' => 'Company / owner name'],
        'company_address'   => ['type' => 'text',  'label' => 'Company address'],
        'contact_email'     => ['type' => 'text',  'label' => 'Contact email'],
        'api_enabled'       => ['type' => 'bool',  'label' => 'Enable the JSON API'],
        'icon_ai_provider'  => ['type' => 'choice', 'label' => 'Icon generator',
                                'options' => ['none' => 'Off', 'alexiuz' => 'Alexiuz credits', 'anthropic' => 'Anthropic (your key)', 'openai' => 'OpenAI (your key)'],
                                'hint' => 'Draw category icons from a description. Alexiuz bills credits; the others use your own API key.'],
        'icon_ai_service_key' => ['type' => 'text', 'label' => 'Alexiuz service key',
                                'hint' => 'Only for the Alexiuz option. Your provider keys never leave Alexiuz.'],
        'icon_ai_api_key'   => ['type' => 'text',  'label' => 'Your API key',
                                'hint' => 'Only for the Anthropic or OpenAI options. Stored in this site\'s settings.'],
        'icon_ai_model'     => ['type' => 'text',  'label' => 'Model', 'hint' => 'Leave blank for a sensible default.'],
        'api_cors_origins'  => ['type' => 'text',  'label' => 'API allowed origins',
                                'hint' => 'Comma-separated origins that may call the API from a browser. Leave as * to allow any.'],
    ];

    /** @return array<string,string> */
    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::pdo()->query('SELECT skey, svalue FROM settings') as $row) {
                self::$cache[(string) $row['skey']] = (string) $row['svalue'];
            }
        }
        return self::$cache;
    }

    /** Stored value, or the default from config.php. */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        if (array_key_exists($key, $all) && $all[$key] !== '') {
            return $all[$key];
        }
        return $default ?? self::configDefault($key);
    }

    public static function bool(string $key): bool
    {
        $all = self::all();
        if (array_key_exists($key, $all) && $all[$key] !== '') {
            return $all[$key] === '1';
        }
        return (bool) self::configDefault($key);
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    public static function set(string $key, string $value): void
    {
        $pdo = Database::pdo();
        $exists = $pdo->prepare('SELECT 1 FROM settings WHERE skey = ?');
        $exists->execute([$key]);
        if ($exists->fetchColumn()) {
            $pdo->prepare('UPDATE settings SET svalue = ? WHERE skey = ?')->execute([$value, $key]);
        } else {
            $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?)')->execute([$key, $value]);
        }
        self::$cache = null;
    }

    /** Fall back to config.php so a fresh install has sensible values. */
    private static function configDefault(string $key): mixed
    {
        $site = (array) config('site', []);
        $dir  = (array) config('directory', []);
        return match ($key) {
            'site_name'         => $site['name'] ?? 'Directory',
            'site_tagline'      => $site['tagline'] ?? '',
            'accent_color'      => '#ffe454',
            'default_theme'     => 'dark',
            'allow_theme_toggle'=> true,
            'show_favicons'     => true,
            'show_ratings'      => $dir['show_ratings'] ?? true,
            'show_descriptions' => true,
            'per_category'      => $dir['per_category'] ?? 10,
            'per_page'          => $dir['per_page'] ?? 30,
            'allow_submissions' => $dir['allow_submissions'] ?? true,
            'footer_note'       => '',
            'company_name'      => 'Your Company Ltd',
            'company_address'   => '1 Example Street, 0000 Example City, Country',
            'contact_email'     => 'hello@example.com',
            // Off by default: a site owner should opt in to publishing an API,
            // even one that only serves data the HTML pages already show.
            'api_enabled'       => $dir['api_enabled'] ?? false,
            'icon_ai_provider'  => $dir['icon_ai_provider'] ?? 'none',
            'icon_ai_service_key' => '',
            'icon_ai_api_key'   => '',
            'icon_ai_model'     => '',
            'api_cors_origins'  => $dir['api_cors_origins'] ?? '*',
            default             => null,
        };
    }
}

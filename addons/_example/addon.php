<?php
// SPDX-License-Identifier: MIT
/**
 * Example add-on — rename this folder to remove the leading underscore to
 * enable it (folders starting with "_" are skipped by the loader).
 *
 * It demonstrates every extension point a real add-on (such as
 * c00d PHP Directory Pro) uses: a route, an admin page, a settings-free
 * dashboard entry, extra markup in listing rows, and head/footer injection.
 *
 * An add-on is a plain folder — no build step, no autoloader, no Composer.
 */

declare(strict_types=1);

if (!defined('C00D_ROOT')) {
    exit;                                   // never reachable directly
}

Hooks::register('example', 'Example Add-on', '1.0.0', __DIR__);

// 1. Claim a URL. Add-ons see the request before any built-in route.
//    Render however you like — a template of your own, or plain output.
Hooks::addAction('routes', function (string $path, string $method): void {
    if ($path !== '/addon-example') {
        return;
    }
    ob_start();
    echo '<section class="form-card"><h1>Add-on page</h1>'
       . '<p class="hint">This whole page is served by an add-on, using the host layout.</p></section>';
    $content = ob_get_clean();
    $page_title = 'Add-on example';
    require C00D_ROOT . '/templates/layout.php';
    exit;
}, 5);

// 2. Add an item to the admin navigation.
Hooks::addFilter('admin_nav_items', function (array $items): array {
    $items['/admin/addon-example'] = 'Example';
    return $items;
});

// 3. Serve that admin page (admin routes are already behind Auth).
Hooks::addAction('routes', function (string $path, string $method): void {
    if ($path !== '/admin/addon-example' || !Auth::check()) {
        return;
    }
    echo '<!doctype html><meta charset="utf-8"><title>Example add-on</title>'
       . '<p style="font:15px system-ui;padding:20px">This page is served entirely by an add-on.</p>';
    exit;
}, 5);

// 4. Add markup inside every listing row (Pro uses this for sponsored badges).
Hooks::addFilter('listing_row_badges', function (string $html, array $listing): string {
    if ((int) ($listing['clicks'] ?? 0) > 100) {
        $html .= '<span class="badge-featured" style="background:#4c8bf5;color:#fff">Popular</span>';
    }
    return $html;
});

// 5. Inject into <head> and the footer.
Hooks::addAction('head', function (): void {
    echo "<!-- example add-on active -->\n";
});

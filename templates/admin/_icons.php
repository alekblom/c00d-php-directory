<?php
/* SPDX-License-Identifier: MIT
 * Admin navigation icons.
 *
 * Single-path 24x24 glyphs, drawn with currentColor so they inherit the link's
 * colour and need no per-theme rules. Kept here rather than as files so the
 * admin renders without extra requests.
 */

if (!function_exists('admin_icon')) {
    /**
     * @return string inline <svg>, or the fallback plug glyph for unknown keys
     */
    function admin_icon(string $key): string
    {
        static $paths = [
            // gauge
            'dashboard'  => 'M12 4a9 9 0 0 0-8 13.2h16A9 9 0 0 0 12 4zm0 2a7 7 0 0 1 6.3 9.2H5.7A7 7 0 0 1 12 6zm4 2.6-3.2 3.7a1.6 1.6 0 1 0 1.1 1.1z',
            // stacked rows
            'listings'   => 'M4 5h16v3.5H4zm0 5.3h16v3.4H4zm0 5.2h16V19H4z',
            // folder
            'categories' => 'M3 5h6l1.8 2H21v12H3zm2 2v10h14V9h-9.1L8.1 7z',
            // tag
            'fields'     => 'M11.6 3H21v9.4l-9.3 9.3-9.4-9.4zm5.6 2.9a1.6 1.6 0 1 0 0 3.2 1.6 1.6 0 0 0 0-3.2z',
            // upload into tray
            'import'     => 'M11 3h2v7.2l2.6-2.6 1.4 1.4L12 14l-5-5 1.4-1.4L11 10.2zM4 17h16v3H4z',
            // document
            'pages'      => 'M6 2h8l4 4v16H6zm7 1.8V7h3.2zM8 11h8v1.8H8zm0 3.6h8v1.8H8zm0 3.6h5V20H8z',
            // gear
            'settings'   => 'M12 8.4a3.6 3.6 0 1 0 0 7.2 3.6 3.6 0 0 0 0-7.2zm0 2a1.6 1.6 0 1 1 0 3.2 1.6 1.6 0 0 1 0-3.2zM10.6 2h2.8l.4 2.4 1.7.7 2-1.4 2 2-1.4 2 .7 1.7 2.4.4v2.8l-2.4.4-.7 1.7 1.4 2-2 2-2-1.4-1.7.7-.4 2.4h-2.8l-.4-2.4-1.7-.7-2 1.4-2-2 1.4-2-.7-1.7L2 13.4v-2.8l2.4-.4.7-1.7-1.4-2 2-2 2 1.4 1.7-.7z',
            // plus in circle
            'new'        => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a8 8 0 1 1 0 16 8 8 0 0 1 0-16zm-1 3h2v4h4v2h-4v4h-2v-4H7v-2h4z',
            // external arrow out of a frame
            'view'       => 'M5 5h6v2H7v10h10v-4h2v6H5zm8 0h6v6h-2V8.4l-5.3 5.3-1.4-1.4L15.6 7H13z',
            // star (reviews)
            'reviews'    => 'm12 17.3-6.2 3.7 1.6-7L2 9.2l7.1-.6L12 2l2.9 6.6 7.1.6-5.4 4.8 1.6 7z',
            // globe (languages)
            'languages'  => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2c1.2 0 2.5 1.8 3.1 4.6H8.9C9.5 5.8 10.8 4 12 4zM7.5 5.3A14 14 0 0 0 6.8 8.6H4.6a8 8 0 0 1 2.9-3.3zm9 0a8 8 0 0 1 2.9 3.3h-2.2a14 14 0 0 0-.7-3.3zM4.2 10.6h2.4a20 20 0 0 0 0 2.8H4.2a8 8 0 0 1 0-2.8zm4.4 0h6.8a18 18 0 0 1 0 2.8H8.6a18 18 0 0 1 0-2.8zm8.8 0h2.4a8 8 0 0 1 0 2.8h-2.4a20 20 0 0 0 0-2.8zM4.6 15.4h2.2c.15 1.2.4 2.3.7 3.3a8 8 0 0 1-2.9-3.3zm4.3 0h6.2C15.5 18.2 14.2 20 13 20h-2c-1.2 0-2.5-1.8-3.1-4.6zm8.4 0h2.2a8 8 0 0 1-2.9 3.3c.3-1 .55-2.1.7-3.3z',
            // megaphone (paid placements)
            'ppc'        => 'M3 10v4h3l7 4V6L6 10zm12.5 2a3.5 3.5 0 0 0-1.5-2.9v5.8a3.5 3.5 0 0 0 1.5-2.9zm-1.5 6.9a6 6 0 0 0 0-13.8v2.1a4 4 0 0 1 0 9.6z',
            // plug — fallback for add-ons that register no icon
            'addon'      => 'M9 2h2v5H9zm4 0h2v5h-2zM7 8h10v4a5 5 0 0 1-4 4.9V22h-2v-5.1A5 5 0 0 1 7 12z',
        ];

        $d = $paths[$key] ?? $paths['addon'];
        return '<svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
             . '<path d="' . $d . '"/></svg>';
    }
}

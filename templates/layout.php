<?php /* SPDX-License-Identifier: MIT */
$siteName = (string) Settings::get('site_name');
$accent = (string) Settings::get('accent_color');
$footerNote = trim((string) Settings::get('footer_note'));
$defaultTheme = (string) Settings::get('default_theme');       // dark | light | system
$allowToggle  = Settings::bool('allow_theme_toggle');
$pageTitle = $page_title ?? $siteName;
$pageDesc  = $page_description ?? (string) Settings::get('site_tagline');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php /* Set the theme before first paint so there is no flash of the wrong
             one. Visitor choice (localStorage) wins over the admin default. */ ?>
    <script>
    (function () {
        var def = <?php echo json_encode($defaultTheme); ?>;
        var allow = <?php echo $allowToggle ? 'true' : 'false'; ?>;
        var saved = null;
        try { saved = localStorage.getItem('c00d-theme'); } catch (e) {}
        var theme = (allow && (saved === 'light' || saved === 'dark')) ? saved : def;
        if (theme === 'system') {
            theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
        }
        document.documentElement.setAttribute('data-theme', theme);
    })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?></title>
    <?php if ($pageDesc !== '') : ?><meta name="description" content="<?php echo e($pageDesc); ?>"><?php endif; ?>
    <?php if (!empty($canonical)) : ?><link rel="canonical" href="<?php echo e($canonical); ?>"><?php endif; ?>
    <?php if (!empty($noindex)) : ?><meta name="robots" content="noindex, follow"><?php endif; ?>
    <meta property="og:site_name" content="<?php echo e($siteName); ?>">
    <meta property="og:title" content="<?php echo e($pageTitle); ?>">
    <?php if ($pageDesc !== '') : ?><meta property="og:description" content="<?php echo e($pageDesc); ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?php echo e(asset_url('assets/css/app.css')); ?>">
    <?php if ($accent !== '' && $accent !== '#ffe454') : ?>
    <style>:root { --accent: <?php echo e($accent); ?>; }</style>
    <?php endif; ?>
    <?php Hooks::doAction('head'); ?>
    <?php if (!empty($jsonld)) : ?>
    <script type="application/ld+json"><?php echo json_encode($jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <?php endif; ?>
</head>
<body>
<header class="site-header">
    <div class="wrap header-inner">
        <a class="brand" href="<?php echo e(url('/')); ?>"><?php echo e($siteName); ?></a>

        <?php /* <details> keeps the menu usable with JS disabled; app.js only
                 adds click-outside and Escape-to-close on top of it. */ ?>
        <details class="menu" id="c00d-menu">
            <summary class="menu-button" aria-label="<?php echo te('Menu'); ?>" title="<?php echo te('Menu'); ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true" class="icon-burger"><path d="M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z"/></svg>
                <svg viewBox="0 0 24 24" aria-hidden="true" class="icon-close"><path d="M18.3 5.7 12 12l6.3 6.3-1.4 1.4L10.6 13.4 4.3 19.7 2.9 18.3 9.2 12 2.9 5.7l1.4-1.4L10.6 10.6l6.3-6.3z"/></svg>
            </summary>
            <div class="menu-panel">
                <form class="menu-search" method="get" action="<?php echo e(url('/search')); ?>" role="search">
                    <input type="search" name="q" placeholder="<?php echo te('Search the directory…'); ?>" value="<?php echo e($q ?? ''); ?>" aria-label="Search">
                    <button type="submit"><?php echo te('Search'); ?></button>
                </form>
                <nav class="menu-links">
                    <a href="<?php echo e(url('/')); ?>"><?php echo te('Home'); ?></a>
                    <?php if (Settings::bool('allow_submissions')) : ?>
                        <a href="<?php echo e(url('/submit')); ?>"><?php echo te('Submit a listing'); ?></a>
                    <?php endif; ?>
                    <?php foreach (Repo::pages(true) as $mp) : ?>
                        <a href="<?php echo e(url('/' . $mp['slug'])); ?>"><?php echo e((string) $mp['title']); ?></a>
                    <?php endforeach; ?>
                    <?php if (Auth::check()) : ?>
                        <a href="<?php echo e(url('/admin')); ?>"><?php echo te('Admin'); ?></a>
                        <a href="<?php echo e(url('/logout')); ?>"><?php echo te('Log out'); ?></a>
                    <?php endif; ?>
                </nav>
                <?php if ($allowToggle) : ?>
                    <button type="button" class="theme-toggle menu-theme" id="c00d-theme-toggle"
                            aria-label="Switch between light and dark theme">
                        <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 17a5 5 0 1 1 0-10 5 5 0 0 1 0 10zm0-13a1 1 0 0 1 1 1v1a1 1 0 0 1-2 0V5a1 1 0 0 1 1-1zm0 14a1 1 0 0 1 1 1v1a1 1 0 0 1-2 0v-1a1 1 0 0 1 1-1zM4 12a1 1 0 0 1 1-1h1a1 1 0 0 1 0 2H5a1 1 0 0 1-1-1zm14 0a1 1 0 0 1 1-1h1a1 1 0 0 1 0 2h-1a1 1 0 0 1-1-1zM6.3 6.3a1 1 0 0 1 1.4 0l.7.7a1 1 0 0 1-1.4 1.4l-.7-.7a1 1 0 0 1 0-1.4zm9.3 9.3a1 1 0 0 1 1.4 0l.7.7a1 1 0 0 1-1.4 1.4l-.7-.7a1 1 0 0 1 0-1.4zm2.1-9.3a1 1 0 0 1 0 1.4l-.7.7a1 1 0 1 1-1.4-1.4l.7-.7a1 1 0 0 1 1.4 0zM8.4 15.6a1 1 0 0 1 0 1.4l-.7.7a1 1 0 0 1-1.4-1.4l.7-.7a1 1 0 0 1 1.4 0z"/></svg>
                        <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                        <span class="theme-label"><?php echo te('Switch theme'); ?></span>
                    </button>
                <?php endif; ?>
            </div>
        </details>
    </div>
</header>

<main class="wrap">
    <?php if ($msg = flash_get('error')) : ?><p class="flash flash-error"><?php echo e($msg); ?></p><?php endif; ?>
    <?php if ($msg = flash_get('success')) : ?><p class="flash flash-success"><?php echo e($msg); ?></p><?php endif; ?>
    <?php echo $content; ?>
</main>

<footer class="site-footer">
    <div class="wrap">
        <?php $footerPages = Repo::pages(true); ?>
        <?php if ($footerPages) : ?>
            <p class="footer-links">
                <?php foreach ($footerPages as $i => $fp) : ?>
                    <?php echo $i ? ' · ' : ''; ?><a href="<?php echo e(url('/' . $fp['slug'])); ?>"><?php echo e((string) $fp['title']); ?></a>
                <?php endforeach; ?>
            </p>
        <?php endif; ?>
        <?php if ($footerNote !== '') : ?><p><?php echo e($footerNote); ?></p><?php endif; ?>
        <p><?php echo e($siteName); ?> — powered by <a href="https://c00d.com/templates/c00d-directory" rel="noopener">c00d Directory</a></p>
    </div>
    <?php Hooks::doAction('footer'); ?>
</footer>
<script src="<?php echo e(asset_url('assets/js/app.js')); ?>" defer></script>
</body>
</html>

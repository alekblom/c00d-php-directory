<?php /* SPDX-License-Identifier: MIT — admin sub-navigation */
require_once __DIR__ . '/_icons.php';

$navCurrent = $adminNav ?? '';

/** Built-in items: key => [href, label, icon] */
$navItems = [
    'dashboard'  => ['/admin',            'Dashboard',  'dashboard'],
    'listings'   => ['/admin/listings',   'Listings',   'listings'],
    'categories' => ['/admin/categories', 'Categories', 'categories'],
    'fields'     => ['/admin/fields',     'Fields',     'fields'],
    'import'     => ['/admin/import',     'Import',     'import'],
    'pages'      => ['/admin/pages',      'Pages',      'pages'],
    'settings'   => ['/admin/settings',   'Settings',   'settings'],
];
?>
<?php if (is_demo()) : ?>
    <p class="flash flash-demo">
        <?php echo te('Read-only demo — you can open every screen, but nothing you change is saved.'); ?>
    </p>
<?php endif; ?>
<nav class="admin-nav" aria-label="<?php echo te('Admin'); ?>">
    <?php foreach ($navItems as $key => [$href, $label, $icon]) : ?>
        <a href="<?php echo e(url($href)); ?>" class="<?php echo $navCurrent === $key ? 'active' : ''; ?>"
           <?php echo $navCurrent === $key ? 'aria-current="page"' : ''; ?>>
            <?php echo admin_icon($icon); ?><span><?php echo te($label); ?></span>
        </a>
    <?php endforeach; ?>

    <?php
    /* Add-on items. The value is either a plain label, or an array with an
       optional 'icon' — a key from _icons.php or raw <svg> markup. */
    foreach (Hooks::applyFilters('admin_nav_items', []) as $href => $item) :
        $label = is_array($item) ? (string) ($item['label'] ?? '') : (string) $item;
        $icon  = is_array($item) ? (string) ($item['icon'] ?? 'addon') : 'addon';
        if ($label === '') {
            continue;
        }
        ?>
        <a href="<?php echo e(url($href)); ?>">
            <?php echo str_starts_with($icon, '<svg') ? $icon : admin_icon($icon); ?>
            <span><?php echo e($label); ?></span>
        </a>
    <?php endforeach; ?>

    <a href="<?php echo e(url('/admin/listing')); ?>" class="nav-cta">
        <?php echo admin_icon('new'); ?><span><?php echo te('New listing'); ?></span>
    </a>
    <a href="<?php echo e(url('/')); ?>">
        <?php echo admin_icon('view'); ?><span><?php echo te('View site'); ?></span>
    </a>
</nav>

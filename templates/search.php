<?php
/* SPDX-License-Identifier: MIT — search results */
$site = ['name' => Settings::get('site_name'), 'tagline' => Settings::get('site_tagline')];
$showRatings = Settings::bool('show_ratings');
$page_title = ($q !== '' ? 'Search: ' . $q : 'Search') . ' — ' . ($site['name'] ?? 'Directory');
$noindex = true;   // search result pages should not be indexed
?>
<nav class="breadcrumbs"><a href="<?php echo e(url('/')); ?>"><?php echo te('Home'); ?></a> <span>/</span> Search</nav>

<section class="page-head">
    <h1><?php echo te('Search'); ?></h1>
    <form class="page-search" method="get" action="<?php echo e(url('/search')); ?>" role="search">
        <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search listings…" autofocus aria-label="Search listings">
        <button type="submit"><?php echo te('Search'); ?></button>
    </form>
    <?php if ($q !== '') : ?>
        <p class="landing-meta"><strong><?php echo number_format((int) $total); ?></strong> result<?php echo $total === 1 ? '' : 's'; ?> for “<?php echo e($q); ?>”</p>
    <?php endif; ?>
</section>

<?php if ($q !== '') : ?>
    <?php
    $sort_base = url('/search');
    $sort_query = ['q' => $q];
    require C00D_ROOT . '/templates/_sort.php';
    ?>
    <div class="category-box category-box--wide">
        <div class="category-sites">
            <?php if (!$listings) : ?>
                <p class="empty"><?php echo te('No listings match that search.'); ?></p>
            <?php endif; ?>
            <?php $rank = 1; foreach ($listings as $item) : ?>
                <?php require C00D_ROOT . '/templates/_site-item.php'; $rank++; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    $pager_base = url('/search');
    $pager_query = ['q' => $q];
    if (($sort ?? 'top') !== 'top') { $pager_query['sort'] = $sort; }
    require C00D_ROOT . '/templates/_pager.php';
    ?>
<?php endif; ?>

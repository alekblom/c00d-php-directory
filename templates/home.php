<?php
/* SPDX-License-Identifier: MIT — homepage: a box per category, each a ranked list */
$site = ['name' => Settings::get('site_name'), 'tagline' => Settings::get('site_tagline')];
$showRatings = Settings::bool('show_ratings');
$page_title = (string) ($site['name'] ?? 'Directory');
$page_description = (string) ($site['tagline'] ?? '');
?>
<section class="landing-header">
    <h1><?php echo e((string) ($site['name'] ?? 'Directory')); ?></h1>
    <?php if (!empty($site['tagline'])) : ?>
        <p class="landing-tagline"><?php echo e((string) $site['tagline']); ?></p>
    <?php endif; ?>
    <p class="landing-meta">
        <strong><?php echo number_format((int) $counts['published']); ?></strong> <?php echo te('listings'); ?> ·
        <strong><?php echo number_format((int) $counts['categories']); ?></strong> <?php echo te('categories'); ?>
    </p>
</section>

<?php if (!$sections) : ?>
    <p class="empty"><?php echo te('No listings published yet.'); ?>
        <?php if (Auth::check()) : ?><a href="<?php echo e(url('/admin/listing')); ?>">Add the first one</a>.<?php endif; ?>
    </p>
<?php endif; ?>

<?php $sections = Hooks::applyFilters('home_sections', $sections); ?>
<div class="category-grid">
    <?php foreach ($sections as $section) :
        $cat = $section['category'];
        $count = (int) $cat['listing_count'];
        ?>
        <div class="category-box">
            <div class="category-header">
                <h2 class="category-title">
                    <a href="<?php echo e(url('/c/' . $cat['slug'])); ?>" class="pulsate">
                        <?php if (!empty($cat['icon'])) : ?>
                            <span class="category-icon"><?php echo Svg::sanitize((string) $cat['icon']); /* sanitised at render too: rows predating the save-time filter are not trusted */ ?></span>
                        <?php endif; ?>
                        <?php echo e((string) $cat['name']); ?>
                    </a>
                </h2>
                <?php if (!empty($cat['description'])) : ?>
                    <p class="category-description"><?php echo e(excerpt((string) $cat['description'], 150)); ?></p>
                <?php endif; ?>
            </div>

            <div class="category-sites">
                <?php $rank = 1; foreach ($section['listings'] as $item) : ?>
                    <?php require C00D_ROOT . '/templates/_site-item.php'; $rank++; ?>
                <?php endforeach; ?>

                <?php if ($count > count($section['listings'])) : ?>
                    <a class="view-all-link" href="<?php echo e(url('/c/' . $cat['slug'])); ?>">
                        <?php echo te('View all'); ?> <?php echo number_format($count); ?> <svg class="arrow" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.2 5.6 11.8 7l4 4H4v2h11.8l-4 4 1.4 1.4L19.6 12z"/></svg>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

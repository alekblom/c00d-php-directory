<?php
/* SPDX-License-Identifier: MIT — single listing detail */
$site = ['name' => Settings::get('site_name'), 'tagline' => Settings::get('site_tagline')];
$showRatings = Settings::bool('show_ratings');
$page_title = $listing['name'] . ' — ' . ($site['name'] ?? 'Directory');
$page_description = $listing['description']
    ? excerpt((string) $listing['description'], 160)
    : sprintf('%s in the %s directory.', $listing['name'], $site['name'] ?? '');

$jsonld = array_filter([
    '@context' => 'https://schema.org',
    '@type'    => 'WebSite',
    'name'     => $listing['name'],
    'url'      => $listing['url'],
    'description' => $listing['description'] ?: null,
]);
if ($listing['rating_score'] !== null && $listing['rating_score'] !== '' && (int) $listing['rating_count'] > 0) {
    $jsonld['aggregateRating'] = [
        '@type'       => 'AggregateRating',
        'ratingValue' => (string) $listing['rating_score'],
        'ratingCount' => (int) $listing['rating_count'],
        'bestRating'  => '5',
    ];
}
?>
<nav class="breadcrumbs">
    <a href="<?php echo e(url('/')); ?>"><?php echo te('Home'); ?></a> <span>/</span>
    <?php if ($category) : ?>
        <a href="<?php echo e(url('/c/' . $category['slug'])); ?>"><?php echo e((string) $category['name']); ?></a> <span>/</span>
    <?php endif; ?>
    <?php echo e((string) $listing['name']); ?>
</nav>

<article class="listing-detail">
    <header class="listing-head">
        <?php if (!empty($listing['favicon'])) : ?>
            <img class="listing-favicon" src="<?php echo e(asset_url(ltrim((string) $listing['favicon'], '/'))); ?>"
                 alt="" width="48" height="48" onerror="this.style.display='none'">
        <?php endif; ?>
        <div class="listing-head-text">
            <h1><?php echo e((string) $listing['name']); ?></h1>
            <p class="listing-host"><?php echo e(host_of((string) $listing['url'])); ?></p>
        </div>
        <?php if ($showRatings && $listing['rating_score'] !== null && $listing['rating_score'] !== '') : ?>
            <div class="listing-rating">
                <?php echo rating_html((string) $listing['rating_score']); ?>
                <?php if ((int) $listing['rating_count'] > 0) : ?>
                    <span class="rating-count"><?php echo number_format((int) $listing['rating_count']); ?> <?php echo te('ratings'); ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </header>

    <?php if (!empty($listing['description'])) : ?>
        <div class="listing-body"><?php echo nl2br(e((string) $listing['description'])); ?></div>
    <?php endif; ?>

    <?php
    $rows = [];
    foreach (($fields ?? []) as $f) {
        if (empty($f['show_on_detail'])) {
            continue;
        }
        $vals = $fieldValues[(int) $listing['id']][(int) $f['id']] ?? [];
        $out = Fields::display($f, $vals);
        if ($out !== '') {
            $rows[] = [$f, $out];
        }
    }
    ?>
    <?php if ($rows) : ?>
        <dl class="listing-meta">
            <?php foreach ($rows as [$f, $out]) : ?>
                <dt><?php echo e((string) $f['label']); ?></dt>
                <dd><?php
                    if (!empty($f['filterable']) && $category) {
                        // terms link back into the filtered category view
                        $vals = $fieldValues[(int) $listing['id']][(int) $f['id']] ?? [];
                        $links = [];
                        foreach ($vals as $v) {
                            $links[] = '<a class="term" href="' . e(url('/c/' . $category['slug'] . '?f' . (int) $f['id'] . '=' . urlencode($v))) . '">' . e($v) . '</a>';
                        }
                        echo implode(' ', $links);
                    } else {
                        echo $out;
                    }
                ?></dd>
            <?php endforeach; ?>
        </dl>
    <?php endif; ?>

    <?php Hooks::doAction('listing_detail_before_actions', $listing); ?>

    <p class="listing-actions">
        <a class="btn-primary" href="<?php echo e(url('/visit/' . $listing['id'])); ?>"
           target="_blank" rel="nofollow ugc noopener"><?php echo te('Visit website'); ?> <svg class="arrow" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.2 5.6 11.8 7l4 4H4v2h11.8l-4 4 1.4 1.4L19.6 12z"/></svg></a>
        <?php if ($category) : ?>
            <a class="btn-secondary" href="<?php echo e(url('/c/' . $category['slug'])); ?>"><?php echo te('More in'); ?> <?php echo e((string) $category['name']); ?></a>
        <?php endif; ?>
    </p>
</article>

<?php if ($related) : ?>
    <section class="category-box category-box--wide related">
        <div class="category-header">
            <h2 class="category-title"><a href="<?php echo e(url('/c/' . $category['slug'])); ?>"><?php echo te('More in'); ?> <?php echo e((string) $category['name']); ?></a></h2>
        </div>
        <div class="category-sites">
            <?php $rank = 1; foreach ($related as $item) : ?>
                <?php require C00D_ROOT . '/templates/_site-item.php'; $rank++; ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php
/* SPDX-License-Identifier: MIT — one category, paginated */
$site = ['name' => Settings::get('site_name'), 'tagline' => Settings::get('site_tagline')];
$showRatings = Settings::bool('show_ratings');
$page_title = $category['name'] . ' — ' . ($site['name'] ?? 'Directory');
$page_description = $category['description']
    ? excerpt((string) $category['description'], 160)
    : sprintf('%s listings in %s.', number_format((int) $total), $category['name']);
?>
<nav class="breadcrumbs"><a href="<?php echo e(url('/')); ?>"><?php echo te('Home'); ?></a> <span>/</span> <?php echo e((string) $category['name']); ?></nav>

<section class="page-head">
    <h1>
        <?php if (!empty($category['icon'])) : ?>
            <span class="category-icon"><?php echo Svg::sanitize((string) $category['icon']); /* sanitised at render too: rows predating the save-time filter are not trusted */ ?></span>
        <?php endif; ?>
        <?php echo e((string) $category['name']); ?>
    </h1>
    <?php if (!empty($category['description'])) : ?>
        <p class="page-head-desc"><?php echo e((string) $category['description']); ?></p>
    <?php endif; ?>
    <p class="landing-meta"><strong><?php echo number_format((int) $total); ?></strong> <?php echo te('listings'); ?></p>
</section>

<?php
$filterFields = array_values(array_filter($fields ?? [], static fn(array $f): bool => !empty($f['filterable'])));
?>
<?php if ($filterFields) : ?>
    <div class="filter-bar">
        <?php foreach ($filterFields as $f) :
            $fid = (int) $f['id'];
            $terms = Repo::fieldTerms($fid);
            if (!$terms) { continue; }
            $active = $filters[$fid] ?? null;
            ?>
            <div class="filter-group">
                <span class="filter-label"><?php echo e((string) $f['label']); ?></span>
                <?php
                $base = $filters;
                unset($base[$fid]);
                $activeSort = ($sort ?? 'top');
                $qs = static function (array $f2) use ($activeSort): string {
                    $out = [];
                    foreach ($f2 as $k => $v) { $out['f' . $k] = $v; }
                    if ($activeSort !== 'top') { $out['sort'] = $activeSort; }
                    return $out ? '?' . http_build_query($out) : '';
                };
                ?>
                <a class="filter-chip <?php echo $active === null ? 'active' : ''; ?>"
                   href="<?php echo e(url('/c/' . $category['slug']) . $qs($base)); ?>"><?php echo te('All'); ?></a>
                <?php foreach ($terms as $t) :
                    $next = $base;
                    $next[$fid] = $t['value']; ?>
                    <a class="filter-chip <?php echo $active === $t['value'] ? 'active' : ''; ?>"
                       href="<?php echo e(url('/c/' . $category['slug']) . $qs($next)); ?>">
                        <?php echo e($t['value']); ?> <span class="count"><?php echo (int) $t['count']; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
$sort_base = url('/c/' . $category['slug']);
$sort_query = [];
foreach (($filters ?? []) as $fid => $v) { $sort_query['f' . $fid] = $v; }
require C00D_ROOT . '/templates/_sort.php';
?>

<div class="category-box category-box--wide">
    <div class="category-sites">
        <?php if (!$listings) : ?>
            <p class="empty"><?php echo te('Nothing here yet.'); ?></p>
        <?php endif; ?>
        <?php $rank = 1 + (($page - 1) * Settings::int('per_page'));
        foreach ($listings as $item) : ?>
            <?php require C00D_ROOT . '/templates/_site-item.php'; $rank++; ?>
        <?php endforeach; ?>
    </div>
</div>

<?php
$pager_base = url('/c/' . $category['slug']);
$pager_query = [];
foreach (($filters ?? []) as $fid => $v) { $pager_query['f' . $fid] = $v; }
if (($sort ?? 'top') !== 'top') { $pager_query['sort'] = $sort; }
require C00D_ROOT . '/templates/_pager.php';

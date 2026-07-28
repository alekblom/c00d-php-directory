<?php
/* SPDX-License-Identifier: MIT
 * Expects: $page (int), $pages (int), $pager_base (string URL), optional $pager_query (array)
 */
if (($pages ?? 0) > 1) :
    $qs = $pager_query ?? [];
    $link = static function (int $n) use ($pager_base, $qs): string {
        $qs['page'] = $n;
        return $pager_base . '?' . http_build_query($qs);
    };
    $window = 2;
    ?>
<nav class="pager" aria-label="Pagination">
    <?php if ($page > 1) : ?><a href="<?php echo e($link($page - 1)); ?>" rel="prev">‹ Prev</a><?php endif; ?>
    <?php for ($i = 1; $i <= $pages; $i++) :
        if ($i !== 1 && $i !== $pages && abs($i - $page) > $window) {
            if ($i === 2 || $i === $pages - 1) {
                echo '<span class="gap">…</span>';
            }
            continue;
        } ?>
        <?php if ($i === $page) : ?>
            <span class="current" aria-current="page"><?php echo $i; ?></span>
        <?php else : ?>
            <a href="<?php echo e($link($i)); ?>"><?php echo $i; ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $pages) : ?><a href="<?php echo e($link($page + 1)); ?>" rel="next">Next ›</a><?php endif; ?>
</nav>
<?php endif; ?>

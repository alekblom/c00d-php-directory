<?php
/* SPDX-License-Identifier: MIT
 * Compact sort control: an icon showing the current sort, opening a menu.
 * Expects: $sort (active key), $sort_base (URL), $sort_query (extra params)
 *
 * Uses <details> so it works without JavaScript, like the header menu.
 */
$sq = $sort_query ?? [];
$active = $sort ?? 'top';

$sortIcons = [
    // star
    'top' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 17.3-6.2 3.7 1.6-7L2 9.2l7.1-.6L12 2l2.9 6.6 7.1.6-5.4 4.8 1.6 7z"/></svg>',
    // trending up
    'popular' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 18.5 9 13l4 4 6.6-7.4L21 11l-8 9-4-4-4.1 4.1z"/><path d="M15 6h6v6h-2V8h-4z"/></svg>',
    // clock
    'newest' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16zm1-13h-2v6l5 3 1-1.7-4-2.3z"/></svg>',
    // A–Z
    'name' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4l4 8H8.5l-.7-1.6H4.2L3.5 12H2l4-8zm-1.2 5h2.4L6 6.4zM3 20l4.2-5.4H3.3V13H9.6v1.4L5.4 19.8h4.3V21H3zM15 4h2v12.2l2.6-2.6 1.4 1.4L16 20l-5-5 1.4-1.4 2.6 2.6z"/></svg>',
];
$activeLabel = t(Repo::SORTS[$active][0] ?? 'Sort');
?>
<div class="sort-wrap">
    <details class="sortmenu">
        <summary class="sortmenu-button" aria-label="<?php echo te('Sort listings'); ?>" title="Sort: <?php echo e($activeLabel); ?>">
            <span class="sortmenu-icon"><?php echo $sortIcons[$active] ?? $sortIcons['top']; ?></span>
            <span class="sortmenu-current"><?php echo e($activeLabel); ?></span>
            <svg class="sortmenu-caret" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 10l5 5 5-5z"/></svg>
        </summary>
        <div class="sortmenu-panel" role="menu">
            <?php foreach (Repo::SORTS as $key => $def) :
                $qs = $sq;
                if ($key !== 'top') {
                    $qs['sort'] = $key;
                } else {
                    unset($qs['sort']);
                }
                $href = $sort_base . ($qs ? '?' . http_build_query($qs) : '');
                ?>
                <a role="menuitem" class="sortmenu-item <?php echo $active === $key ? 'active' : ''; ?>"
                   href="<?php echo e($href); ?>">
                    <span class="sortmenu-icon"><?php echo $sortIcons[$key] ?? ''; ?></span>
                    <?php echo te($def[0]); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </details>
</div>

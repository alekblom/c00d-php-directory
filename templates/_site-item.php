<?php
/* SPDX-License-Identifier: MIT
 * One ranked row inside a category box.
 * Expects: $item (listing row), $rank (int), $showRatings (bool)
 */
?>
<div class="site-item rank-<?php echo (int) $rank; ?>" data-site-id="<?php echo (int) $item['id']; ?>">
    <a href="<?php echo e(url('/l/' . $item['slug'])); ?>" class="site-name-link">
        <div class="left">
            <?php if (Settings::bool('show_favicons')) : ?>
            <?php if (!empty($item['favicon'])) : ?>
                <img src="<?php echo e(asset_url(ltrim((string) $item['favicon'], '/'))); ?>"
                     alt="" class="site-favicon" width="24" height="24" loading="lazy"
                     onerror="this.style.display='none'">
            <?php else : ?>
                <span class="site-favicon site-favicon--placeholder" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr((string) $item['name'], 0, 1))); ?></span>
            <?php endif; ?>
            <?php endif; ?>
            <span class="site-name"><?php echo e((string) $item['name']); ?></span>
            <?php if (!empty($item['featured'])) : ?><span class="badge-featured">Featured</span><?php endif; ?>
            <?php echo Hooks::applyFilters('listing_row_badges', '', $item); ?>
            <?php
            // chips for fields the admin marked "show in rows"
            foreach (($fields ?? []) as $f) {
                if (empty($f['show_in_list'])) {
                    continue;
                }
                $vals = $fieldValues[(int) $item['id']][(int) $f['id']] ?? [];
                $chip = Fields::chip($f, $vals);
                if ($chip !== '') {
                    echo '<span class="field-chip">' . $chip . '</span>';
                }
            }
            ?>
        </div>
        <?php if (!empty($showRatings) && $item['rating_score'] !== null && $item['rating_score'] !== '') : ?>
            <span class="rating-text"><?php echo rating_html((string) $item['rating_score']); ?></span>
        <?php endif; ?>
    </a>
    <?php if (!empty($item['description']) && Settings::bool('show_descriptions')) : ?>
        <div class="site-description floater">
            <span class="text"><?php echo e(excerpt((string) $item['description'], 220)); ?></span>
        </div>
    <?php endif; ?>
</div>

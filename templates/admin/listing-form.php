<?php
/* SPDX-License-Identifier: MIT — create/edit a listing */
$isEdit = $listing !== null;
$page_title = ($isEdit ? 'Edit listing' : 'New listing') . ' — admin';
$noindex = true;
$adminNav = 'listings';
require C00D_ROOT . '/templates/admin/_nav.php';
$v = static fn(string $k, string $default = ''): string => e((string) ($listing[$k] ?? $default));
?>
<h1><?php echo $isEdit ? 'Edit listing' : 'New listing'; ?></h1>

<section class="form-card">
    <form method="post" action="<?php echo e(url('/admin/listing/save')); ?>">
        <?php echo csrf_field(); ?>
        <?php if ($isEdit) : ?><input type="hidden" name="id" value="<?php echo (int) $listing['id']; ?>"><?php endif; ?>

        <label>Name <span class="req">*</span>
            <input type="text" name="name" maxlength="150" required value="<?php echo $v('name'); ?>">
        </label>

        <label>URL <span class="req">*</span>
            <input type="url" name="url" required placeholder="https://example.com" value="<?php echo $v('url'); ?>">
        </label>

        <label>Slug <span class="hint">(leave blank to generate from the name)</span>
            <input type="text" name="slug" maxlength="90" value="<?php echo $v('slug'); ?>">
        </label>

        <label>Category
            <select name="category_id">
                <option value="">— none —</option>
                <?php foreach ($categories as $c) : ?>
                    <option value="<?php echo (int) $c['id']; ?>"
                        <?php echo (int) ($listing['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : ''; ?>>
                        <?php echo e((string) $c['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Description
            <textarea name="description" maxlength="<?php echo (int) (config('directory')['max_description'] ?? 2000); ?>"><?php echo $v('description'); ?></textarea>
        </label>

        <div class="form-row">
            <label>Rating <span class="hint">(0–5)</span>
                <input type="number" name="rating_score" step="0.1" min="0" max="5" value="<?php echo $v('rating_score'); ?>">
            </label>
            <label>Rating count
                <input type="number" name="rating_count" min="0" value="<?php echo $v('rating_count', '0'); ?>">
            </label>
            <label>Status
                <select name="status">
                    <?php foreach (['published', 'pending', 'rejected'] as $s) : ?>
                        <option value="<?php echo $s; ?>" <?php echo ($listing['status'] ?? 'published') === $s ? 'selected' : ''; ?>>
                            <?php echo ucfirst($s); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <label style="display:flex;align-items:center;gap:8px">
            <input type="checkbox" name="featured" value="1" style="width:auto;margin:0"
                <?php echo !empty($listing['featured']) ? 'checked' : ''; ?>>
            Featured (pinned to the top of its category)
        </label>

        <?php if ($isEdit && !empty($listing['favicon'])) : ?>
            <p class="hint">Icon:
                <img src="<?php echo e(asset_url(ltrim((string) $listing['favicon'], '/'))); ?>" alt="" width="20" height="20" style="vertical-align:-4px">
                <?php echo e((string) $listing['favicon']); ?>
            </p>
        <?php elseif (!empty(config('favicons')['enabled'])) : ?>
            <p class="hint">The site's favicon is fetched automatically when you save.</p>
        <?php endif; ?>

        <?php require C00D_ROOT . '/templates/_fields-input.php'; ?>

        <button type="submit" class="btn-primary"><?php echo $isEdit ? 'Save changes' : 'Create listing'; ?></button>
        <a class="btn-secondary" href="<?php echo e(url('/admin/listings')); ?>">Cancel</a>
    </form>
</section>

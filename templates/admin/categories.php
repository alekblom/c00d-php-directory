<?php
/* SPDX-License-Identifier: MIT */
$page_title = 'Categories — admin';
$noindex = true;
$adminNav = 'categories';
require C00D_ROOT . '/templates/admin/_nav.php';
$editing = null;
if (!empty($_GET['edit'])) {
    foreach ($categories as $c) {
        if ((int) $c['id'] === (int) $_GET['edit']) {
            $editing = $c;
        }
    }
}
?>
<h1>Categories</h1>

<section class="form-card">
    <h2><?php echo $editing ? 'Edit category' : 'Add category'; ?></h2>
    <form method="post" action="<?php echo e(url('/admin/categories/save')); ?>">
        <?php echo csrf_field(); ?>
        <?php if ($editing) : ?><input type="hidden" name="id" value="<?php echo (int) $editing['id']; ?>"><?php endif; ?>
        <div class="form-row">
            <label>Name <span class="req">*</span>
                <input type="text" name="name" required maxlength="120" value="<?php echo e((string) ($editing['name'] ?? '')); ?>">
            </label>
            <label>Slug <span class="hint">(auto)</span>
                <input type="text" name="slug" maxlength="90" value="<?php echo e((string) ($editing['slug'] ?? '')); ?>">
            </label>
            <label>Sort order
                <input type="number" name="sort_order" value="<?php echo (int) ($editing['sort_order'] ?? 0); ?>">
            </label>
        </div>
        <label>Description
            <textarea name="description" style="min-height:70px"><?php echo e((string) ($editing['description'] ?? '')); ?></textarea>
        </label>
        <label>Icon <span class="hint">(optional inline &lt;svg&gt;, 24×24 works best)</span>
            <textarea id="c00d-icon-field" name="icon" style="min-height:70px" placeholder="&lt;svg xmlns=... viewBox='0 0 24 24'&gt;&lt;path d='...'/&gt;&lt;/svg&gt;"><?php echo e((string) ($editing['icon'] ?? '')); ?></textarea>
        </label>

        <?php /* Draw one from a description. Off until a generator is configured. */ ?>
        <div class="icon-ai">
            <?php if (IconAi::configured()) : ?>
                <div class="icon-ai-row">
                    <input type="text" id="c00d-icon-subject" maxlength="200"
                           placeholder="<?php echo te('Describe it — “design tools”, “web hosting”…'); ?>"
                           value="<?php echo e((string) ($editing['name'] ?? '')); ?>">
                    <button type="button" class="btn-secondary" id="c00d-icon-generate"
                            data-endpoint="<?php echo e(url('/admin/categories/generate-icon')); ?>"
                            data-token="<?php echo e(csrf_token()); ?>">
                        <?php echo te('Draw icon'); ?>
                    </button>
                </div>
                <p class="hint" id="c00d-icon-status" aria-live="polite"></p>
                <div class="icon-ai-preview" id="c00d-icon-preview" hidden>
                    <span class="category-icon"></span>
                    <span class="hint"><?php echo te('Preview — save the category to keep it.'); ?></span>
                </div>
            <?php else : ?>
                <p class="hint">
                    <?php echo te('Icon drawing is off.'); ?>
                    <a href="<?php echo e(url('/admin/settings')); ?>"><?php echo te('Turn it on in Settings'); ?></a>
                    — <?php echo e(IconAi::requirement()); ?>
                </p>
            <?php endif; ?>
        </div>
        <button type="submit" class="btn-primary"><?php echo $editing ? 'Save category' : 'Add category'; ?></button>
        <?php if ($editing) : ?><a class="btn-secondary" href="<?php echo e(url('/admin/categories')); ?>">Cancel</a><?php endif; ?>
    </form>
</section>

<?php if ($categories) : ?>
    <div class="scroll-x" style="margin-top:20px">
    <table class="admin">
        <tr><th>Name</th><th>Slug</th><th>Listings</th><th>Order</th><th></th></tr>
        <?php foreach ($categories as $c) : ?>
            <tr>
                <td>
                    <?php if (!empty($c['icon'])) : ?><span class="category-icon" style="vertical-align:-5px"><?php echo Svg::sanitize((string) $c['icon']); ?></span><?php endif; ?>
                    <?php echo e((string) $c['name']); ?>
                </td>
                <td class="hint"><?php echo e((string) $c['slug']); ?></td>
                <td><?php echo (int) $c['listing_count']; ?></td>
                <td><?php echo (int) $c['sort_order']; ?></td>
                <td>
                    <a class="btn-small" href="<?php echo e(url('/admin/categories?edit=' . $c['id'])); ?>">Edit</a>
                    <a class="btn-small" href="<?php echo e(url('/c/' . $c['slug'])); ?>">View</a>
                    <form class="inline-form" method="post" action="<?php echo e(url('/admin/categories/delete')); ?>"
                          onsubmit="return confirm('Delete this category? Its listings stay, uncategorized.');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>">
                        <button class="btn-small danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
<?php endif; ?>

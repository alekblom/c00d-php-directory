<?php
/* SPDX-License-Identifier: MIT — edit static pages */
$page_title = 'Pages — admin';
$noindex = true;
$adminNav = 'pages';
require C00D_ROOT . '/templates/admin/_nav.php';
$v = static fn(string $k, string $d = ''): string => e((string) ($editing[$k] ?? $d));
?>
<h1>Pages</h1>
<p class="hint">Privacy and Terms start as editable placeholders — read them through and adjust
   them before you publish. These placeholders are filled in from
   <a href="<?php echo e(url('/admin/settings')); ?>">Settings</a> wherever you use them:
   <code>{company_name}</code>, <code>{company_address}</code>, <code>{contact_email}</code>,
   <code>{site_name}</code>, <code>{site_url}</code>.</p>

<section class="form-card" style="max-width:820px">
    <h2><?php echo $editing ? 'Edit page' : 'Add page'; ?></h2>
    <form method="post" action="<?php echo e(url('/admin/pages/save')); ?>">
        <?php echo csrf_field(); ?>
        <?php if ($editing) : ?><input type="hidden" name="id" value="<?php echo (int) $editing['id']; ?>"><?php endif; ?>

        <div class="form-row">
            <label>Title <span class="req">*</span>
                <input type="text" name="title" required maxlength="120" value="<?php echo $v('title'); ?>">
            </label>
            <label>Address <span class="hint">(auto)</span>
                <input type="text" name="slug" maxlength="90" value="<?php echo $v('slug'); ?>" placeholder="privacy">
            </label>
            <label>Order
                <input type="number" name="sort_order" value="<?php echo (int) ($editing['sort_order'] ?? 0); ?>">
            </label>
        </div>

        <label>Content <span class="hint">(HTML allowed — you are the author)</span>
            <textarea name="body" style="min-height:340px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px"><?php echo $v('body'); ?></textarea>
        </label>

        <label class="check">
            <input type="checkbox" name="show_in_footer" value="1" <?php echo ($editing['show_in_footer'] ?? 1) ? 'checked' : ''; ?>>
            <span>Link from the footer</span>
        </label>

        <button type="submit" class="btn-primary"><?php echo $editing ? 'Save page' : 'Add page'; ?></button>
        <?php if ($editing) : ?>
            <a class="btn-secondary" href="<?php echo e(url('/' . $editing['slug'])); ?>">View</a>
            <a class="btn-secondary" href="<?php echo e(url('/admin/pages')); ?>">Cancel</a>
        <?php endif; ?>
    </form>
</section>

<?php if ($pages) : ?>
    <div class="scroll-x" style="margin-top:20px">
    <table class="admin">
        <tr><th>Title</th><th>Address</th><th>In footer</th><th>Updated</th><th></th></tr>
        <?php foreach ($pages as $p) : ?>
            <tr>
                <td><?php echo e((string) $p['title']); ?></td>
                <td class="hint">/<?php echo e((string) $p['slug']); ?></td>
                <td><?php echo !empty($p['show_in_footer']) ? 'yes' : '—'; ?></td>
                <td class="hint"><?php echo $p['updated_at'] ? e(date('j M Y', strtotime((string) $p['updated_at']))) : '—'; ?></td>
                <td>
                    <a class="btn-small" href="<?php echo e(url('/admin/pages?edit=' . $p['id'])); ?>">Edit</a>
                    <a class="btn-small" href="<?php echo e(url('/' . $p['slug'])); ?>">View</a>
                    <form class="inline-form" method="post" action="<?php echo e(url('/admin/pages/delete')); ?>"
                          onsubmit="return confirm('Delete this page?');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                        <button class="btn-small danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
<?php endif; ?>

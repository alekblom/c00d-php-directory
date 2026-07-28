<?php
/* SPDX-License-Identifier: MIT */
$page_title = 'Listings — admin';
$noindex = true;
$adminNav = 'listings';
require C00D_ROOT . '/templates/admin/_nav.php';
?>
<h1>Listings</h1>

<form method="get" action="<?php echo e(url('/admin/listings')); ?>" class="page-search">
    <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Search name or URL…">
    <select name="status">
        <option value="">All statuses</option>
        <?php foreach (['published', 'pending', 'rejected'] as $s) : ?>
            <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<?php if (!$listings) : ?>
    <p class="empty">No listings match.</p>
<?php else : ?>
    <div class="scroll-x">
    <table class="admin">
        <tr><th>Name</th><th>Category</th><th>Status</th><th>Rating</th><th>Clicks</th><th></th></tr>
        <?php foreach ($listings as $l) : ?>
            <tr>
                <td>
                    <?php if (!empty($l['favicon'])) : ?>
                        <img src="<?php echo e(asset_url(ltrim((string) $l['favicon'], '/'))); ?>" alt="" width="16" height="16" style="vertical-align:-3px;margin-right:5px">
                    <?php endif; ?>
                    <?php echo e((string) $l['name']); ?>
                    <?php if (!empty($l['featured'])) : ?><span class="badge-featured">Featured</span><?php endif; ?>
                    <br><a class="hint" href="<?php echo e((string) $l['url']); ?>" target="_blank" rel="nofollow noopener"><?php echo e(host_of((string) $l['url'])); ?></a>
                </td>
                <td><?php echo e((string) ($l['category_name'] ?? '—')); ?></td>
                <td><span class="status-pill status-<?php echo e((string) $l['status']); ?>"><?php echo e((string) $l['status']); ?></span></td>
                <td><?php echo $l['rating_score'] !== null && $l['rating_score'] !== '' ? e(number_format((float) $l['rating_score'], 1)) : '—'; ?></td>
                <td><?php echo number_format((int) $l['clicks']); ?></td>
                <td>
                    <a class="btn-small" href="<?php echo e(url('/admin/listing?id=' . $l['id'])); ?>">Edit</a>
                    <?php if ($l['status'] !== 'published') : ?>
                        <form class="inline-form" method="post" action="<?php echo e(url('/admin/listing/status')); ?>">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                            <input type="hidden" name="status" value="published">
                            <input type="hidden" name="return" value="/admin/listings">
                            <button class="btn-small" type="submit">Publish</button>
                        </form>
                    <?php endif; ?>
                    <form class="inline-form" method="post" action="<?php echo e(url('/admin/listing/refetch-icon')); ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                        <button class="btn-small" type="submit" title="Fetch the site's favicon again">Icon</button>
                    </form>
                    <form class="inline-form" method="post" action="<?php echo e(url('/admin/listing/delete')); ?>"
                          onsubmit="return confirm('Delete this listing?');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                        <button class="btn-small danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
<?php endif; ?>

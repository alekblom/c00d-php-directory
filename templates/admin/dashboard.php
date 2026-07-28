<?php
/* SPDX-License-Identifier: MIT */
$page_title = 'Admin — ' . (config('site')['name'] ?? 'Directory');
$noindex = true;
$adminNav = 'dashboard';
require C00D_ROOT . '/templates/admin/_nav.php';
?>
<h1>Dashboard</h1>

<div class="stat-row">
    <div class="stat"><b><?php echo number_format((int) $counts['published']); ?></b><span>published</span></div>
    <div class="stat"><b><?php echo number_format((int) $counts['pending']); ?></b><span>pending</span></div>
    <div class="stat"><b><?php echo number_format((int) $counts['rejected']); ?></b><span>rejected</span></div>
    <div class="stat"><b><?php echo number_format((int) $counts['categories']); ?></b><span>categories</span></div>
    <div class="stat"><b><?php echo number_format((int) $counts['clicks']); ?></b><span>outbound clicks</span></div>
</div>

<h2>Moderation queue</h2>
<?php if (!$pending) : ?>
    <p class="empty">Nothing waiting for review.</p>
<?php else : ?>
    <div class="scroll-x">
    <table class="admin">
        <tr><th>Name</th><th>URL</th><th>Category</th><th>Submitted</th><th></th></tr>
        <?php foreach ($pending as $l) : ?>
            <tr>
                <td><?php echo e((string) $l['name']); ?></td>
                <td><a href="<?php echo e((string) $l['url']); ?>" target="_blank" rel="nofollow noopener"><?php echo e(host_of((string) $l['url'])); ?></a></td>
                <td><?php echo e((string) ($l['category_name'] ?? '—')); ?></td>
                <td><?php echo e((string) $l['created_at']); ?></td>
                <td>
                    <form class="inline-form" method="post" action="<?php echo e(url('/admin/listing/status')); ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                        <input type="hidden" name="status" value="published">
                        <input type="hidden" name="return" value="/admin">
                        <button class="btn-small" type="submit">Approve</button>
                    </form>
                    <form class="inline-form" method="post" action="<?php echo e(url('/admin/listing/status')); ?>">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>">
                        <input type="hidden" name="status" value="rejected">
                        <input type="hidden" name="return" value="/admin">
                        <button class="btn-small danger" type="submit">Reject</button>
                    </form>
                    <a class="btn-small" href="<?php echo e(url('/admin/listing?id=' . $l['id'])); ?>">Edit</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
<?php endif; ?>

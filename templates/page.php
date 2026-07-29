<?php
/* SPDX-License-Identifier: MIT — an editable static page */
$page_title = $page['title'] . ' — ' . Settings::get('site_name');
$page_description = excerpt(trim(strip_tags(page_placeholders((string) $page['body']))), 160);
?>
<nav class="breadcrumbs"><a href="<?php echo e(url('/')); ?>">Home</a> <span>/</span> <?php echo e((string) $page['title']); ?></nav>

<article class="static-page">
    <h1><?php echo e((string) $page['title']); ?></h1>
    <div class="page-body">
        <?php
        // Body is authored by the site administrator, so its HTML is rendered
        // as-is. Placeholders are escaped when substituted.
        echo page_placeholders((string) $page['body']);
        ?>
    </div>
    <?php if (!empty($page['updated_at'])) : ?>
        <p class="hint page-updated">Last updated <?php echo e(date('j F Y', strtotime((string) $page['updated_at']))); ?>.</p>
    <?php endif; ?>
</article>

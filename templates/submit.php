<?php
/* SPDX-License-Identifier: MIT — public submission form */
$site = ['name' => Settings::get('site_name')];
$page_title = 'Submit a listing — ' . ($site['name'] ?? 'Directory');
$page_description = 'Suggest a site for the directory. Submissions are reviewed before they go live.';
?>
<nav class="breadcrumbs"><a href="<?php echo e(url('/')); ?>"><?php echo te('Home'); ?></a> <span>/</span> Submit</nav>

<section class="form-card">
    <h1><?php echo te('Submit a listing'); ?></h1>
    <p class="hint">Suggest a site for the directory. Submissions are reviewed before they go live.</p>

    <form method="post" action="<?php echo e(url('/submit')); ?>">
        <!-- Honeypot: real people never see or fill this. -->
        <div class="honeypot" aria-hidden="true">
            <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <input type="hidden" name="_ts" id="c00d-ts" value="0">

        <label>Name <span class="req">*</span>
            <input type="text" name="name" maxlength="150" required>
        </label>

        <label>URL <span class="req">*</span>
            <input type="url" name="url" placeholder="https://example.com" required>
        </label>

        <?php if ($categories) : ?>
            <label>Category
                <select name="category_id">
                    <option value="">— choose —</option>
                    <?php foreach ($categories as $c) : ?>
                        <option value="<?php echo (int) $c['id']; ?>"><?php echo e((string) $c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>

        <label>Description
            <textarea name="description" maxlength="<?php echo (int) (config('directory')['max_description'] ?? 2000); ?>"
                      placeholder="What is this site about?"></textarea>
        </label>

        <?php if (!empty($fields)) : ?>
            <?php $fieldValues = []; require C00D_ROOT . '/templates/_fields-input.php'; ?>
        <?php endif; ?>

        <label>Your email <span class="hint">(optional — only used to contact you about this listing)</span>
            <input type="email" name="email" maxlength="190">
        </label>

        <button type="submit" class="btn-primary"><?php echo te('Submit for review'); ?></button>
    </form>
</section>

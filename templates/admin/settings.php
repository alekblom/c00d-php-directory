<?php
/* SPDX-License-Identifier: MIT — settings / customize */
$page_title = 'Settings — admin';
$noindex = true;
$adminNav = 'settings';
require C00D_ROOT . '/templates/admin/_nav.php';
$cur = static fn(string $k): mixed => Settings::get($k);
?>
<h1>Settings</h1>
<p class="hint">These override <code>config/config.php</code>. Leave a field empty to fall back to the config default.</p>

<form method="post" action="<?php echo e(url('/admin/settings/save')); ?>">
    <?php echo csrf_field(); ?>

    <section class="form-card">
        <h2>Site</h2>
        <label><?php echo e(Settings::DEFS['site_name']['label']); ?>
            <input type="text" name="site_name" maxlength="120" value="<?php echo e((string) $cur('site_name')); ?>">
        </label>
        <label><?php echo e(Settings::DEFS['site_tagline']['label']); ?>
            <input type="text" name="site_tagline" maxlength="200" value="<?php echo e((string) $cur('site_tagline')); ?>">
        </label>
        <label><?php echo e(Settings::DEFS['footer_note']['label']); ?>
            <input type="text" name="footer_note" maxlength="200" value="<?php echo e((string) $cur('footer_note')); ?>">
        </label>
    </section>

    <section class="form-card">
        <h2>Listing rows</h2>
        <p class="hint">Applies to the homepage, category pages and search results.</p>

        <label class="check">
            <input type="checkbox" name="show_favicons" value="1" <?php echo Settings::bool('show_favicons') ? 'checked' : ''; ?>>
            <span><?php echo e(Settings::DEFS['show_favicons']['label']); ?></span>
        </label>
        <label class="check">
            <input type="checkbox" name="show_ratings" value="1" <?php echo Settings::bool('show_ratings') ? 'checked' : ''; ?>>
            <span><?php echo e(Settings::DEFS['show_ratings']['label']); ?></span>
        </label>
        <label class="check">
            <input type="checkbox" name="show_descriptions" value="1" <?php echo Settings::bool('show_descriptions') ? 'checked' : ''; ?>>
            <span><?php echo e(Settings::DEFS['show_descriptions']['label']); ?></span>
        </label>

        <div class="form-row">
            <label><?php echo e(Settings::DEFS['per_category']['label']); ?>
                <input type="number" name="per_category" min="1" max="100" value="<?php echo (int) $cur('per_category'); ?>">
            </label>
            <label><?php echo e(Settings::DEFS['per_page']['label']); ?>
                <input type="number" name="per_page" min="1" max="200" value="<?php echo (int) $cur('per_page'); ?>">
            </label>
        </div>
    </section>

    <section class="form-card">
        <h2>Appearance</h2>
        <label><?php echo e(Settings::DEFS['accent_color']['label']); ?>
            <input type="color" name="accent_color" value="<?php echo e((string) $cur('accent_color')); ?>" style="width:80px;height:38px;padding:2px">
        </label>
        <label><?php echo e(Settings::DEFS['default_theme']['label']); ?>
            <select name="default_theme">
                <?php foreach (Settings::DEFS['default_theme']['options'] as $val => $lab) : ?>
                    <option value="<?php echo e($val); ?>" <?php echo (string) $cur('default_theme') === $val ? 'selected' : ''; ?>>
                        <?php echo e($lab); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="check">
            <input type="checkbox" name="allow_theme_toggle" value="1" <?php echo Settings::bool('allow_theme_toggle') ? 'checked' : ''; ?>>
            <span><?php echo e(Settings::DEFS['allow_theme_toggle']['label']); ?></span>
        </label>
        <p class="hint">Visitors who pick a theme keep it (stored in their browser); everyone else gets the default above.</p>
        <p class="hint">Everything else is CSS variables at the top of <code>public/assets/css/app.css</code>.</p>
    </section>

    <section class="form-card">
        <h2>Company details</h2>
        <p class="hint">Used to fill <code>{company_name}</code>, <code>{company_address}</code> and
           <code>{contact_email}</code> in your <a href="<?php echo e(url('/admin/pages')); ?>">Privacy and Terms pages</a>.</p>
        <label><?php echo e(Settings::DEFS['company_name']['label']); ?>
            <input type="text" name="company_name" maxlength="150" value="<?php echo e((string) $cur('company_name')); ?>">
        </label>
        <label><?php echo e(Settings::DEFS['company_address']['label']); ?>
            <input type="text" name="company_address" maxlength="200" value="<?php echo e((string) $cur('company_address')); ?>">
        </label>
        <label><?php echo e(Settings::DEFS['contact_email']['label']); ?>
            <input type="text" name="contact_email" maxlength="150" value="<?php echo e((string) $cur('contact_email')); ?>">
        </label>
    </section>

    <section class="form-card">
        <h2>Submissions</h2>
        <label class="check">
            <input type="checkbox" name="allow_submissions" value="1" <?php echo Settings::bool('allow_submissions') ? 'checked' : ''; ?>>
            <span><?php echo e(Settings::DEFS['allow_submissions']['label']); ?></span>
        </label>
        <p class="hint">When off, <code>/submit</code> returns 404 and the header link disappears.</p>
    </section>

    <button type="submit" class="btn-primary">Save settings</button>
</form>

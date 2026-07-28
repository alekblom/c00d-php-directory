<?php
/* SPDX-License-Identifier: MIT */
$page_title = 'Admin login';
$noindex = true;
?>
<section class="form-card narrow">
    <h1>Admin login</h1>
    <?php if (!empty($generated)) : ?>
        <p class="hint">No password configured — one was generated into <code>data/.generated_password</code> on the server.</p>
    <?php endif; ?>
    <form method="post" action="<?php echo e(url('/login')); ?>">
        <?php echo csrf_field(); ?>
        <label>Password
            <input type="password" name="password" required autofocus>
        </label>
        <button type="submit" class="btn-primary">Log in</button>
    </form>
</section>

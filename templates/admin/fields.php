<?php
/* SPDX-License-Identifier: MIT — define custom fields / taxonomies */
$page_title = 'Fields — admin';
$noindex = true;
$adminNav = 'fields';
require C00D_ROOT . '/templates/admin/_nav.php';

$editing = null;
if (!empty($_GET['edit'])) {
    foreach ($fields as $f) {
        if ((int) $f['id'] === (int) $_GET['edit']) {
            $editing = $f;
        }
    }
}
$val = static fn(string $k, string $d = ''): string => e((string) ($editing[$k] ?? $d));
$on  = static fn(string $k, bool $d = false): string => (($editing[$k] ?? ($d ? 1 : 0)) ? 'checked' : '');
?>
<h1>Fields</h1>
<p class="hint">Define the extra information your listings carry. <strong>Choice</strong> and
   <strong>Multiple choice</strong> act as taxonomies — shared terms you can filter by.</p>

<section class="form-card">
    <h2><?php echo $editing ? 'Edit field' : 'Add field'; ?></h2>
    <form method="post" action="<?php echo e(url('/admin/fields/save')); ?>">
        <?php echo csrf_field(); ?>
        <?php if ($editing) : ?><input type="hidden" name="id" value="<?php echo (int) $editing['id']; ?>"><?php endif; ?>

        <div class="form-row">
            <label>Label <span class="req">*</span>
                <input type="text" name="label" required maxlength="120" value="<?php echo $val('label'); ?>"
                       placeholder="Pricing">
            </label>
            <label>Key <span class="hint">(auto)</span>
                <input type="text" name="fkey" maxlength="60" value="<?php echo $val('fkey'); ?>" placeholder="pricing">
            </label>
            <label>Type
                <select name="type" id="field-type">
                    <?php foreach (Fields::TYPES as $t => $lab) : ?>
                        <option value="<?php echo e($t); ?>" <?php echo ($editing['type'] ?? 'text') === $t ? 'selected' : ''; ?>>
                            <?php echo e($lab); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Order
                <input type="number" name="sort_order" value="<?php echo (int) ($editing['sort_order'] ?? 0); ?>">
            </label>
        </div>

        <label>Choices <span class="hint">(one per line — only for Choice / Multiple choice)</span>
            <textarea name="options" style="min-height:90px" placeholder="Free&#10;Freemium&#10;Paid"><?php echo $val('options'); ?></textarea>
        </label>

        <label>Help text <span class="hint">(shown under the input in the listing form)</span>
            <input type="text" name="help" maxlength="180" value="<?php echo $val('help'); ?>">
        </label>

        <div class="form-row">
            <label class="check"><input type="checkbox" name="required" value="1" <?php echo $on('required'); ?>><span>Required</span></label>
            <label class="check"><input type="checkbox" name="show_on_detail" value="1" <?php echo $on('show_on_detail', true); ?>><span>Show on listing page</span></label>
            <label class="check"><input type="checkbox" name="show_in_list" value="1" <?php echo $on('show_in_list'); ?>><span>Show as a chip in listing rows</span></label>
            <label class="check"><input type="checkbox" name="filterable" value="1" <?php echo $on('filterable'); ?>><span>Offer as a filter</span></label>
            <label class="check"><input type="checkbox" name="public_submit" value="1" <?php echo $on('public_submit'); ?>><span>Ask on the submission form</span></label>
        </div>

        <button type="submit" class="btn-primary"><?php echo $editing ? 'Save field' : 'Add field'; ?></button>
        <?php if ($editing) : ?><a class="btn-secondary" href="<?php echo e(url('/admin/fields')); ?>">Cancel</a><?php endif; ?>
    </form>
</section>

<?php if ($fields) : ?>
    <div class="scroll-x" style="margin-top:20px">
    <table class="admin">
        <tr><th>Label</th><th>Key</th><th>Type</th><th>Shown</th><th>In use</th><th></th></tr>
        <?php foreach ($fields as $f) : ?>
            <tr>
                <td><?php echo e((string) $f['label']); ?><?php if (!empty($f['required'])) : ?> <span class="req">*</span><?php endif; ?></td>
                <td class="hint"><?php echo e((string) $f['fkey']); ?></td>
                <td><?php echo e(Fields::TYPES[$f['type']] ?? (string) $f['type']); ?></td>
                <td class="hint">
                    <?php
                    $shown = [];
                    if (!empty($f['show_on_detail'])) { $shown[] = 'page'; }
                    if (!empty($f['show_in_list']))   { $shown[] = 'rows'; }
                    if (!empty($f['filterable']))     { $shown[] = 'filter'; }
                    if (!empty($f['public_submit']))  { $shown[] = 'submit form'; }
                    echo $shown ? e(implode(', ', $shown)) : '—';
                    ?>
                </td>
                <td><?php echo (int) ($usage[$f['id']] ?? 0); ?></td>
                <td>
                    <a class="btn-small" href="<?php echo e(url('/admin/fields?edit=' . $f['id'])); ?>">Edit</a>
                    <form class="inline-form" method="post" action="<?php echo e(url('/admin/fields/delete')); ?>"
                          onsubmit="return confirm('Delete this field and all values stored for it?');">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $f['id']; ?>">
                        <button class="btn-small danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
<?php else : ?>
    <p class="empty">No fields yet. A directory of tools might add “Pricing” (Choice: Free / Freemium / Paid)
       and “Platform” (Multiple choice).</p>
<?php endif; ?>

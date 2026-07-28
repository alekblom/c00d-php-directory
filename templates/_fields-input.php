<?php
/* SPDX-License-Identifier: MIT
 * Inputs for the admin-defined fields, used by the listing form.
 * Expects: $fields (definitions), $fieldValues (field_id => list<string>)
 */
if (!$fields) {
    return;
}
?>
<section class="form-card">
    <h2>Details</h2>
    <?php foreach ($fields as $f) :
        $fid  = (int) $f['id'];
        $type = (string) $f['type'];
        $vals = $fieldValues[$fid] ?? [];
        $one  = (string) ($vals[0] ?? '');
        $name = 'field_' . $fid;
        ?>
        <?php if ($type === 'bool') : ?>
            <label class="check">
                <input type="checkbox" name="<?php echo e($name); ?>" value="1" <?php echo $one === '1' ? 'checked' : ''; ?>>
                <span><?php echo e((string) $f['label']); ?></span>
            </label>
        <?php elseif ($type === 'multiselect') : ?>
            <label><?php echo e((string) $f['label']); ?><?php if (!empty($f['required'])) : ?> <span class="req">*</span><?php endif; ?>
                <select name="<?php echo e($name); ?>[]" multiple size="<?php echo min(6, max(3, count(Fields::options($f)))); ?>">
                    <?php foreach (Fields::options($f) as $opt) : ?>
                        <option value="<?php echo e($opt); ?>" <?php echo in_array($opt, $vals, true) ? 'selected' : ''; ?>>
                            <?php echo e($opt); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php elseif ($type === 'select') : ?>
            <label><?php echo e((string) $f['label']); ?><?php if (!empty($f['required'])) : ?> <span class="req">*</span><?php endif; ?>
                <select name="<?php echo e($name); ?>">
                    <option value="">— none —</option>
                    <?php foreach (Fields::options($f) as $opt) : ?>
                        <option value="<?php echo e($opt); ?>" <?php echo $one === $opt ? 'selected' : ''; ?>><?php echo e($opt); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php elseif ($type === 'textarea') : ?>
            <label><?php echo e((string) $f['label']); ?><?php if (!empty($f['required'])) : ?> <span class="req">*</span><?php endif; ?>
                <textarea name="<?php echo e($name); ?>" style="min-height:80px"><?php echo e($one); ?></textarea>
            </label>
        <?php else :
            $inputType = match ($type) {
                'number' => 'number', 'url' => 'url', 'email' => 'email', 'date' => 'date', default => 'text',
            }; ?>
            <label><?php echo e((string) $f['label']); ?><?php if (!empty($f['required'])) : ?> <span class="req">*</span><?php endif; ?>
                <input type="<?php echo $inputType; ?>" name="<?php echo e($name); ?>" value="<?php echo e($one); ?>"
                       <?php echo $type === 'number' ? 'step="any"' : ''; ?>>
            </label>
        <?php endif; ?>
        <?php if (!empty($f['help'])) : ?><p class="hint" style="margin-top:-8px"><?php echo e((string) $f['help']); ?></p><?php endif; ?>
    <?php endforeach; ?>
</section>

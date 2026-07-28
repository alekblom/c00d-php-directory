<?php
/* SPDX-License-Identifier: MIT — bulk CSV import */
$page_title = 'Import — admin';
$noindex = true;
$adminNav = 'import';
require C00D_ROOT . '/templates/admin/_nav.php';
?>
<h1>Import listings</h1>
<p class="hint">Upload a CSV or paste one below. Only <code>url</code> is required —
   everything else is optional. Rows are matched on URL, so importing an updated
   file edits those listings instead of creating duplicates.</p>

<?php if (!empty($result)) : ?>
    <section class="form-card">
        <h2><?php echo !empty($wasDryRun) ? 'Preview' : 'Result'; ?></h2>
        <div class="stat-row">
            <div class="stat"><b><?php echo (int) $result['imported']; ?></b><span><?php echo !empty($wasDryRun) ? 'would be added' : 'added'; ?></span></div>
            <div class="stat"><b><?php echo (int) $result['updated']; ?></b><span><?php echo !empty($wasDryRun) ? 'would be updated' : 'updated'; ?></span></div>
            <div class="stat"><b><?php echo (int) $result['skipped']; ?></b><span>skipped</span></div>
        </div>
        <?php if (!empty($result['errors'])) : ?>
            <p class="hint">Rows that were skipped:</p>
            <ul class="import-errors">
                <?php foreach (array_slice($result['errors'], 0, 40) as $err) : ?>
                    <li><?php echo e($err); ?></li>
                <?php endforeach; ?>
                <?php if (count($result['errors']) > 40) : ?>
                    <li>… and <?php echo count($result['errors']) - 40; ?> more.</li>
                <?php endif; ?>
            </ul>
        <?php endif; ?>
        <?php if (!empty($wasDryRun)) : ?>
            <p class="hint">Nothing has been saved yet — submit again with preview off to import.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="form-card">
    <form method="post" action="<?php echo e(url('/admin/import')); ?>" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>

        <label>CSV file
            <input type="file" name="csvfile" accept=".csv,text/csv,text/plain">
        </label>

        <label>…or paste CSV
            <textarea name="csvtext" style="min-height:170px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:13px"
                      placeholder="url,name,category&#10;https://example.com,Example,Developer Tools"><?php echo e((string) ($pasted ?? '')); ?></textarea>
        </label>

        <div class="form-row">
            <label>Status for imported rows
                <select name="default_status">
                    <option value="published">Published</option>
                    <option value="pending">Pending review</option>
                </select>
            </label>
        </div>

        <label class="check">
            <input type="checkbox" name="dry_run" value="1" checked>
            <span>Preview first (check the file without saving anything)</span>
        </label>

        <label class="check">
            <input type="checkbox" name="fetch_icons" value="1">
            <span>Fetch favicons after importing (slower for large files)</span>
        </label>

        <button type="submit" class="btn-primary">Import</button>
        <a class="btn-secondary" href="<?php echo e(url('/admin/import/template')); ?>">Download template</a>
    </form>
</section>

<section class="form-card">
    <h2>Columns</h2>
    <table class="admin">
        <tr><th>Column</th><th>Notes</th></tr>
        <tr><td><code>url</code></td><td><strong>Required.</strong> Full http(s) address; also used to match existing listings.</td></tr>
        <tr><td><code>name</code></td><td>Defaults to the domain if left out.</td></tr>
        <tr><td><code>description</code></td><td>Plain text.</td></tr>
        <tr><td><code>category</code></td><td>By name. Categories that do not exist yet are created.</td></tr>
        <tr><td><code>rating_score</code></td><td>0–5, one decimal.</td></tr>
        <tr><td><code>rating_count</code></td><td>Whole number.</td></tr>
        <tr><td><code>featured</code></td><td><code>1</code>, <code>yes</code> or <code>true</code> to pin it.</td></tr>
        <tr><td><code>status</code></td><td><code>published</code>, <code>pending</code> or <code>rejected</code>; otherwise the choice above.</td></tr>
        <?php foreach (Repo::fields() as $f) : ?>
            <tr>
                <td><code><?php echo e((string) $f['fkey']); ?></code></td>
                <td>
                    <?php echo e((string) $f['label']); ?> —
                    <?php echo e(Fields::TYPES[$f['type']] ?? (string) $f['type']); ?>
                    <?php if (Fields::isTermType((string) $f['type'])) : ?>
                        (<?php echo e(implode(', ', Fields::options($f))); ?><?php echo $f['type'] === 'multiselect' ? '; separate several with |' : ''; ?>)
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

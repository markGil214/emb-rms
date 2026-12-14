<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('catalog/_styles') ?>
<?php
helper('number');
$errors = session('errors') ?? [];
$oldIds = old('file_ids');
$isChecked = static fn (int $id) => $oldIds === null || in_array((string) $id, (array) $oldIds, true);
?>

<div class="cat-wrap" style="max-width:820px;">
    <p style="margin-bottom:12px;"><a href="<?= url_to('catalog.show', $folder['folder_id']) ?>" class="cat-meta">&larr; Back to record</a></p>

    <div class="cat-head">
        <div>
            <h1 class="cat-title">Request a digital copy</h1>
            <p class="cat-sub">Ask once for copies of the scanned files you need. When the request is approved you can download them. There's nothing to return.</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="cat-alert cat-alert-err" role="alert">
            <?php foreach ($errors as $e): ?><div><?= esc($e) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= url_to('copies.store') ?>" class="cat-card" data-confirm-message="Submit this digital copy request?">
        <?= csrf_field() ?>
        <input type="hidden" name="folder_id" value="<?= (int) $folder['folder_id'] ?>">

        <dl class="cat-dl" style="border-bottom:1px solid #f1f5f9;">
            <dt>Record</dt><dd><?= esc($folder['company_name']) ?></dd>
            <dt>File code</dt><dd class="cat-code"><?= esc($folder['file_code'] ?: '—') ?></dd>
        </dl>

        <div class="cat-form">
            <fieldset>
                <legend class="cat-label">Files to copy</legend>
                <ul class="cat-files cat-pick" style="padding:0;">
                    <?php foreach ($files as $file): ?>
                        <li>
                            <label>
                                <input type="checkbox" name="file_ids[]" value="<?= (int) $file['file_id'] ?>" <?= $isChecked((int) $file['file_id']) ? 'checked' : '' ?>>
                                <span style="overflow-wrap:anywhere;"><?= esc($file['file_name']) ?></span>
                            </label>
                            <span class="cat-meta" style="white-space:nowrap;"><?= esc(number_to_size((int) $file['file_size'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </fieldset>

            <div>
                <label for="purpose" class="cat-label">Purpose <span style="color:#dc2626;">*</span></label>
                <textarea id="purpose" name="purpose" class="cat-textarea" maxlength="1000" required
                          placeholder="What do you need these files for?"><?= esc(old('purpose')) ?></textarea>
            </div>

            <p class="cat-note">Your name and each download are recorded. Please handle downloaded copies according to office records policy.</p>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button type="submit" class="cat-btn cat-btn-primary">Submit request</button>
                <a href="<?= url_to('catalog.show', $folder['folder_id']) ?>" class="cat-btn cat-btn-ghost">Cancel</a>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

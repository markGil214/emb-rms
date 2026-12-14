<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('catalog/_styles') ?>
<?php
helper('number');
$my = $my ?? [];
$isAvailable = $folder['status'] === 'Available';
$borrowUrl = url_to('borrows.create') . '?' . http_build_query(['folder_id' => $folder['folder_id']]);
$copyUrl = url_to('copies.create') . '?' . http_build_query(['folder_id' => $folder['folder_id']]);
?>

<div class="cat-wrap">
    <p style="margin-bottom:12px;"><a href="<?= url_to('catalog.index') ?>" class="cat-meta">&larr; Back to catalog</a></p>

    <div class="cat-head">
        <div style="min-width:0;">
            <h1 class="cat-title"><?= esc($folder['company_name']) ?></h1>
            <div class="cat-tags">
                <span class="cat-badge <?= $isAvailable ? 'cat-b-avail' : 'cat-b-out' ?>"><?= $isAvailable ? 'Physical folder available' : ($folder['status'] === 'Borrowed' ? 'Physical folder out' : esc($folder['status'])) ?></span>
                <span class="cat-badge cat-b-muted"><?= count($files) ?> scanned file<?= count($files) === 1 ? '' : 's' ?></span>
            </div>
        </div>
    </div>

    <div class="cat-grid2">
        <div class="cat-card">
            <dl class="cat-dl">
                <dt>File code</dt><dd class="cat-code"><?= esc($folder['file_code'] ?: '—') ?></dd>
                <dt>Company</dt><dd><?= esc($folder['company_name']) ?></dd>
                <dt>Location</dt><dd><?= esc($folder['company_location'] ?: '—') ?></dd>
                <dt>Document type</dt><dd><?= esc($folder['type_name'] ?: '—') ?></dd>
                <dt>Category</dt><dd><?= esc($folder['category_name'] ?: '—') ?></dd>
                <dt>Added</dt><dd><?= !empty($folder['created_at']) ? esc(date('M d, Y', strtotime($folder['created_at']))) : '—' ?></dd>
            </dl>

            <h2 class="cat-section-title">Scanned files</h2>
            <?php if (empty($files)): ?>
                <p class="cat-meta" style="padding:8px 20px 20px;">This folder has no scanned files. Only the physical folder can be requested.</p>
            <?php else: ?>
                <ul class="cat-files">
                    <?php foreach ($files as $file): ?>
                        <li>
                            <span style="overflow-wrap:anywhere;"><?= esc($file['file_name']) ?></span>
                            <span class="cat-meta" style="white-space:nowrap;"><?= esc(number_to_size($file['file_size'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="cat-meta" style="padding:0 20px 20px;">Files can be downloaded once a digital copy request is approved.</p>
            <?php endif; ?>
        </div>

        <div class="cat-card cat-reqbox">
            <div class="cat-reqopt">
                <h3>Digital copy</h3>
                <p>Ask once for copies of the scanned files. When approved, you can download them. There's nothing to return.</p>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    <?php if (!empty($my['approved_copy'])): ?>
                        <a href="<?= url_to('copies.show', $my['approved_copy']) ?>" class="cat-btn cat-btn-primary cat-btn-sm">Download your copy</a>
                    <?php endif; ?>
                    <?php if (!empty($my['pending_copy'])): ?>
                        <a href="<?= url_to('copies.show', $my['pending_copy']) ?>" class="cat-btn cat-btn-ghost cat-btn-sm">Request pending — view</a>
                    <?php elseif ($canCopy): ?>
                        <a href="<?= esc($copyUrl, 'attr') ?>" class="cat-btn <?= empty($my['approved_copy']) ? 'cat-btn-primary' : 'cat-btn-ghost' ?> cat-btn-sm"><?= empty($my['approved_copy']) ? 'Request digital copy' : 'Request again' ?></a>
                    <?php elseif (empty($my['approved_copy'])): ?>
                        <span class="cat-btn cat-btn-sm" aria-disabled="true"><?= empty($files) ? 'No scanned files' : 'Not available' ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="cat-reqopt">
                <h3>Physical folder</h3>
                <p>Borrow the original folder from the records room. Return it by the due date.</p>
                <?php if (!empty($my['pending_borrow'])): ?>
                    <a href="<?= url_to('borrows.show', $my['pending_borrow']) ?>" class="cat-btn cat-btn-ghost cat-btn-sm">Request pending — view</a>
                <?php elseif (!empty($my['borrowed'])): ?>
                    <a href="<?= url_to('borrows.show', $my['borrowed']) ?>" class="cat-btn cat-btn-ghost cat-btn-sm">You have this folder</a>
                <?php elseif ($canPhysical): ?>
                    <a href="<?= esc($borrowUrl, 'attr') ?>" class="cat-btn cat-btn-dark cat-btn-sm">Request physical folder</a>
                <?php else: ?>
                    <span class="cat-btn cat-btn-sm" aria-disabled="true">Currently out</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

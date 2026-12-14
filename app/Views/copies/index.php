<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('catalog/_styles') ?>
<?php
$tabUrl = static fn (string $s) => url_to('copies.index') . ($s !== '' ? '?' . http_build_query(['status' => $s]) : '');
$tabs = ['' => 'All'] + array_combine(\App\Models\CopyRequestModel::STATUSES, \App\Models\CopyRequestModel::STATUSES);
?>

<div class="cat-wrap">
    <div class="cat-head">
        <div>
            <h1 class="cat-title">Digital Copies</h1>
            <p class="cat-sub">
                <?= $isReviewer
                    ? 'Requests for downloadable copies of scanned files. Approved requesters can download the files they asked for, and each download is recorded.'
                    : 'Your requests for copies of scanned files. Once a request is approved, open it to download the files.' ?>
            </p>
        </div>
        <?php if (can('request_borrow')): ?>
            <a href="<?= url_to('catalog.index') ?>" class="cat-btn cat-btn-primary">Find a record</a>
        <?php endif; ?>
    </div>

    <nav class="cat-tabs" aria-label="Filter by status">
        <?php foreach ($tabs as $value => $label): ?>
            <a href="<?= esc($tabUrl($value), 'attr') ?>" class="cat-tab" <?= $status === $value ? 'aria-current="page"' : '' ?>>
                <?= esc($label) ?>
                <?php if ($value !== ''): ?><span class="cat-tab-n"><?= (int) $counts[$value] ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="cat-card">
        <?php if (empty($requests)): ?>
            <div class="cat-empty">
                <?= $status !== '' ? 'No ' . strtolower(esc($status)) . ' requests.' : 'No digital copy requests yet.' ?>
                <?php if (!$isReviewer && $status === ''): ?>
                    <br>Find a record in the <a href="<?= url_to('catalog.index') ?>">Document Catalog</a> and choose "Request digital copy".
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="cat-list">
                <?php foreach ($requests as $r): ?>
                    <div class="cat-row">
                        <div style="min-width:0;">
                            <a class="cat-name" href="<?= url_to('copies.show', $r['request_id']) ?>"><?= esc($r['company_name'] ?? 'Unknown record') ?></a>
                            <div class="cat-code"><?= esc($r['file_code'] ?: '—') ?> · Request #<?= (int) $r['request_id'] ?></div>
                            <div class="cat-tags">
                                <?= view('copies/_status', ['status' => $r['status']]) ?>
                                <span class="cat-badge cat-b-muted"><?= (int) $r['file_count'] ?> file<?= (int) $r['file_count'] === 1 ? '' : 's' ?></span>
                            </div>
                            <div class="cat-meta" style="margin-top:6px;">
                                <?php if ($isReviewer): ?>
                                    <?= esc(trim($r['requester_name']) ?: $r['requester_username']) ?> ·
                                <?php endif; ?>
                                Requested <?= esc(date('M d, Y g:i A', strtotime($r['created_at']))) ?>
                            </div>
                        </div>
                        <div class="cat-actions">
                            <a href="<?= url_to('copies.show', $r['request_id']) ?>" class="cat-btn <?= ($r['status'] === 'Approved' && !$isReviewer) || ($r['status'] === 'Pending' && $isReviewer) ? 'cat-btn-primary' : 'cat-btn-ghost' ?> cat-btn-sm">
                                <?php if ($r['status'] === 'Pending' && $isReviewer): ?>Review
                                <?php elseif ($r['status'] === 'Approved' && !$isReviewer): ?>Download files
                                <?php else: ?>View<?php endif; ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

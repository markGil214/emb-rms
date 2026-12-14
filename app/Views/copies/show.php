<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('catalog/_styles') ?>
<?php
helper('number');
$r = $request;
$requester = trim($r['requester_name']) ?: $r['requester_username'];
$reviewer = trim((string) $r['reviewer_name']) ?: $r['reviewer_username'];
$fmt = static fn (?string $d) => $d ? date('M d, Y g:i A', strtotime($d)) : '—';
?>

<div class="cat-wrap">
    <p style="margin-bottom:12px;"><a href="<?= url_to('copies.index') ?>" class="cat-meta">&larr; Back to digital copies</a></p>

    <div class="cat-head">
        <div style="min-width:0;">
            <h1 class="cat-title">Digital copy request #<?= (int) $r['request_id'] ?></h1>
            <div class="cat-tags"><?= view('copies/_status', ['status' => $r['status']]) ?></div>
        </div>
    </div>

    <div class="cat-grid2">
        <div class="cat-card">
            <dl class="cat-dl">
                <dt>Record</dt>
                <dd>
                    <?= esc($r['company_name'] ?? 'Unknown record') ?>
                    <div class="cat-code"><?= esc($r['file_code'] ?: '—') ?></div>
                </dd>
                <dt>Requested by</dt><dd><?= esc($requester) ?></dd>
                <dt>Requested on</dt><dd><?= esc($fmt($r['created_at'])) ?></dd>
                <dt>Purpose</dt><dd><?= nl2br(esc($r['purpose'])) ?></dd>
                <?php if ($r['status'] !== 'Pending'): ?>
                    <dt><?= $r['status'] === 'Approved' ? 'Approved by' : 'Declined by' ?></dt>
                    <dd><?= esc($reviewer ?: '—') ?> · <?= esc($fmt($r['reviewed_at'])) ?></dd>
                    <?php if (!empty($r['review_remarks'])): ?>
                        <dt><?= $r['status'] === 'Declined' ? 'Reason' : 'Remarks' ?></dt><dd><?= nl2br(esc($r['review_remarks'])) ?></dd>
                    <?php endif; ?>
                <?php endif; ?>
            </dl>

            <h2 class="cat-section-title">Files</h2>
            <ul class="cat-files">
                <?php foreach ($files as $f): ?>
                    <li style="align-items:center;">
                        <div style="min-width:0;">
                            <div style="overflow-wrap:anywhere;"><?= esc($f['file_name']) ?></div>
                            <div class="cat-meta">
                                <?= $f['available'] ? esc(number_to_size($f['file_size'])) : 'No longer available' ?>
                                <?php if ($r['status'] === 'Approved'): ?>
                                    · <?= (int) $f['download_count'] === 0 ? 'Not downloaded yet' : 'Downloaded ' . (int) $f['download_count'] . '×, last ' . esc($fmt($f['last_downloaded_at'])) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($canDownload && $f['available']): ?>
                            <a href="<?= url_to('copies.download', $r['request_id'], $f['file_id']) ?>" class="cat-btn cat-btn-primary cat-btn-sm">Download</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="cat-card cat-reqbox">
            <?php if ($canReview): ?>
                <div class="cat-reqopt">
                    <h3>Approve</h3>
                    <p><?= esc($requester) ?> will be able to download the files listed. There's no due date.</p>
                    <form method="POST" action="<?= url_to('copies.approve', $r['request_id']) ?>" data-confirm-message="Approve this request? The requester will be able to download the files.">
                        <?= csrf_field() ?>
                        <label for="approve_remarks" class="cat-label">Remarks (optional)</label>
                        <textarea id="approve_remarks" name="remarks" class="cat-textarea" style="min-height:70px;" maxlength="1000"></textarea>
                        <button type="submit" class="cat-btn cat-btn-primary cat-btn-sm" style="margin-top:10px;">Approve request</button>
                    </form>
                </div>
                <div class="cat-reqopt">
                    <h3>Decline</h3>
                    <form method="POST" action="<?= url_to('copies.decline', $r['request_id']) ?>" data-confirm-message="Decline this request?">
                        <?= csrf_field() ?>
                        <label for="decline_remarks" class="cat-label">Reason <span style="color:#dc2626;">*</span></label>
                        <textarea id="decline_remarks" name="remarks" class="cat-textarea" style="min-height:70px;" maxlength="1000" required></textarea>
                        <button type="submit" class="cat-btn cat-btn-dark cat-btn-sm" style="margin-top:10px;">Decline request</button>
                    </form>
                </div>
            <?php elseif ($r['status'] === 'Pending'): ?>
                <div class="cat-note">Waiting for the records office to review this request. You'll be able to download the files here once it's approved.</div>
            <?php elseif ($r['status'] === 'Approved'): ?>
                <div class="cat-note">
                    <?php if ($isOwner): ?>
                        Approved. You can download these files whenever you need them. Each download is recorded.
                    <?php else: ?>
                        Approved. Only the requester can download these files, and each download is recorded.
                    <?php endif; ?>
                </div>
                <?php if ($isOwner): ?>
                    <a href="<?= url_to('catalog.show', $r['folder_id']) ?>" class="cat-btn cat-btn-ghost cat-btn-sm">Request other files from this record</a>
                <?php endif; ?>
            <?php else: ?>
                <div class="cat-note">This request was declined.<?= $isOwner ? ' You can submit a new request from the catalog.' : '' ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

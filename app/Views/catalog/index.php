<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= $this->include('catalog/_styles') ?>
<?php
$folders = $folders ?? [];
$filters = $filters ?? [];
$statusBadge = static function (string $status): array {
    return $status === 'Available'
        ? ['cat-b-avail', 'Available']
        : ['cat-b-out', $status === 'Borrowed' ? 'Physical folder out' : $status];
};
?>

<div class="cat-wrap">
    <div class="cat-head">
        <div>
            <h1 class="cat-title">Document Catalog</h1>
            <p class="cat-sub">Find a record and request it: borrow the physical folder, or request a digital copy of its scanned files to download.</p>
        </div>
        <div class="cat-actions">
            <a href="<?= url_to('copies.index') ?>" class="cat-btn cat-btn-ghost">My digital copies</a>
            <a href="<?= url_to('borrows.index') ?>" class="cat-btn cat-btn-ghost">My borrow requests</a>
        </div>
    </div>

    <form method="GET" action="<?= url_to('catalog.index') ?>" class="cat-card cat-filters" role="search">
        <input type="search" name="q" value="<?= esc($filters['q'] ?? '') ?>" class="cat-input" placeholder="Search company, file code, or location..." aria-label="Search the catalog">
        <select name="category" class="cat-select" aria-label="Category">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['category_id'] ?>" <?= (int) ($filters['category'] ?? 0) === (int) $c['category_id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type" class="cat-select" aria-label="Document type">
            <option value="">All types</option>
            <?php foreach ($types as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= (int) ($filters['type'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="availability" class="cat-select" aria-label="Physical availability">
            <option value="">Any availability</option>
            <option value="available" <?= ($filters['availability'] ?? '') === 'available' ? 'selected' : '' ?>>Physical folder available</option>
            <option value="out" <?= ($filters['availability'] ?? '') === 'out' ? 'selected' : '' ?>>Physical folder out</option>
        </select>
        <label class="cat-check"><input type="checkbox" name="files" value="1" <?= !empty($filters['files']) ? 'checked' : '' ?>> Has scanned files</label>
        <button type="submit" class="cat-btn cat-btn-dark">Search</button>
    </form>

    <div class="cat-card">
        <?php if (empty($folders)): ?>
            <div class="cat-empty">No records match your search. Try fewer filters.</div>
        <?php else: ?>
            <div class="cat-list">
                <?php foreach ($folders as $f): ?>
                    <?php [$bClass, $bLabel] = $statusBadge($f['status']); $my = $f['my']; ?>
                    <div class="cat-row">
                        <div style="min-width:0;">
                            <a class="cat-name" href="<?= url_to('catalog.show', $f['folder_id']) ?>"><?= esc($f['company_name']) ?></a>
                            <div class="cat-code"><?= esc($f['file_code'] ?: '—') ?></div>
                            <div class="cat-tags">
                                <span class="cat-badge <?= $bClass ?>"><?= esc($bLabel) ?></span>
                                <?php if (!empty($f['type_name'])): ?><span class="cat-badge cat-b-muted"><?= esc($f['type_name']) ?></span><?php endif; ?>
                                <?php if (!empty($f['category_name'])): ?><span class="cat-badge cat-b-muted"><?= esc($f['category_name']) ?></span><?php endif; ?>
                                <span class="cat-badge cat-b-muted"><?= $f['file_count'] > 0 ? $f['file_count'] . ' scanned file' . ($f['file_count'] === 1 ? '' : 's') : 'No scanned files' ?></span>
                                <?php if (!empty($my['approved_copy'])): ?>
                                    <span class="cat-badge cat-b-info">Your copy is ready</span>
                                <?php elseif (!empty($my['pending_copy'])): ?>
                                    <span class="cat-badge cat-b-info">Copy request pending</span>
                                <?php endif; ?>
                                <?php if (!empty($my['borrowed'])): ?>
                                    <span class="cat-badge cat-b-info">You have this folder</span>
                                <?php elseif (!empty($my['pending_borrow'])): ?>
                                    <span class="cat-badge cat-b-info">Borrow request pending</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($f['company_location'])): ?>
                                <div class="cat-meta" style="margin-top:6px;"><?= esc($f['company_location']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="cat-actions">
                            <?php if (!empty($my['approved_copy'])): ?>
                                <a href="<?= url_to('copies.show', $my['approved_copy']) ?>" class="cat-btn cat-btn-primary cat-btn-sm">Download copy</a>
                            <?php endif; ?>
                            <a href="<?= url_to('catalog.show', $f['folder_id']) ?>" class="cat-btn cat-btn-ghost cat-btn-sm">Details &amp; request</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($pager && $pager->getPageCount('catalog') > 1): ?>
                <div class="cat-pager">
                    <span class="cat-meta">Page <?= $pager->getCurrentPage('catalog') ?> of <?= $pager->getPageCount('catalog') ?> · <?= number_format($pager->getTotal('catalog')) ?> records</span>
                    <?= $pager->links('catalog') ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

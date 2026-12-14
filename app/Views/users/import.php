<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$candidates = $candidates ?? [];
$counts = $counts ?? ['total' => 0, 'ready' => 0, 'imported' => 0, 'blocked' => 0];
$roles = $roles ?? [];
?>

<style>
    .imp-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; }
    .imp-toolbar { display:flex; flex-wrap:wrap; gap:12px; align-items:center; padding:16px 20px; }
    .imp-search { position:relative; flex:1; min-width:240px; }
    .imp-search svg { position:absolute; left:12px; top:50%; transform:translateY(-50%); width:18px; height:18px; color:#94a3b8; }
    .imp-input, .imp-select { height:42px; border:1px solid #cbd5e1; border-radius:8px; font-size:14px; color:#1e293b; background:#fff; outline:none; }
    .imp-input { width:100%; padding:0 12px 0 40px; }
    .imp-select { padding:0 12px; min-width:160px; cursor:pointer; }
    .imp-input:focus, .imp-select:focus { border-color:#3b82f6; box-shadow:0 0 0 3px rgba(59,130,246,0.1); }

    .imp-stats { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:16px; margin-bottom:24px; }
    .imp-stat { padding:18px 20px; }
    .imp-stat p:first-child { font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.05em; }
    .imp-stat p:last-child { font-size:24px; font-weight:900; color:#0f172a; margin-top:2px; font-variant-numeric:tabular-nums; }

    .imp-badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:9999px; font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; white-space:nowrap; }
    .imp-ready    { background:#eff6ff; color:#1e40af; }
    .imp-imported { background:#ecfdf5; color:#065f46; }
    .imp-blocked  { background:#fef2f2; color:#991b1b; }
    .imp-active   { background:#ecfdf5; color:#065f46; }
    .imp-inactive { background:#f1f5f9; color:#475569; }
    .imp-note { display:block; font-size:11px; color:#b45309; margin-top:2px; }

    .imp-table th { padding:12px 16px; text-align:left; font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.08em; background:#f8fafc; position:sticky; top:0; z-index:1; }
    .imp-table td { padding:12px 16px; font-size:14px; color:#334155; vertical-align:top; border-top:1px solid #f1f5f9; }
    .imp-table tr.is-disabled td { color:#94a3b8; }
    .imp-table input[type=checkbox] { width:16px; height:16px; cursor:pointer; accent-color:#2563eb; }
    .imp-table input[type=checkbox]:disabled { cursor:not-allowed; opacity:0.4; }
    .imp-scroll { max-height:60vh; overflow:auto; }

    .imp-actionbar { position:sticky; bottom:0; z-index:5; display:flex; flex-wrap:wrap; gap:12px; align-items:center; justify-content:space-between; padding:14px 20px; border-top:1px solid #e2e8f0; background:#f8fafc; border-radius:0 0 12px 12px; }
    .imp-btn { height:42px; padding:0 22px; border:none; border-radius:8px; font-size:14px; font-weight:700; cursor:pointer; background:#2563eb; color:#fff; }
    .imp-btn:hover:not(:disabled) { background:#1d4ed8; }
    .imp-btn:disabled { background:#94a3b8; cursor:not-allowed; }
    .imp-alert { padding:14px 18px; border-radius:12px; margin-bottom:20px; font-size:14px; font-weight:600; }
    .imp-alert-success { background:#f0fdf4; border:1px solid #bcf0da; color:#166534; }
    .imp-alert-warning { background:#fffbeb; border:1px solid #fde68a; color:#92400e; }
    .imp-alert-error   { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; }
    .imp-info { font-size:13px; color:#475569; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:14px 18px; margin-bottom:24px; }

    .dark .imp-card { background:var(--color-bg-secondary); border-color:var(--color-border); }
    .dark .imp-input, .dark .imp-select { background:var(--color-bg-secondary); border-color:var(--color-border-light); color:var(--color-text) !important; }
    .dark .imp-stat p:first-child { color:var(--color-text-muted); }
    .dark .imp-stat p:last-child { color:var(--color-text); }
    .dark .imp-table th { background:var(--color-bg-tertiary); color:var(--color-text-muted); }
    .dark .imp-table td { color:var(--color-text-secondary); border-color:var(--color-border); }
    .dark .imp-table tr.is-disabled td { color:var(--color-text-muted); }
    .dark .imp-actionbar { background:var(--color-bg-tertiary); border-color:var(--color-border); }
    .dark .imp-info { background:var(--color-bg-tertiary); border-color:var(--color-border); color:var(--color-text-secondary); }
    .dark .imp-ready    { background:rgba(59,130,246,0.2); color:#93c5fd !important; }
    .dark .imp-imported, .dark .imp-active { background:rgba(34,197,94,0.2); color:#86efac !important; }
    .dark .imp-blocked  { background:rgba(220,38,38,0.2); color:#fca5a5 !important; }
    .dark .imp-inactive { background:var(--color-bg-tertiary); color:var(--color-text-muted) !important; }
    .dark .imp-note { color:#fcd34d; }
    .dark .imp-alert-success { background:rgba(34,197,94,0.15); border-color:rgba(34,197,94,0.4); color:#86efac; }
    .dark .imp-alert-warning { background:rgba(245,158,11,0.15); border-color:rgba(245,158,11,0.4); color:#fcd34d; }
    .dark .imp-alert-error   { background:rgba(220,38,38,0.15); border-color:rgba(220,38,38,0.4); color:#fca5a5; }
</style>

<div class="max-w-8xl mx-auto px-4 py-6 sm:px-6 lg:px-8">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="imp-alert imp-alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('warning')): ?>
        <div class="imp-alert imp-alert-warning"><?= esc(session()->getFlashdata('warning')) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="imp-alert imp-alert-error"><?= esc($error) ?></div>
    <?php endif; ?>

    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900 tracking-tight">Import Users from HRIS</h1>
            <p class="text-base text-gray-500 mt-1">Bring HRIS accounts into the Records Management System.</p>
        </div>
        <a href="<?= url_to('users.index') ?>" class="inline-flex items-center px-5 py-2.5 text-sm font-bold rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50">
            &larr; Back to User Management
        </a>
    </div>

    <div class="imp-info">
        Imported accounts are activated immediately: no invitation email or activation code is sent.
        Users sign in with their <strong>HRIS username and password</strong>. Accounts inactive in HRIS are imported as Inactive.
    </div>

    <div class="imp-stats">
        <div class="imp-card imp-stat"><p>In HRIS</p><p><?= number_format($counts['total']) ?></p></div>
        <div class="imp-card imp-stat"><p>Ready to import</p><p><?= number_format($counts['ready']) ?></p></div>
        <div class="imp-card imp-stat"><p>Already imported</p><p><?= number_format($counts['imported']) ?></p></div>
        <div class="imp-card imp-stat"><p>Cannot import</p><p><?= number_format($counts['blocked']) ?></p></div>
    </div>

    <form method="POST" action="<?= url_to('users.import.store') ?>" id="importForm" class="imp-card">
        <?= csrf_field() ?>

        <div class="imp-toolbar">
            <div class="imp-search">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="search" id="impSearch" class="imp-input" placeholder="Search name, username, email, or designation..." aria-label="Search HRIS users">
            </div>
            <select id="impState" class="imp-select" aria-label="Filter by import state">
                <option value="ready" selected>Ready to import</option>
                <option value="imported">Already imported</option>
                <option value="blocked">Cannot import</option>
                <option value="">All</option>
            </select>
            <select id="impHris" class="imp-select" aria-label="Filter by HRIS status">
                <option value="active" selected>HRIS active only</option>
                <option value="inactive">HRIS inactive only</option>
                <option value="">Any HRIS status</option>
            </select>
        </div>

        <div class="imp-scroll">
            <table class="imp-table min-w-full">
                <thead>
                    <tr>
                        <th style="width:44px;"><input type="checkbox" id="impAll" aria-label="Select all shown users that can be imported"></th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Designation</th>
                        <th>HRIS status</th>
                        <th>Import</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($candidates as $c): ?>
                        <?php
                            $name = trim($c['last_name'] . ', ' . $c['first_name'] . ($c['middle_name'] !== '' ? ' ' . mb_substr($c['middle_name'], 0, 1) . '.' : ''), ', ');
                            $selectable = $c['state'] === 'ready';
                            $search = strtolower(implode(' ', [$c['first_name'], $c['last_name'], $c['middle_name'], $c['username'], $c['email'], $c['designation']]));
                        ?>
                        <tr class="imp-row <?= $selectable ? '' : 'is-disabled' ?>"
                            data-state="<?= esc($c['state']) ?>"
                            data-hris="<?= $c['hris_active'] ? 'active' : 'inactive' ?>"
                            data-search="<?= esc($search) ?>">
                            <td>
                                <input type="checkbox" name="hris_ids[]" value="<?= (int) $c['hris_id'] ?>" class="imp-check"
                                    <?= $selectable ? '' : 'disabled' ?> aria-label="Import <?= esc($c['username']) ?>">
                            </td>
                            <td class="font-semibold"><?= esc($name !== '' ? $name : '—') ?></td>
                            <td><?= esc($c['username']) ?></td>
                            <td>
                                <?= esc($c['email'] !== '' ? $c['email'] : '—') ?>
                            </td>
                            <td><?= esc($c['designation'] !== '' ? $c['designation'] : '—') ?></td>
                            <td>
                                <span class="imp-badge <?= $c['hris_active'] ? 'imp-active' : 'imp-inactive' ?>"><?= $c['hris_active'] ? 'Active' : 'Inactive' ?></span>
                            </td>
                            <td>
                                <?php if ($c['state'] === 'imported'): ?>
                                    <a href="<?= url_to('users.show', $c['local_user_id']) ?>" class="imp-badge imp-imported">Imported</a>
                                <?php elseif ($c['state'] === 'blocked'): ?>
                                    <span class="imp-badge imp-blocked">Cannot import</span>
                                <?php else: ?>
                                    <span class="imp-badge imp-ready">Ready</span>
                                <?php endif; ?>
                                <?php foreach ($c['notes'] as $note): ?>
                                    <span class="imp-note"><?= esc($note) ?></span>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="impEmpty" style="display:none;">
                        <td colspan="7" class="text-center" style="padding:40px;">No HRIS users match these filters.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="imp-actionbar">
            <span class="text-sm text-gray-600"><strong id="impCount">0</strong> selected &middot; <span id="impShown">0</span> shown</span>
            <div class="flex flex-wrap items-center gap-3">
                <label for="impRole" class="text-sm font-semibold text-gray-700">Assign role</label>
                <select name="role_id" id="impRole" class="imp-select" required>
                    <?php foreach ($roles as $role): ?>
                        <?php if ($role['role_name'] === 'super_admin') continue; ?>
                        <option value="<?= (int) $role['role_id'] ?>" <?= (int) $role['role_id'] === (int) ($defaultRoleId ?? 0) ? 'selected' : '' ?>>
                            <?= esc(ucwords(str_replace('_', ' ', $role['role_name']))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="imp-btn" id="impSubmit" disabled>Import selected</button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    var rows = Array.prototype.slice.call(document.querySelectorAll('.imp-row'));
    var search = document.getElementById('impSearch');
    var stateSel = document.getElementById('impState');
    var hrisSel = document.getElementById('impHris');
    var all = document.getElementById('impAll');
    var count = document.getElementById('impCount');
    var shown = document.getElementById('impShown');
    var submit = document.getElementById('impSubmit');
    var empty = document.getElementById('impEmpty');
    var role = document.getElementById('impRole');

    function visibleSelectable() {
        return rows.filter(function (r) { return r.style.display !== 'none'; })
            .map(function (r) { return r.querySelector('.imp-check'); })
            .filter(function (c) { return !c.disabled; });
    }

    function refreshCount() {
        var n = document.querySelectorAll('.imp-check:checked').length;
        count.textContent = n;
        submit.disabled = n === 0;
        submit.textContent = n > 0 ? 'Import ' + n + ' user' + (n === 1 ? '' : 's') : 'Import selected';
        var vis = visibleSelectable();
        all.checked = vis.length > 0 && vis.every(function (c) { return c.checked; });
        all.disabled = vis.length === 0;
    }

    function applyFilters() {
        var q = search.value.trim().toLowerCase();
        var st = stateSel.value;
        var hr = hrisSel.value;
        var n = 0;
        rows.forEach(function (r) {
            var ok = (!st || r.dataset.state === st)
                && (!hr || r.dataset.hris === hr)
                && (!q || r.dataset.search.indexOf(q) !== -1);
            r.style.display = ok ? '' : 'none';
            if (ok) n++;
        });
        shown.textContent = n;
        empty.style.display = n === 0 ? '' : 'none';
        refreshCount();
    }

    search.addEventListener('input', applyFilters);
    stateSel.addEventListener('change', applyFilters);
    hrisSel.addEventListener('change', applyFilters);
    document.querySelectorAll('.imp-check').forEach(function (c) { c.addEventListener('change', refreshCount); });

    all.addEventListener('change', function () {
        visibleSelectable().forEach(function (c) { c.checked = all.checked; });
        refreshCount();
    });

    document.getElementById('importForm').addEventListener('submit', function (e) {
        var n = document.querySelectorAll('.imp-check:checked').length;
        var roleName = role.options[role.selectedIndex].text.trim();
        if (!confirm('Import ' + n + ' user(s) as ' + roleName + '?\n\nThey will be activated immediately and can sign in with their HRIS password.')) {
            e.preventDefault();
            return;
        }
        submit.disabled = true;
        submit.textContent = 'Importing...';
    });

    applyFilters();
})();
</script>
<?= $this->endSection() ?>

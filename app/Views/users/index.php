<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $users = $users ?? []; ?>
<?php $filters = $filters ?? []; ?>
<?php $stats = $stats ?? ['total' => 0, 'active' => 0, 'inactive' => 0, 'pending' => 0]; ?>
<?php $currentUserId = session()->get('user_id'); ?>

<style>
    /* Custom Vanilla CSS for precise UI control */
    .filter-container {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        padding: 16px 24px;
        margin-bottom: 24px;
    }

    .filter-row {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }

    .search-wrapper {
        position: relative;
        flex: 1;
        min-width: 300px;
    }

    .search-wrapper svg {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        width: 18px;
        height: 18px;
    }

    .custom-input {
        width: 100%;
        height: 42px;
        padding: 0 12px 0 40px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
        color: #1e293b;
        outline: none;
        transition: all 0.2s;
        background: #ffffff;
    }

    .custom-input:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .custom-select {
        height: 42px;
        padding: 0 36px 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
        color: #1e293b;
        background-color: #ffffff;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 8px center;
        background-size: 16px;
        appearance: none;
        outline: none;
        min-width: 140px;
        cursor: pointer;
    }

    .custom-select:focus {
        border-color: #3b82f6;
    }

    .filter-btn {
        height: 42px;
        padding: 0 24px;
        background: #1e293b;
        color: #ffffff;
        font-weight: 600;
        font-size: 14px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        transition: background 0.2s;
        white-space: nowrap;
    }

    .filter-btn:hover {
        background: #0f172a;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .stat-info p:first-child {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .stat-info p:last-child {
        font-size: 24px;
        font-weight: 900;
        color: #0f172a;
        margin-top: 2px;
    }

    .user-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 9999px;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .status-badge::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        margin-right: 8px;
    }

    .status-active { background: #ecfdf5; color: #065f46; }
    .status-active::before { background: #10b981; }
    
    .status-inactive { background: #fef2f2; color: #991b1b; }
    .status-inactive::before { background: #ef4444; }

    .status-pending { background: #fffbeb; color: #92400e; }
    .status-pending::before { background: #f59e0b; }

    .role-badge {
        padding: 4px 10px;
        background: #f1f5f9;
        color: #475569;
        font-size: 10px;
        font-weight: 700;
        border-radius: 6px;
        text-transform: uppercase;
        border: 1px solid #e2e8f0;
    }

    /* Action Dropdown Styling */
    .action-select-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .quick-select {
        height: 34px;
        padding: 0 28px 0 10px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: #475569;
        background-color: #f8fafc;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 6px center;
        background-size: 12px;
        appearance: none;
        outline: none;
        cursor: pointer;
        transition: all 0.2s;
    }

    .quick-select:hover:not(:disabled) {
        background-color: #ffffff;
        border-color: #94a3b8;
    }

    .quick-select:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .save-action-btn {
        height: 34px;
        padding: 0 16px;
        background: #3b82f6;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 2px 4px rgba(59, 130, 246, 0.2);
    }

    .save-action-btn:hover:not(:disabled) {
        background: #2563eb;
        transform: translateY(-1px);
        box-shadow: 0 4px 6px rgba(59, 130, 246, 0.3);
    }

    .save-action-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        background: #94a3b8;
    }

    /* Alert Styling */
    .alert-box {
        padding: 16px 20px;
        border-radius: 12px;
        margin-bottom: 24px;
        font-size: 14px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .alert-success {
        background: #f0fdf4;
        border: 1px solid #bcf0da;
        color: #166534;
    }

    .alert-warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    /* Update Modal */
    .modal-overlay { position:fixed;inset:0;background:rgba(15,23,42,0.5);backdrop-filter:blur(4px);z-index:1000;display:none;align-items:center;justify-content:center; }
    .modal-overlay.active { display:flex; }
    .modal-card { background:#fff;border-radius:16px;width:100%;max-width:520px;box-shadow:0 25px 50px -12px rgba(0,0,0,0.25);overflow:hidden;animation:modalIn 0.25s ease; }
    @keyframes modalIn { from{opacity:0;transform:scale(0.95) translateY(10px)} to{opacity:1;transform:scale(1) translateY(0)} }
    .modal-header { padding:24px 28px;background:#f8fafc;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between; }
    .modal-header h2 { font-size:18px;font-weight:900;color:#0f172a; }
    .modal-close { width:32px;height:32px;border:none;background:#e2e8f0;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#64748b;transition:all 0.2s; }
    .modal-close:hover { background:#cbd5e1;color:#1e293b; }
    .modal-body { padding:28px; }
    .modal-grid { display:grid;grid-template-columns:1fr 1fr;gap:16px; }
    .modal-group { display:flex;flex-direction:column;gap:6px; }
    .modal-group.full { grid-column:span 2; }
    .modal-label { font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;letter-spacing:0.05em; }
    .modal-input { height:42px;padding:0 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:14px;color:#1e293b;outline:none;transition:all 0.2s;background:#fff; }
    .modal-input:focus { border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,0.1); }
    .modal-select { height:42px;padding:0 32px 0 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:14px;color:#1e293b;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E") no-repeat right 10px center/14px;appearance:none;outline:none;cursor:pointer; }
    .modal-select:focus { border-color:#3b82f6; }
    .modal-actions { display:flex;justify-content:flex-end;gap:12px;margin-top:24px;padding-top:20px;border-top:1px solid #f1f5f9; }
    .modal-btn { height:42px;padding:0 24px;font-size:13px;font-weight:700;border-radius:10px;cursor:pointer;transition:all 0.2s;border:none; }
    .modal-btn-cancel { background:#f1f5f9;color:#64748b; }
    .modal-btn-cancel:hover { background:#e2e8f0;color:#1e293b; }
    .modal-btn-save { background:#2563eb;color:#fff;box-shadow:0 2px 8px rgba(37,99,235,0.25); }
    .modal-btn-save:hover { background:#1d4ed8;transform:translateY(-1px); }
    .update-btn { height:34px;padding:0 16px;background:#3b82f6;color:#fff;font-size:11px;font-weight:700;text-transform:uppercase;border-radius:6px;border:none;cursor:pointer;transition:all 0.2s;box-shadow:0 2px 4px rgba(59,130,246,0.2); }
    .update-btn:hover { background:#2563eb;transform:translateY(-1px); }
    .view-btn { display:inline-flex;align-items:center;height:34px;padding:0 16px;background:#fff;color:#475569;font-size:11px;font-weight:700;text-transform:uppercase;border-radius:6px;border:1px solid #cbd5e1;cursor:pointer;transition:all 0.2s;white-space:nowrap; }
    .view-btn:hover { background:#f8fafc;border-color:#94a3b8;color:#1e293b; }

    /* Dark mode: this page uses its own hand-rolled CSS instead of Tailwind
       utility classes, so the global dark-mode.css overrides (which only
       target Tailwind class names) never match anything here. A few class
       names below (.status-badge, .modal-body) collide with the shared
       modal-system component's dark rules, which force text color via
       !important without touching background — so those need !important
       here too, or the badges/modal end up with light text on a light
       background that dark-mode.css never fixed. */
    .dark .filter-container { border-color: var(--color-border); background: var(--color-bg-secondary); box-shadow: none; }
    .dark .custom-input, .dark .custom-select { border-color: var(--color-border-light); color: var(--color-text) !important; background-color: var(--color-bg-secondary); }
    .dark .filter-btn { background: var(--color-bg-tertiary); color: var(--color-text); border: 1px solid var(--color-border-light); }
    .dark .filter-btn:hover { background: var(--color-border); }
    .dark .stat-card { border-color: var(--color-border); background: var(--color-bg-secondary); }
    .dark .stat-info p:first-child { color: var(--color-text-muted); }
    .dark .stat-info p:last-child { color: var(--color-text); }
    .dark .user-table-card { border-color: var(--color-border); background: var(--color-bg-secondary); }
    .dark .status-active { background: rgba(34, 197, 94, 0.2); color: #86efac !important; }
    .dark .status-inactive { background: rgba(220, 38, 38, 0.2); color: #fca5a5 !important; }
    .dark .status-pending { background: rgba(245, 158, 11, 0.2); color: #fcd34d !important; }
    .dark .role-badge { background: var(--color-bg-tertiary); color: var(--color-text-secondary) !important; border-color: var(--color-border); }
    .dark .quick-select { border-color: var(--color-border-light); color: var(--color-text-secondary); background-color: var(--color-bg-tertiary); }
    .dark .quick-select:hover:not(:disabled) { background-color: var(--color-bg-secondary); border-color: var(--color-border-light); }
    .dark .alert-success { background: rgba(34, 197, 94, 0.15); border-color: rgba(34, 197, 94, 0.4); color: #86efac; }
    .dark .alert-warning { background: rgba(245, 158, 11, 0.15); border-color: rgba(245, 158, 11, 0.4); color: #fcd34d; }
    .dark .modal-card { background: var(--color-bg-secondary); }
    .dark .modal-header { background: var(--color-bg-tertiary); border-color: var(--color-border); }
    .dark .modal-header h2 { color: var(--color-text) !important; }
    .dark .modal-close { background: var(--color-border-light); color: var(--color-text-secondary); }
    .dark .modal-close:hover { background: var(--color-border); color: var(--color-text); }
    .dark .modal-label { color: var(--color-text-muted) !important; }
    .dark .modal-input, .dark .modal-select { border-color: var(--color-border-light); color: var(--color-text) !important; background-color: var(--color-bg-secondary); }
    .dark .modal-actions { border-color: var(--color-border); }
    .dark .view-btn { background: var(--color-bg-tertiary); border-color: var(--color-border-light); color: var(--color-text-secondary) !important; }
    .dark .view-btn:hover { background: var(--color-border); color: var(--color-text) !important; }
    .dark .modal-btn-cancel { background: var(--color-bg-tertiary); color: var(--color-text-secondary) !important; }
    .dark .modal-btn-cancel:hover { background: var(--color-border); color: var(--color-text) !important; }
</style>

<div class="max-w-8xl mx-auto px-4 py-6 sm:px-6 lg:px-8">
    <!-- Flash Messages -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert-box alert-success">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <?= session()->getFlashdata('success') ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('warning')): ?>
        <div class="alert-box alert-warning">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <?= session()->getFlashdata('warning') ?>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-900 tracking-tight">User Management</h1>
            <p class="text-base text-gray-500 mt-1">Manage system access, monitor account status, and control security blocks.</p>
        </div>
        <div class="flex flex-wrap gap-3">
        <a href="<?= url_to('users.import') ?>" class="inline-flex items-center px-6 py-3 bg-white hover:bg-gray-50 text-gray-700 text-sm font-bold rounded-xl border border-gray-300 transition-all">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
            Import from HRIS
        </a>
        <a href="<?= url_to('users.create') ?>" class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-blue-100 transition-all transform hover:-translate-y-0.5">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            Add New User
        </a>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="filter-container">
        <form method="GET" action="<?= url_to('users.index') ?>">
            <div class="filter-row">
                <div class="search-wrapper">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Search by name, email, or role..." class="custom-input">
                </div>
                
                <select name="status" class="custom-select">
                    <option value="">All Statuses</option>
                    <option value="Active" <?= ($filters['status'] ?? '') === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= ($filters['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    <option value="Pending" <?= ($filters['status'] ?? '') === 'Pending' ? 'selected' : '' ?>>Pending</option>
                </select>

                <select name="limit" class="custom-select" style="min-width: 80px;">
                    <option value="25" <?= ($filters['limit'] ?? '25') === '25' ? 'selected' : '' ?>>25</option>
                    <option value="50" <?= ($filters['limit'] ?? '') === '50' ? 'selected' : '' ?>>50</option>
                    <option value="100" <?= ($filters['limit'] ?? '') === '100' ? 'selected' : '' ?>>100</option>
                    <option value="all" <?= ($filters['limit'] ?? '') === 'all' ? 'selected' : '' ?>>All</option>
                </select>

                <button type="submit" class="filter-btn">Apply Filter</button>
            </div>
        </form>
    </div>

    <!-- Stats Section -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon bg-blue-50 text-blue-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            </div>
            <div class="stat-info">
                <p>Total Users</p>
                <p><?= (int) $stats['total'] ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-emerald-50 text-emerald-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div class="stat-info">
                <p>Active</p>
                <p><?= (int) $stats['active'] ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-amber-50 text-amber-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div class="stat-info">
                <p>Pending</p>
                <p><?= (int) $stats['pending'] ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon bg-rose-50 text-rose-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
            </div>
            <div class="stat-info">
                <p>Inactive</p>
                <p><?= (int) $stats['inactive'] ?></p>
            </div>
        </div>
    </div>

    <!-- Table Section -->
    <div class="user-table-card">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-500 uppercase tracking-widest">ID</th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-500 uppercase tracking-widest">User</th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-500 uppercase tracking-widest">Email</th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-500 uppercase tracking-widest">Role</th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-500 uppercase tracking-widest">Status</th>
                        <th class="px-6 py-4 text-left text-[11px] font-bold text-gray-500 uppercase tracking-widest">Activity</th>
                        <th class="px-6 py-4 text-right text-[11px] font-bold text-gray-500 uppercase tracking-widest">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500 text-sm font-medium">No users found match your criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <?php
                                $fullName = trim((string) (($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')));
                                $displayName = $fullName !== '' ? $fullName : ($user['username'] ?? '-');
                                $status = trim((string) ($user['status'] ?? 'Active')) ?: 'Active';
                                $initials = strtoupper(substr($user['username'] ?? 'U', 0, 1));
                                $isSelf = ($currentUserId == $user['user_id']);
                                
                                $statusClass = 'status-active';
                                if ($status === 'Inactive') $statusClass = 'status-inactive';
                                if ($status === 'Pending') $statusClass = 'status-pending';
                            ?>
                            <tr class="hover:bg-gray-50/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-xs font-bold text-gray-400">#<?= esc($user['user_id']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xs font-black"><?= $initials ?></div>
                                        <div class="text-sm font-bold text-gray-900"><?= esc($displayName) ?> <?= $isSelf ? '<span class="text-[10px] text-blue-500 font-bold ml-1">(You)</span>' : '' ?></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?= esc($user['email'] ?? '') ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="role-badge"><?= esc($user['role_name'] ?? ($user['role'] ?? 'USER')) ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="status-badge <?= $statusClass ?>">
                                        <?= esc($status) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-[11px] text-gray-500">
                                    Joined: <?= !empty($user['created_at']) ? esc(date('M d, Y', strtotime($user['created_at']))) : '--' ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="<?= url_to('users.show', $user['user_id']) ?>" class="view-btn" title="View details and recent activity">
                                            View
                                        </a>
                                        <button type="button" class="update-btn" onclick="openUpdateModal(<?= esc($user['user_id']) ?>, '<?= esc($user['first_name'] ?? '', 'js') ?>', '<?= esc($user['last_name'] ?? '', 'js') ?>', '<?= esc($user['email'] ?? '', 'js') ?>', '<?= esc($status, 'js') ?>')" <?= $isSelf ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
                                            Update
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Update User Modal -->
<div class="modal-overlay" id="updateModal">
    <div class="modal-card">
        <div class="modal-header">
            <h2>Update User Information</h2>
            <button class="modal-close" onclick="closeUpdateModal()">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <form id="updateUserForm" method="POST">
                <?= csrf_field() ?>
                <div class="modal-grid">
                    <div class="modal-group">
                        <label class="modal-label">First Name</label>
                        <input type="text" name="first_name" id="modal_first_name" class="modal-input" placeholder="First name">
                    </div>
                    <div class="modal-group">
                        <label class="modal-label">Last Name</label>
                        <input type="text" name="last_name" id="modal_last_name" class="modal-input" placeholder="Last name">
                    </div>
                    <div class="modal-group full">
                        <label class="modal-label">Email Address</label>
                        <input type="email" name="email" id="modal_email" class="modal-input" placeholder="user@example.com" required>
                    </div>
                    <div class="modal-group full">
                        <label class="modal-label">Account Status</label>
                        <select name="status" id="modal_status" class="modal-select">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="modal-btn modal-btn-cancel" onclick="closeUpdateModal()">Cancel</button>
                    <button type="submit" class="modal-btn modal-btn-save">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openUpdateModal(userId, firstName, lastName, email, status) {
    document.getElementById('updateUserForm').action = <?= json_encode(rtrim(base_url('users'), '/') . '/') ?> + userId + '/update-info';
    document.getElementById('modal_first_name').value = firstName;
    document.getElementById('modal_last_name').value = lastName;
    document.getElementById('modal_email').value = email;
    document.getElementById('modal_status').value = status;
    document.getElementById('updateModal').classList.add('active');
}
function closeUpdateModal() {
    document.getElementById('updateModal').classList.remove('active');
}
document.getElementById('updateModal').addEventListener('click', function(e) {
    if (e.target === this) closeUpdateModal();
});
</script>
<?= $this->endSection() ?>
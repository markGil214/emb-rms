<style>
    .cat-wrap { max-width: 1200px; margin: 0 auto; padding: 24px 16px; }
    .cat-head { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; justify-content:space-between; margin-bottom:20px; }
    .cat-title { font-size:28px; font-weight:900; color:#0f172a; letter-spacing:-0.01em; }
    .cat-sub { font-size:14px; color:#64748b; margin-top:4px; max-width:65ch; }
    .cat-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; }
    .cat-filters { display:flex; flex-wrap:wrap; gap:10px; padding:14px 16px; margin-bottom:16px; align-items:center; }
    .cat-input, .cat-select { height:40px; border:1px solid #cbd5e1; border-radius:8px; font-size:14px; color:#1e293b; background:#fff; padding:0 12px; outline:none; }
    .cat-input { flex:1; min-width:220px; }
    .cat-input:focus, .cat-select:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.12); }
    .cat-check { display:inline-flex; align-items:center; gap:6px; font-size:13px; color:#334155; cursor:pointer; }
    .cat-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; height:40px; padding:0 16px; border-radius:8px; font-size:14px; font-weight:700; border:1px solid transparent; cursor:pointer; text-decoration:none; white-space:nowrap; }
    .cat-btn-primary { background:#2563eb; color:#fff; }
    .cat-btn-primary:hover { background:#1d4ed8; }
    .cat-btn-dark { background:#1e293b; color:#fff; }
    .cat-btn-dark:hover { background:#0f172a; }
    .cat-btn-ghost { background:#fff; color:#334155; border-color:#cbd5e1; }
    .cat-btn-ghost:hover { background:#f8fafc; }
    .cat-btn[aria-disabled="true"] { background:#f1f5f9; color:#94a3b8; border-color:#e2e8f0; cursor:not-allowed; pointer-events:none; }
    .cat-btn-sm { height:32px; padding:0 12px; font-size:12px; }
    .cat-meta { font-size:12px; color:#64748b; }
    .cat-list { display:flex; flex-direction:column; }
    .cat-row { display:grid; grid-template-columns: minmax(0,1fr) auto; gap:16px; align-items:center; padding:16px; border-top:1px solid #f1f5f9; }
    .cat-row:first-child { border-top:none; }
    .cat-row a.cat-name { font-size:15px; font-weight:700; color:#0f172a; text-decoration:none; }
    .cat-row a.cat-name:hover { color:#2563eb; text-decoration:underline; }
    .cat-code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size:12px; color:#475569; }
    .cat-tags { display:flex; flex-wrap:wrap; gap:6px; margin-top:6px; }
    .cat-badge { display:inline-flex; align-items:center; padding:2px 9px; border-radius:9999px; font-size:11px; font-weight:700; white-space:nowrap; }
    .cat-b-avail { background:#ecfdf5; color:#065f46; }
    .cat-b-out   { background:#fef3c7; color:#92400e; }
    .cat-b-muted { background:#f1f5f9; color:#475569; }
    .cat-b-info  { background:#eff6ff; color:#1e40af; }
    .cat-actions { display:flex; flex-wrap:wrap; gap:8px; justify-content:flex-end; }
    .cat-empty { padding:48px 16px; text-align:center; color:#64748b; font-size:14px; }
    .cat-pager { padding:12px 16px; border-top:1px solid #f1f5f9; }
    .cat-dl { display:grid; grid-template-columns: 160px minmax(0,1fr); gap:10px 16px; padding:20px; font-size:14px; }
    .cat-dl dt { color:#64748b; font-weight:600; }
    .cat-dl dd { color:#0f172a; margin:0; overflow-wrap:anywhere; }
    .cat-section-title { font-size:13px; font-weight:800; color:#475569; text-transform:uppercase; letter-spacing:0.06em; padding:16px 20px 0; }
    .cat-files { list-style:none; margin:0; padding:8px 20px 16px; }
    .cat-files li { display:flex; justify-content:space-between; gap:12px; padding:10px 0; border-top:1px solid #f1f5f9; font-size:14px; color:#334155; }
    .cat-files li:first-child { border-top:none; }
    .cat-note { font-size:13px; color:#475569; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; }
    .cat-alert { padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:14px; font-weight:600; }
    .cat-alert-ok { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; }
    .cat-alert-err { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; }
    .cat-grid2 { display:grid; grid-template-columns: minmax(0,2fr) minmax(0,1fr); gap:16px; align-items:start; }
    .cat-reqbox { padding:20px; display:flex; flex-direction:column; gap:14px; }
    .cat-reqopt h3 { font-size:15px; font-weight:800; color:#0f172a; margin:0 0 4px; }
    .cat-reqopt p { font-size:13px; color:#64748b; margin:0 0 10px; }
    .cat-reqopt + .cat-reqopt { border-top:1px solid #f1f5f9; padding-top:14px; }
    .cat-b-ok  { background:#ecfdf5; color:#065f46; }
    .cat-b-bad { background:#fef2f2; color:#991b1b; }
    .cat-tabs { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:12px; }
    .cat-tab { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 14px; border-radius:9999px; font-size:13px; font-weight:700; color:#475569; background:#fff; border:1px solid #e2e8f0; text-decoration:none; }
    .cat-tab:hover { background:#f8fafc; }
    .cat-tab[aria-current="page"] { background:#1e293b; color:#fff; border-color:#1e293b; }
    .cat-tab-n { font-size:11px; padding:0 7px; border-radius:9999px; background:rgba(100,116,139,0.15); }
    .cat-textarea { width:100%; min-height:110px; border:1px solid #cbd5e1; border-radius:8px; font-size:14px; color:#1e293b; background:#fff; padding:10px 12px; outline:none; resize:vertical; }
    .cat-textarea:focus { border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.12); }
    .cat-label { display:block; font-size:13px; font-weight:700; color:#334155; margin-bottom:6px; }
    .cat-form { padding:20px; display:flex; flex-direction:column; gap:18px; }
    .cat-pick li { align-items:center; }
    .cat-pick label { display:flex; align-items:center; gap:10px; cursor:pointer; min-width:0; }

    @media (max-width: 760px) {
        .cat-row { grid-template-columns: minmax(0,1fr); }
        .cat-actions { justify-content:flex-start; }
        .cat-grid2 { grid-template-columns: minmax(0,1fr); }
        .cat-dl { grid-template-columns: minmax(0,1fr); gap:2px 0; }
        .cat-dl dd { margin-bottom:10px; }
    }

    .dark .cat-title { color:var(--color-text); }
    .dark .cat-sub, .dark .cat-meta, .dark .cat-dl dt, .dark .cat-empty { color:var(--color-text-muted); }
    .dark .cat-card { background:var(--color-bg-secondary); border-color:var(--color-border); }
    .dark .cat-input, .dark .cat-select { background:var(--color-bg-secondary); border-color:var(--color-border-light); color:var(--color-text) !important; }
    .dark .cat-check, .dark .cat-files li, .dark .cat-code { color:var(--color-text-secondary); }
    .dark .cat-row, .dark .cat-pager, .dark .cat-files li, .dark .cat-reqopt + .cat-reqopt { border-color:var(--color-border); }
    .dark .cat-row a.cat-name, .dark .cat-dl dd, .dark .cat-reqopt h3 { color:var(--color-text); }
    .dark .cat-reqopt p, .dark .cat-section-title { color:var(--color-text-muted); }
    .dark .cat-btn-ghost { background:var(--color-bg-tertiary); color:var(--color-text-secondary); border-color:var(--color-border-light); }
    .dark .cat-btn[aria-disabled="true"] { background:var(--color-bg-tertiary); color:var(--color-text-muted); border-color:var(--color-border); }
    .dark .cat-note { background:var(--color-bg-tertiary); border-color:var(--color-border); color:var(--color-text-secondary); }
    .dark .cat-b-avail { background:rgba(34,197,94,0.2); color:#86efac !important; }
    .dark .cat-b-out   { background:rgba(245,158,11,0.2); color:#fcd34d !important; }
    .dark .cat-b-muted { background:var(--color-bg-tertiary); color:var(--color-text-secondary) !important; }
    .dark .cat-b-info  { background:rgba(59,130,246,0.2); color:#93c5fd !important; }
    .dark .cat-b-ok  { background:rgba(34,197,94,0.2); color:#86efac !important; }
    .dark .cat-b-bad { background:rgba(220,38,38,0.2); color:#fca5a5 !important; }
    .dark .cat-tab { background:var(--color-bg-secondary); border-color:var(--color-border); color:var(--color-text-secondary); }
    .dark .cat-tab[aria-current="page"] { background:var(--color-bg-tertiary); color:var(--color-text); }
    .dark .cat-textarea { background:var(--color-bg-secondary); border-color:var(--color-border-light); color:var(--color-text) !important; }
    .dark .cat-label { color:var(--color-text-secondary); }
    .dark .cat-alert-ok { background:rgba(34,197,94,0.15); border-color:rgba(34,197,94,0.4); color:#86efac; }
    .dark .cat-alert-err { background:rgba(220,38,38,0.15); border-color:rgba(220,38,38,0.4); color:#fca5a5; }
</style>

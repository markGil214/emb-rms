<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<style>
    .dv-wrap { max-width: 1100px; margin: 0 auto; padding: 20px 16px 48px; }
    .dv-bar { display:flex; flex-wrap:wrap; gap:10px 16px; align-items:center; justify-content:space-between; margin-bottom:14px; }
    .dv-title { font-size:18px; font-weight:800; color:#0f172a; overflow-wrap:anywhere; }
    .dv-meta { font-size:13px; color:#64748b; }
    .dv-note { font-size:12px; color:#475569; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:8px 12px; }
    .dv-back { font-size:13px; font-weight:600; color:#2563eb; text-decoration:none; }
    .dv-back:hover { text-decoration:underline; }
    .dv-pages { display:flex; flex-direction:column; align-items:center; gap:16px; }
    .dv-pages canvas { max-width:100%; height:auto; background:#fff; box-shadow:0 1px 3px rgba(15,23,42,0.15); border-radius:4px;
                       -webkit-user-select:none; user-select:none; -webkit-touch-callout:none; }
    .dv-status { padding:48px 16px; text-align:center; color:#64748b; font-size:14px; }
    .dv-status.is-error { color:#991b1b; }
    .dark .dv-title { color:var(--color-text); }
    .dark .dv-meta, .dark .dv-status { color:var(--color-text-muted); }
    .dark .dv-note { background:var(--color-bg-tertiary); border-color:var(--color-border); color:var(--color-text-secondary); }
    @media print { body * { visibility:hidden !important; } }
</style>

<div class="dv-wrap">
    <div class="dv-bar">
        <div style="min-width:0;">
            <a href="<?= url_to('borrows.show', $borrow['transaction_id']) ?>" class="dv-back">&larr; Back to request #<?= (int) $borrow['transaction_id'] ?></a>
            <div class="dv-title"><?= esc($file['file_name']) ?></div>
            <div class="dv-meta">
                <?= esc(($folder['file_code'] ?? '') . ' · ' . ($folder['company_name'] ?? '')) ?>
                · Access until <?= esc(date('M d, Y', strtotime($borrow['expected_return_date']))) ?>
            </div>
        </div>
        <div class="dv-note" role="note">View-only. Every page is watermarked with your name, and this view is logged.</div>
    </div>

    <div id="dvPages" class="dv-pages" aria-live="polite">
        <div class="dv-status" id="dvStatus">Loading document…</div>
    </div>
</div>

<?php if ($kind === 'pdf'): ?>
<script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"></script>
<?php endif; ?>
<script>
(function () {
    var kind = <?= json_encode($kind) ?>;
    var src = <?= json_encode($streamUrl) ?>;
    var mark = <?= json_encode($watermark) ?>;
    var pages = document.getElementById('dvPages');
    var status = document.getElementById('dvStatus');

    function fail(msg) {
        status.textContent = msg;
        status.classList.add('is-error');
    }

    // Diagonal, repeated watermark drawn into the page pixels, so it is
    // part of anything captured from the screen.
    function watermark(canvas) {
        var ctx = canvas.getContext('2d');
        var w = canvas.width, h = canvas.height;
        var size = Math.max(14, Math.round(w / 38));
        ctx.save();
        ctx.translate(w / 2, h / 2);
        ctx.rotate(-Math.PI / 6);
        ctx.font = '600 ' + size + 'px system-ui, -apple-system, "Segoe UI", sans-serif';
        ctx.fillStyle = 'rgba(185, 28, 28, 0.16)';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        var stepY = size * 6, stepX = ctx.measureText(mark).width + size * 4;
        var reach = Math.sqrt(w * w + h * h);
        for (var y = -reach; y < reach; y += stepY) {
            var offset = (Math.round(y / stepY) % 2) * (stepX / 2);
            for (var x = -reach; x < reach; x += stepX) {
                ctx.fillText(mark, x + offset, y);
            }
        }
        ctx.restore();
    }

    function addCanvas(width, height, label) {
        var c = document.createElement('canvas');
        c.width = width;
        c.height = height;
        c.setAttribute('role', 'img');
        c.setAttribute('aria-label', label);
        c.addEventListener('contextmenu', function (e) { e.preventDefault(); });
        pages.appendChild(c);
        return c;
    }

    function targetWidth() {
        return Math.min(pages.clientWidth || 900, 1000) * (window.devicePixelRatio || 1);
    }

    function renderPdf() {
        if (!window.pdfjsLib) {
            fail('The document viewer could not load. Check your internet connection and reload the page.');
            return;
        }
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
        pdfjsLib.getDocument({ url: src, withCredentials: true }).promise.then(function (pdf) {
            status.remove();
            var chain = Promise.resolve();
            for (var n = 1; n <= pdf.numPages; n++) {
                (function (num) {
                    chain = chain.then(function () { return pdf.getPage(num); }).then(function (page) {
                        var base = page.getViewport({ scale: 1 });
                        var viewport = page.getViewport({ scale: targetWidth() / base.width });
                        var canvas = addCanvas(Math.floor(viewport.width), Math.floor(viewport.height), 'Page ' + num + ' of ' + pdf.numPages);
                        return page.render({ canvasContext: canvas.getContext('2d'), viewport: viewport }).promise
                            .then(function () { watermark(canvas); });
                    });
                })(n);
            }
            return chain;
        }).catch(function () {
            fail('This document could not be opened. Your access may have ended, or the file is missing. Go back and try again.');
        });
    }

    function renderImage() {
        fetch(src, { credentials: 'same-origin' }).then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.blob();
        }).then(function (blob) {
            return createImageBitmap(blob);
        }).then(function (bmp) {
            status.remove();
            var scale = Math.min(1, targetWidth() / bmp.width);
            var canvas = addCanvas(Math.floor(bmp.width * scale), Math.floor(bmp.height * scale), <?= json_encode($file['file_name']) ?>);
            canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
            watermark(canvas);
        }).catch(function () {
            fail('This image could not be opened. Your access may have ended, or the file is missing.');
        });
    }

    if (kind === 'pdf') {
        renderPdf();
    } else if (kind === 'image') {
        renderImage();
    } else {
        fail('This file type can’t be shown in the viewer. Ask the records office for the physical folder.');
    }
})();
</script>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="max-w-8xl mx-auto">
    <div class="bg-white rounded-lg shadow-md">
        <div class="px-6 py-4 border-b border-gray-200">
            <h1 class="text-2xl font-bold text-gray-900"><?= $title ?></h1>
        </div>
        
        <div class="p-6">
            <?php if (session()->has('errors')): ?>
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                    <strong>Validation Errors:</strong>
                    <ul class="mt-2 list-disc list-inside">
                        <?php foreach (session('errors') as $error): ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= base_url('borrows') ?>" class="space-y-6" data-confirm-message="Submit this borrow request?">
                <?= csrf_field() ?>

                <div>
                    <label for="borrower_name" class="block text-sm font-medium text-gray-700">Borrower Name</label>
                    <input type="text" name="borrower_name" id="borrower_name"
                           value="<?= esc($borrower['lockName'] ? $borrower['name'] : (old('borrower_name') ?? $borrower['name'])) ?>"
                           placeholder="Enter borrower's name" required
                           <?= $borrower['lockName'] ? 'readonly aria-readonly="true"' : '' ?>
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm <?= $borrower['lockName'] ? 'bg-gray-100 text-gray-600 cursor-not-allowed' : '' ?>">
                    <?php if ($borrower['lockName']): ?>
                        <p class="mt-1 text-xs text-gray-500">Requests are made under your own account.</p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="borrower_email" class="block text-sm font-medium text-gray-700">Borrower Email</label>
                    <input type="email" name="borrower_email" id="borrower_email" 
                           value="<?= esc($borrower['lockEmail'] ? $borrower['email'] : (old('borrower_email') ?? $borrower['email'])) ?>"
                           placeholder="Enter borrower's email address" required
                           <?= $borrower['lockEmail'] ? 'readonly aria-readonly="true"' : '' ?>
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm <?= $borrower['lockEmail'] ? 'bg-gray-100 text-gray-600 cursor-not-allowed' : '' ?>">
                </div>

                <fieldset>
                    <legend class="block text-sm font-medium text-gray-700">What do you need?</legend>
                    <div class="mt-2" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;">
                        <label style="display:flex;gap:10px;align-items:flex-start;padding:12px;border:1px solid #d1d5db;border-radius:8px;cursor:pointer;">
                            <input type="radio" name="access_type" value="physical" <?= ($accessType ?? 'physical') === 'physical' ? 'checked' : '' ?> style="margin-top:3px;">
                            <span><span class="text-sm font-medium text-gray-900">Physical folder</span><br>
                            <span class="text-xs text-gray-500">Borrow the original folder. It must be returned.</span></span>
                        </label>
                        <label style="display:flex;gap:10px;align-items:flex-start;padding:12px;border:1px solid #d1d5db;border-radius:8px;cursor:pointer;">
                            <input type="radio" name="access_type" value="digital" <?= ($accessType ?? '') === 'digital' ? 'checked' : '' ?> style="margin-top:3px;">
                            <span><span class="text-sm font-medium text-gray-900">Digital access</span><br>
                            <span class="text-xs text-gray-500">View the scanned files online until the end date.</span></span>
                        </label>
                    </div>
                </fieldset>

                <div>
                    <label for="folderSearch" class="block text-sm font-medium text-gray-700">Select Folder</label>
                    <div class="mt-1 relative">
                        <input type="text" id="folderSearch" 
                               class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
                               placeholder="Search by file code or company name..." autocomplete="off">
                        <div id="searchResults" class="absolute z-10 w-full bg-white border border-gray-300 rounded-lg mt-1 max-h-60 overflow-y-auto hidden shadow-lg"></div>
                    </div>
                    
                    <div id="selectedFolder" class="hidden mt-3 bg-gray-50 border border-gray-200 rounded-lg p-3">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <span class="text-xs font-medium text-gray-500">Selected Folder:</span>
                                <p id="selectedFolderInfo" class="text-sm font-medium text-gray-900"></p>
                            </div>
                            <button type="button" onclick="clearFolderSelection()" 
                                    class="ml-3 text-sm text-red-600 hover:text-red-800 font-medium">
                                Clear
                            </button>
                        </div>
                    </div>
                    <input type="hidden" name="folder_id" id="folder_id">
                </div>

                <div>
                    <label for="expected_return_days" id="periodLabel" class="block text-sm font-medium text-gray-700">Expected Return Period</label>
                    <select id="expected_return_days" required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        <option value="7">7 days</option>
                        <option value="15">15 days</option>
                        <option value="30">30 days</option>
                    </select>
                    <p id="expectedReturnPreview" class="mt-2 text-sm text-gray-600"></p>
                    <input type="hidden" name="expected_return_date" id="expected_return_date" value="<?= esc(old('expected_return_date')) ?>">
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700">Notes / Purpose <span class="text-red-500">*</span></label>
                    <textarea name="notes" id="notes" rows="4"
                              maxlength="1000" required
                              placeholder="Add the purpose or context for this borrow request..."
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"><?= esc(old('notes')) ?></textarea>
                </div>

                <div class="flex space-x-4">
                    <button type="submit" 
                            class="inline-flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Request Borrow
                    </button>
                    <a href="<?= base_url('borrows') ?>"
                       class="inline-flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const folders = <?= json_encode($folders ?? []) ?>;

    function formatDateYmd(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function updateExpectedReturnDate() {
        const daysSelect = document.getElementById('expected_return_days');
        const hiddenDateInput = document.getElementById('expected_return_date');
        const preview = document.getElementById('expectedReturnPreview');
        const selectedDays = parseInt(daysSelect.value, 10);
        const target = new Date();
        target.setDate(target.getDate() + selectedDays);
        hiddenDateInput.value = formatDateYmd(target);
        preview.textContent = (currentAccessType() === 'digital' ? 'Access ends: ' : 'Return date: ') + target.toLocaleDateString();
    }

    function currentAccessType() {
        const checked = document.querySelector('input[name="access_type"]:checked');
        return checked ? checked.value : 'physical';
    }

    // Physical needs the folder on the shelf; digital needs scanned files.
    function folderEligibility(f) {
        if (currentAccessType() === 'digital') {
            return f.digital_ok ? null : (f.file_count > 0 ? 'Not available' : 'No scanned files');
        }
        return f.status === 'Available' ? null : f.status;
    }

    function setInitialExpectedReturnDate() {
        const daysSelect = document.getElementById('expected_return_days');
        const hiddenDateInput = document.getElementById('expected_return_date');
        const oldDateValue = hiddenDateInput.value;
        if (oldDateValue) {
            const today = new Date();
            const oldDate = new Date(`${oldDateValue}T00:00:00`);
            const diffMs = oldDate.getTime() - new Date(today.getFullYear(), today.getMonth(), today.getDate()).getTime();
            const diffDays = Math.round(diffMs / (1000 * 60 * 60 * 24));
            if ([7, 15, 30].includes(diffDays)) {
                daysSelect.value = String(diffDays);
            }
        }
        updateExpectedReturnDate();
    }

    document.getElementById('expected_return_days').addEventListener('change', updateExpectedReturnDate);
    setInitialExpectedReturnDate();

    document.getElementById('folderSearch').addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase();
        const results = document.getElementById('searchResults');

        if (query.length === 0) {
            results.classList.add('hidden');
            return;
        }

        const filtered = folders.filter(f =>
            (f.file_code || '').toLowerCase().includes(query) ||
            (f.company_name || '').toLowerCase().includes(query)
        );

        if (filtered.length === 0) {
            results.innerHTML = '<div class="p-3 text-gray-500 text-sm">No folders found</div>';
            results.classList.remove('hidden');
            return;
        }

        // Built with DOM nodes, not HTML strings, so folder names can't
        // inject markup or script.
        results.replaceChildren();
        filtered.forEach(f => {
            const blocked = folderEligibility(f);
            const row = document.createElement('div');
            row.className = 'p-3 border-b border-gray-200 last:border-b-0 ' + (blocked ? '' : 'hover:bg-blue-50 cursor-pointer');
            if (blocked) {
                row.style.background = '#f9fafb';
                row.style.cursor = 'not-allowed';
                row.title = 'Not available for this request type: ' + blocked;
            } else {
                row.addEventListener('click', () => selectFolder(f));
            }

            const title = document.createElement('div');
            title.className = 'font-medium flex items-center' + (blocked ? '' : ' text-gray-900');
            if (blocked) title.style.color = '#9ca3af';
            title.textContent = f.file_code || '—';
            if (blocked) {
                const badge = document.createElement('span');
                badge.style.cssText = 'font-size:10px;padding:1px 8px;border-radius:999px;background:#fef3c7;color:#92400e;font-weight:700;margin-left:8px;';
                badge.textContent = blocked;
                title.appendChild(badge);
            }

            const sub = document.createElement('div');
            sub.className = 'text-sm' + (blocked ? '' : ' text-gray-600');
            if (blocked) sub.style.color = '#9ca3af';
            sub.textContent = f.company_name + (f.file_count > 0 ? ` · ${f.file_count} scanned file${f.file_count === 1 ? '' : 's'}` : '');

            row.append(title, sub);
            results.appendChild(row);
        });

        results.classList.remove('hidden');
    });

    function selectFolder(f) {
        document.getElementById('folder_id').value = f.folder_id;
        document.getElementById('selectedFolderInfo').textContent = `${f.file_code || '—'} - ${f.company_name}`;
        document.getElementById('selectedFolder').classList.remove('hidden');
        document.getElementById('searchResults').classList.add('hidden');
        document.getElementById('folderSearch').value = '';
    }

    function onAccessTypeChange() {
        const digital = currentAccessType() === 'digital';
        document.getElementById('periodLabel').textContent = digital ? 'Access Period' : 'Expected Return Period';
        updateExpectedReturnDate();

        // Drop a selection that doesn't fit the new type.
        const selectedId = parseInt(document.getElementById('folder_id').value, 10);
        const selected = folders.find(f => parseInt(f.folder_id, 10) === selectedId);
        if (selected && folderEligibility(selected)) {
            clearFolderSelection();
        }
    }

    document.querySelectorAll('input[name="access_type"]').forEach(r => r.addEventListener('change', onAccessTypeChange));

    const preselect = <?= json_encode($preselect ?? null) ?>;
    if (preselect && !folderEligibility(preselect)) {
        selectFolder(preselect);
    }
    onAccessTypeChange();

    function clearFolderSelection() {
        document.getElementById('folder_id').value = '';
        document.getElementById('selectedFolder').classList.add('hidden');
        document.getElementById('folderSearch').value = '';
        document.getElementById('folderSearch').focus();
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#folderSearch') && !e.target.closest('#searchResults')) {
            document.getElementById('searchResults').classList.add('hidden');
        }
    });
</script>

<?= $this->endSection() ?>

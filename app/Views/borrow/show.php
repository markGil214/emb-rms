<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$isDigital = ($borrow['access_type'] ?? 'physical') === 'digital';
$files = $files ?? [];
$canOpenFiles = $canOpenFiles ?? false;
helper('number');
?>
<div class="max-w-8xl mx-auto">
    <div class="bg-white rounded-lg shadow-md">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex justify-between items-center">
               
                <a href="<?= base_url('borrows') ?>"
                   class="inline-flex items-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    ← Back to List
                </a>
            </div>
        </div>
        
        <div class="p-6">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    <strong>Success:</strong> <?= esc(session()->getFlashdata('success')) ?>
                </div>
            <?php endif; ?>
            
            <?php if (session()->getFlashdata('error')): ?>
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                    <strong>Error:</strong> <?= esc(session()->getFlashdata('error')) ?>
                </div>
            <?php endif; ?>

            <div class="mb-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Borrow Details</h2>
                
                <div class="bg-gray-50 rounded-lg overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-medium text-gray-500 w-1/3">Transaction ID</th>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= esc($borrow['transaction_id']) ?></td>
                            </tr>
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-medium text-gray-500">Request Type</th>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= $isDigital ? 'Digital access' : 'Physical folder' ?></td>
                            </tr>
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-medium text-gray-500">Folder</th>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <strong><?= esc($folder['file_code'] ?? '') ?></strong> - <?= esc($folder['company_name'] ?? '') ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-medium text-gray-500">Borrower</th>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= esc($borrow['borrower_name'] ?? 'N/A') ?></td>
                            </tr>
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-medium text-gray-500"><?= $isDigital ? 'Access Granted' : 'Borrowed Date' ?></th>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= date('M d, Y g:i A', strtotime($borrow['borrowed_at'] ?? now())) ?></td>
                            </tr>
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-medium text-gray-500"><?= $isDigital ? 'Access Ends' : 'Expected Return' ?></th>
                                <td class="px-6 py-4 text-sm text-gray-900"><?= date('M d, Y', strtotime($borrow['expected_return_date'])) ?></td>
                            </tr>
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-medium text-gray-500">Actual Return</th>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <?php if ($borrow['actual_return_date']): ?>
                                        <?= date('M d, Y g:i A', strtotime($borrow['actual_return_date'])) ?>
                                    <?php else: ?>
                                        <span class="text-gray-500">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-medium text-gray-500">Status</th>
                                <td class="px-6 py-4 text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?= $borrow['status'] === 'Pending' ? 'bg-yellow-100 text-yellow-800' : 
                                           ($borrow['status'] === 'Borrowed' ? 'bg-blue-100 text-blue-800' : 
                                           ($borrow['status'] === 'Overdue' ? 'bg-red-100 text-red-800' :
                                           ($borrow['status'] === 'Expired' ? 'bg-gray-100 text-gray-800' :
                                           ($borrow['status'] === 'Declined' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800')))) ?>">
                                        <?= esc($isDigital && $borrow['status'] === 'Borrowed' ? 'Access active' : ($isDigital && $borrow['status'] === 'Returned' ? 'Access ended' : $borrow['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php if (isset($borrow['notes']) && $borrow['notes']): ?>
                                <tr>
                                    <th class="px-6 py-4 text-left text-sm font-medium text-gray-500">Notes / Purpose</th>
                                    <td class="px-6 py-4 text-sm text-gray-900"><?= nl2br(htmlspecialchars($borrow['notes'])) ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($isDigital): ?>
                <div class="mb-6">
                    <h2 class="text-lg font-semibold text-gray-900 mb-2">Scanned Files</h2>
                    <?php if ($canOpenFiles): ?>
                        <p class="text-sm text-gray-600 mb-3">View-only. Pages are watermarked with your name, and each view is logged.</p>
                    <?php elseif ($borrow['status'] === 'Pending'): ?>
                        <p class="text-sm text-gray-600 mb-3">You can open these files once your request is approved.</p>
                    <?php elseif (in_array($borrow['status'], ['Expired', 'Returned'], true)): ?>
                        <p class="text-sm text-gray-600 mb-3">This access has ended. Request digital access again from the catalog if you still need the files.</p>
                    <?php endif; ?>
                    <?php if (empty($files)): ?>
                        <p class="text-sm text-gray-500">This folder has no scanned files.</p>
                    <?php else: ?>
                        <ul class="border border-gray-200 rounded-lg divide-y divide-gray-200">
                            <?php foreach ($files as $file): ?>
                                <li class="flex items-center justify-between gap-4 px-4 py-3">
                                    <div style="min-width:0;">
                                        <p class="text-sm font-medium text-gray-900" style="overflow-wrap:anywhere;"><?= esc($file['file_name']) ?></p>
                                        <p class="text-xs text-gray-500"><?= esc(number_to_size((int) $file['file_size'])) ?></p>
                                    </div>
                                    <?php if ($canOpenFiles): ?>
                                        <a href="<?= url_to('borrows.file.view', $borrow['transaction_id'], $file['file_id']) ?>"
                                           class="inline-flex items-center py-1.5 px-3 rounded-md text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">Open</a>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!$isDigital): ?>
            <!-- Signature Section -->
            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <p class="text-sm font-medium text-gray-700 mb-2">Borrower Signature:</p>
                        <div class="border-b-2 border-gray-300 h-10"></div>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-700 mb-2">Administrator:</p>
                        <div class="border-b-2 border-gray-300 h-10"></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="flex flex-wrap gap-4">
                <?php if ($borrow['status'] === 'Pending' && can('approve_borrow_requests')): ?>
                    <form method="POST" action="<?= base_url('borrows/' . $borrow['transaction_id'] . '/approve') ?>" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit" 
                                class="inline-flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                            Approve Request
                        </button>
                    </form>
                    <form method="POST" action="<?= base_url('borrows/' . $borrow['transaction_id'] . '/decline') ?>" class="inline" data-confirm-message="Decline this borrow request?">
                        <?= csrf_field() ?>
                        <button type="submit" 
                                class="inline-flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                            Decline Request
                        </button>
                    </form>
                <?php elseif (in_array($borrow['status'], ['Borrowed', 'Overdue', 'Expired'], true) && can('approve_borrow_requests')): ?>
                    <form method="POST" action="<?= base_url('borrows/' . $borrow['transaction_id'] . '/return') ?>" class="inline"
                          <?= $isDigital ? 'data-confirm-message="End this digital access now?"' : '' ?>>
                        <?= csrf_field() ?>
                        <button type="submit"
                                class="inline-flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            <?= $isDigital ? ($borrow['status'] === 'Expired' ? 'Close Expired Access' : 'End Access') : 'Process Return' ?>
                        </button>
                    </form>
                <?php elseif ($borrow['status'] === 'Returned'): ?>
                    <div class="inline-flex items-center px-4 py-2 border border-green-300 rounded-md shadow-sm text-sm font-medium text-green-700 bg-green-50">
                        <?= $isDigital ? '✓ Access Ended' : '✓ Item Returned' ?>
                    </div>
                <?php elseif ($borrow['status'] === 'Declined'): ?>
                    <div class="inline-flex items-center px-4 py-2 border border-red-300 rounded-md shadow-sm text-sm font-medium text-red-700 bg-red-50">
                        ✕ Request Declined
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

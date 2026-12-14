<?php
/** Status badge for a copy request. Expects $status. */
$cls = ['Pending' => 'cat-b-out', 'Approved' => 'cat-b-ok', 'Declined' => 'cat-b-bad'][$status] ?? 'cat-b-muted';
?>
<span class="cat-badge <?= $cls ?>"><?= esc($status) ?></span>

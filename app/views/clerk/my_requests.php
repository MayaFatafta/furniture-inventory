<?php $tab = 'mine'; ?>
<h2>My adjustment requests</h2>
<p class="sub">Track the Manager decision on each correction or write-off you submitted.</p>
<?php require __DIR__ . '/tabs_requests.php'; ?>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Request</th>
                <th>Submitted</th>
                <th>Product</th>
                <th>Request</th>
                <th class="num">Change</th>
                <th>Reason code</th>
                <th>Status</th>
                <th>Manager decision</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="8" class="empty">You have not submitted any requests yet.</td>
            </tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td data-l="Request">#<?= (int)$r['request_id'] ?></td>
                <td data-l="Submitted"><?= e(fmt_dt($r['submitted_at'])) ?></td>
                <td data-l="Product"><?= e($r['product_name']) ?></td>
                <td data-l="Request"><?= $r['request_type'] === 'Correction' ? 'Correct #' . (int)$r['original_movement_id'] . ': ' . abs((int)$r['original_change']) . ' to ' . (abs((int)$r['original_change']) + ($r['original_type'] === 'Incoming' ? 1 : -1) * (int)$r['proposed_quantity_change']) : 'Write-off ' . abs((int)$r['proposed_quantity_change']) ?></td>
                <td data-l="Change" class="num"><b><?= e(signed((int)$r['proposed_quantity_change'])) ?></b></td>
                <td data-l="Reason code"><?= e($r['reason_code']) ?></td>
                <td data-l="Status"><?= status_badge($r['status']) ?></td>
                <td data-l="Decision"><?php if ($r['status'] === 'Pending'): ?><span class="<?= age_days($r['submitted_at']) >= (int)Settings::get('review_age_days', '2') ? 'age-hi' : 'muted' ?>">Waiting <?= e(age_text($r['submitted_at'])) ?></span>
                <?php elseif ($r['status'] === 'Stale'): ?>Stock changed before review; submit a new request.
                <?php else: ?><?= e($r['reviewer']) ?>, <?= e(fmt_dt($r['decided_at'], 'D d M H:i')) ?>: <?= e($r['decision_reason']) ?><?php endif; ?></td>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>

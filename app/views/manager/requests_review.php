<?php $ageLimit = (int)Settings::get('review_age_days', '2'); ?>
<h2>Review adjustment requests</h2>
<p class="sub">Verify the Clerk’s evidence before approving or rejecting a pending change. Oldest requests are listed first.</p>
<?php if (!$pending): ?>
<div class="note">No requests are waiting for review.
</div><?php endif; ?>
<?php foreach ($pending as $r): $chg = (int)$r['proposed_quantity_change']; $outdated = (int)$r['stock_revision'] !== (int)$r['recorded_stock_revision'] || $r['current_quantity'] + $chg < 0; ?>
<div class="card req <?= $outdated ? 'stale' : '' ?>">
    <h3>Request #<?= (int)$r['request_id'] ?> · <?= $r['request_type'] === 'Correction' ? 'Correct entry #' . (int)$r['original_movement_id'] : e($r['reason_code']) . ' write-off' ?></h3>
    <div class="kv">Submitted by <?= e($r['requester']) ?> (user #<?= (int)$r['requested_by_user_id'] ?>), <?= e(fmt_dt($r['submitted_at'])) ?> · <span class="<?= age_days($r['submitted_at']) >= $ageLimit ? 'age-hi' : '' ?>">waiting <?= e(age_text($r['submitted_at'])) ?></span><br>
        <?php if ($r['request_type'] === 'Correction'): ?>Original <?= $r['original_type'] === 'Incoming' ? 'receipt' : 'issue' ?>: <b><?= e(signed((int)$r['original_change'])) ?></b> <?= e($r['product_name']) ?> (<?= e($r['original_reference']) ?>, <?= e(fmt_dt($r['original_date'], 'd M H:i')) ?>).<br><?php else: ?>Product: <b><?= e($r['product_name']) ?></b>.<br><?php endif; ?>
        Proposed change: <b><?= e(signed($chg)) ?></b>. Current balance <?= (int)$r['current_quantity'] ?>, which stays unchanged while pending.<br>
        Reason code: <b><?= e($r['reason_code']) ?></b>. Clerk explanation: <?= e($r['explanation']) ?><br>
        <?php if ($outdated): ?><span class="b st">Stock changed</span> Approving will mark this request Stale and create no movement.<?php endif; ?>
    </div>
    <form method="post" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['request_id'] ?>">
        <div class="f"><label for="reason<?= (int)$r['request_id'] ?>">Manager decision reason (required)</label><input id="reason<?= (int)$r['request_id'] ?>" name="reason" required placeholder="Enter what you checked">
        </div>
        <button class="btn p" name="decision" value="approve">Approve and post <?= e(signed($chg)) ?></button><button class="btn" name="decision" value="reject">Reject</button>
    </form>
</div>
<?php endforeach; ?>
<h3 style="margin-top:22px">Recently decided</h3>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Request</th>
                <th>Product</th>
                <th>Clerk</th>
                <th class="num">Change</th>
                <th>Status</th>
                <th>Manager</th>
                <th>Reason</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent as $r): ?>
            <tr>
                <td data-l="Request">#<?= (int)$r['request_id'] ?> <?= e($r['request_type']) ?></td>
                <td data-l="Product"><?= e($r['product_name']) ?></td>
                <td data-l="Clerk"><?= e($r['requester']) ?></td>
                <td data-l="Change" class="num"><?= e(signed((int)$r['proposed_quantity_change'])) ?></td>
                <td data-l="Status"><?= status_badge($r['status']) ?></td>
                <td data-l="Manager"><?= e($r['reviewer'] ?? '') ?></td>
                <td data-l="Reason"><?= e($r['decision_reason']) ?></td>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="muted">Approval records the Manager, time and reason, then posts one linked movement. A changed stock revision marks the request Stale.</p>

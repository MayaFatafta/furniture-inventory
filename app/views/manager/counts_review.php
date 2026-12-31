<?php $ageLimit = (int)Settings::get('review_age_days', '2'); ?>
<h2>Review physical counts</h2>
<p class="sub">Decide counts submitted by Stock Clerks, oldest first. Approval needs the stock revision to be unchanged since submission.</p>
<?php if (!$pending): ?>
<div class="note">No counts are waiting for review.
</div><?php endif; ?>
<?php foreach ($pending as $c): $diff = $c['counted_quantity'] - $c['recorded_quantity']; $outdated = (int)$c['stock_revision'] !== (int)$c['recorded_stock_revision']; ?>
<div class="card req <?= $outdated ? 'stale' : '' ?>">
    <h3>Count #<?= (int)$c['count_id'] ?> · <?= e($c['product_name']) ?> <span class="muted"><?= e($c['product_code']) ?></span></h3>
    <div class="kv"><?= e($c['submitter']) ?> (user #<?= (int)$c['submitted_by_user_id'] ?>) counted <b><?= (int)$c['counted_quantity'] ?></b> against recorded <b><?= (int)$c['recorded_quantity'] ?></b>. Difference <b><?= e(signed($diff)) ?></b>.
        Submitted <?= e(fmt_dt($c['submitted_at'])) ?> · <span class="<?= age_days($c['submitted_at']) >= $ageLimit ? 'age-hi' : '' ?>">waiting <?= e(age_text($c['submitted_at'])) ?></span><br>
        <?php if ($c['note']): ?>Clerk note: <?= e($c['note']) ?><br><?php endif; ?>
        <?php if ($outdated): ?><span class="b st">Stock changed</span> The product now holds <?= (int)$c['current_quantity'] ?>. Approving will mark this count Requires recount.<?php else: ?>Stock revision unchanged. <?= $diff ? 'Approval posts one adjustment of ' . e(signed($diff)) . ' with reason code Cycle Count Variance.' : 'Zero difference: approval posts no adjustment.' ?><?php endif; ?>
    </div>
    <form method="post" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['count_id'] ?>">
        <div class="f"><label for="reason<?= (int)$c['count_id'] ?>">Decision reason (required)</label><input id="reason<?= (int)$c['count_id'] ?>" name="reason" required placeholder="What did you check?">
        </div>
        <button class="btn p" name="decision" value="approve">Approve count</button><button class="btn" name="decision" value="reject">Reject</button>
    </form>
</div>
<?php endforeach; ?>
<h3 style="margin-top:22px">Recently decided</h3>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Count</th>
                <th>Product</th>
                <th>Clerk</th>
                <th class="num">Difference</th>
                <th>Status</th>
                <th>Manager</th>
                <th>Reason</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent as $c): ?>
            <tr>
                <td data-l="Count">#<?= (int)$c['count_id'] ?></td>
                <td data-l="Product"><?= e($c['product_name']) ?></td>
                <td data-l="Clerk"><?= e($c['submitter']) ?></td>
                <td data-l="Difference" class="num"><?= e(signed($c['counted_quantity'] - $c['recorded_quantity'])) ?></td>
                <td data-l="Status"><?= status_badge($c['status']) ?></td>
                <td data-l="Manager"><?= e($c['reviewer'] ?? '—') ?></td>
                <td data-l="Reason"><?= e($c['reason'] ?? ($c['status'] === 'Requires recount' ? 'Stock changed after submission' : '')) ?></td>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>

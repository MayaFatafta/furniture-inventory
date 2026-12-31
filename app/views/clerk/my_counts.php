<h2>My counts and decisions</h2>
<p class="sub">Your submitted counts with their status and the Manager’s decision.</p>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Count</th>
                <th>Submitted</th>
                <th>Product</th>
                <th class="num">Recorded</th>
                <th class="num">Counted</th>
                <th class="num">Difference</th>
                <th>Status</th>
                <th>Decision</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="8" class="empty">You have not submitted any counts yet.</td>
            </tr><?php endif; ?>
            <?php foreach ($rows as $c): ?>
            <tr>
                <td data-l="Count">#<?= (int)$c['count_id'] ?></td>
                <td data-l="Submitted"><?= e(fmt_dt($c['submitted_at'])) ?></td>
                <td data-l="Product"><?= e($c['product_name']) ?></td>
                <td data-l="Recorded" class="num"><?= (int)$c['recorded_quantity'] ?></td>
                <td data-l="Counted" class="num"><?= (int)$c['counted_quantity'] ?></td>
                <td data-l="Difference" class="num"><b><?= e(signed($c['counted_quantity'] - $c['recorded_quantity'])) ?></b></td>
                <td data-l="Status"><?= status_badge($c['status']) ?></td>
                <td data-l="Decision"><?php if ($c['status'] === 'Requires recount'): ?>Stock changed after you submitted. Please count again and submit a new count.
                <?php elseif ($c['reviewer']): ?><?= e($c['reviewer']) ?>, <?= e(fmt_dt($c['decided_at'], 'D d M H:i')) ?>: <?= e($c['reason']) ?>
                <?php else: ?><span class="muted">Waiting <?= e(age_text($c['submitted_at'])) ?></span><?php endif; ?></td>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>

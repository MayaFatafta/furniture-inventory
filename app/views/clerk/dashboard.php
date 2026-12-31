<h2>Clerk workspace</h2>
<p class="sub">Record stock movements, submit counts and follow your requests.</p>
<?php require __DIR__ . '/../shared/popup.php'; ?>
<div class="grid g3">
    <div class="card kpi">Below minimum<b><?= $stats['low'] ?></b>
    </div>
    <div class="card kpi">My pending counts and requests<b><?= $stats['my_pending'] ?></b>
    </div>
    <div class="card kpi">My movements in the last 24 hours<b><?= $stats['my_today'] ?></b>
    </div>
</div>
<div class="grid g2">
    <div class="card">
        <h3>Stock movements</h3><a class="btn p" href="<?= e(url('receive')) ?>">Receive stock</a><a class="btn p" href="<?= e(url('issue')) ?>">Issue stock</a><a class="btn" href="<?= e(url('my_movements')) ?>">My recent movements</a>
        <h3 style="margin-top:12px">Counts and requests</h3><a class="btn" href="<?= e(url('count')) ?>">Submit count</a><a class="btn" href="<?= e(url('writeoff')) ?>">Request write-off</a>
    </div>
    <div class="card">
        <h3>My latest decisions</h3>
        <?php if (!$stats['recent_decisions']): ?>
        <p class="muted">No decisions yet.</p><?php else: ?>
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Product</th>
                        <th>Status</th>
                        <th>When</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stats['recent_decisions'] as $d): ?>
                    <tr>
                        <td data-l="Item"><?= e($d['kind']) ?> #<?= (int)$d['id'] ?></td>
                        <td data-l="Product"><?= e($d['product_name']) ?></td>
                        <td data-l="Status"><?= status_badge($d['status']) ?></td>
                        <td data-l="When"><?= e(fmt_dt($d['decided_at'], 'd M H:i')) ?></td>
                    </tr><?php endforeach; ?>
                </tbody>
            </table>
        </div><?php endif; ?>
    </div>
</div>

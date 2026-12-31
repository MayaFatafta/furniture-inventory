<h2>Manager workspace</h2>
<p class="sub">Review Clerk work, maintain products and open reports.</p>
<?php require __DIR__ . '/../shared/popup.php'; ?>
<div class="grid g4">
    <a class="card kpi" href="<?= e(url('products')) ?>" style="text-decoration:none;color:inherit">Active products<b><?= $stats['active'] ?></b></a>
    <a class="card kpi" href="<?= e(url('lowstock')) ?>" style="text-decoration:none;color:inherit">Below minimum<b><?= $stats['low'] ?></b></a>
    <a class="card kpi" href="<?= e(url('counts_review')) ?>" style="text-decoration:none;color:inherit">Pending counts<b><?= $stats['pending_counts'] ?></b></a>
    <a class="card kpi" href="<?= e(url('requests_review')) ?>" style="text-decoration:none;color:inherit">Pending adjustments<b><?= $stats['pending_requests'] ?></b></a>
</div>
<?php if ($stats['overdue']): ?>
<div class="warn"><b><?= $stats['overdue'] ?> review item<?= $stats['overdue'] === 1 ? ' has' : 's have' ?> waited longer than <?= $stats['age_days'] ?> days.</b> Oldest items are listed first on the review pages. <a href="<?= e(url('overdue')) ?>">See the overdue list</a>
</div>
<?php endif; ?>
<div class="grid g3">
    <div class="card">
        <h3>Reviews</h3>
        <p class="muted">Counts and correction or write-off requests wait for an independent decision.</p><a class="btn p" href="<?= e(url('counts_review')) ?>">Review counts</a>
        <a class="btn" href="<?= e(url('requests_review')) ?>">Review adjustments</a><a class="btn" href="<?= e(url('overdue')) ?>">Overdue requests</a>
    </div>
    <div class="card">
        <h3>Reports</h3>
        <p class="muted">Each report can be filtered and exported as CSV or PDF.</p><a class="btn" href="<?= e(url('reports')) ?>">Current stock</a><a class="btn" href="<?= e(url('report_low')) ?>">Low stock</a><a class="btn" href="<?= e(url('report_movements')) ?>">Movement history</a>
    </div>
    <div class="card">
        <h3>Activity</h3>
        <p class="kv"><?= $stats['movements_7d'] ?> movements recorded in the last 7 days.</p><a class="btn" href="<?= e(url('stock_audit')) ?>">Stock audit</a>
    </div>
</div>

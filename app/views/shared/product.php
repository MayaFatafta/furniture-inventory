<h2><?= e($p['product_name']) ?></h2>
<p class="sub"><?= e($p['product_code']) ?> · <?= e($p['category_name']) ?></p>
<div class="grid g2">
    <div class="card">
        <h3>Details</h3>
        <div class="kv">
            Price: <b><?= e(number_format((float)$p['price'], 2)) ?></b><br>Current recorded quantity: <b><?= (int)$p['current_quantity'] ?></b><br>
            Minimum stock level: <b><?= (int)$p['minimum_stock_level'] ?></b><br>Status: <?= status_badge(stock_status($p)) ?><br>
            Pending counts: <?= $pendingCounts ?> · Pending adjustment requests: <?= $pendingRequests ?>
        </div>
    </div>
    <div class="card">
        <h3>Actions</h3>
        <?php if ($isManager): ?><a class="btn p" href="<?= e(url('product_edit', ['id' => $p['product_id']])) ?>">Edit product</a><a class="btn" href="<?= e(url('report_movements', ['product' => $p['product_id']])) ?>">Movement history</a>
        <?php elseif ($p['status'] === 'Active'): ?><a class="btn p" href="<?= e(url('receive', ['product' => $p['product_id']])) ?>">Receive</a><a class="btn p" href="<?= e(url('issue', ['product' => $p['product_id']])) ?>">Issue</a><a class="btn" href="<?= e(url('count', ['product' => $p['product_id']])) ?>">Submit count</a><?php endif; ?>
        <p class="muted">The quantity changes only through recorded movements and approved adjustments.</p>
    </div>
</div>
<a class="btn" href="<?= e(url('products')) ?>">Back to products</a>

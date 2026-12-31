<h2>Low-stock alerts</h2>
<p class="sub">Active products whose current quantity is below the minimum. A product exactly at its minimum is not low.</p>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Product</th>
                <th>Category</th>
                <th class="num">Current</th>
                <th class="num">Minimum</th>
                <th class="num">Shortfall</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="7" class="empty">No products are below their minimum stock level.</td>
            </tr><?php endif; ?>
            <?php foreach ($rows as $p): ?>
            <tr>
                <td data-l="Code"><?= e($p['product_code']) ?></td>
                <td data-l="Product"><?= e($p['product_name']) ?></td>
                <td data-l="Category"><?= e($p['category_name']) ?></td>
                <td data-l="Current" class="num"><?= (int)$p['current_quantity'] ?></td>
                <td data-l="Minimum" class="num"><?= (int)$p['minimum_stock_level'] ?></td>
                <td data-l="Shortfall" class="num"><?= $p['minimum_stock_level'] - $p['current_quantity'] ?></td>
                <td data-l=""><a class="btn sm" href="<?= e(url('product', ['id' => $p['product_id']])) ?>">Details</a><?php if (!$isManager): ?><a class="btn sm p" href="<?= e(url('receive', ['product' => $p['product_id']])) ?>">Receive</a><?php endif; ?></td>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($isManager): ?>
<p class="muted">The exportable version of this list is the <a href="<?= e(url('report_low')) ?>">low-stock report</a>.</p><?php endif; ?>

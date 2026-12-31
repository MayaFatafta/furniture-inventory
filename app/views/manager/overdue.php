<h2>Overdue requests</h2>
<p class="sub">Correction requests, write-off requests and counts that have waited longer than <?= (int)$ageLimit ?> day<?= $ageLimit === 1 ? '' : 's' ?>, oldest first. The Administrator sets this limit in Settings.</p>
<?php if (!$rows): ?>
<div class="note">Nothing is overdue.
</div><?php else: ?>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Product</th>
                <th>Clerk</th>
                <th class="num">Change</th>
                <th>Submitted</th>
                <th>Waiting</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td data-l="Item"><?= e($r['kind']) ?> #<?= (int)$r['id'] ?></td>
                <td data-l="Product"><?= e($r['product_name']) ?> <span class="muted"><?= e($r['product_code']) ?></span></td>
                <td data-l="Clerk"><?= e($r['submitter']) ?></td>
                <td data-l="Change" class="num"><?= e(signed((int)$r['quantity_change'])) ?></td>
                <td data-l="Submitted"><?= e(fmt_dt($r['submitted_at'])) ?></td>
                <td data-l="Waiting"><span class="age-hi"><?= e(age_text($r['submitted_at'])) ?></span></td>
                <td data-l="Action"><a href="<?= e(url($r['review_page'])) ?>">Review</a></td>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div><?php endif; ?>
<p class="muted">Waiting does not change an item’s status or the stock. Each item still needs a Manager’s decision and reason on its review page.</p>

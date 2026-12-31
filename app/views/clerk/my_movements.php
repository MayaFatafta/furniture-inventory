<?php $tab = 'mine'; ?>
<h2>My recent movements</h2>
<p class="sub">Your own receipts and issues. Open a correction request if one was recorded wrongly.</p>
<?php require __DIR__ . '/tabs_movements.php'; ?>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Entry</th>
                <th>Date</th>
                <th>Product</th>
                <th>Type</th>
                <th class="num">Change</th>
                <th>Reference</th>
                <th>Correction</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="7" class="empty">No movements on this page.</td>
            </tr><?php endif; ?>
            <?php foreach ($rows as $m): ?>
            <tr>
                <td data-l="Entry">#<?= (int)$m['movement_id'] ?></td>
                <td data-l="Date"><?= e(fmt_dt($m['transaction_date'])) ?></td>
                <td data-l="Product"><?= e($m['product_name']) ?></td>
                <td data-l="Type"><?= $m['movement_type'] === 'Incoming' ? 'Receipt' : 'Issue' ?></td>
                <td data-l="Change" class="num"><b><?= e(signed((int)$m['quantity_change'])) ?></b></td>
                <td data-l="Reference"><?= e($m['reason_or_reference']) ?></td>
                <td data-l="Correction"><?php if ($m['correction_status']): ?><?= status_badge($m['correction_status']) ?><?php else: ?><a class="btn sm" href="<?= e(url('correction', ['movement' => $m['movement_id']])) ?>">Request correction</a><?php endif; ?></td>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/movement_pages.php'; ?>

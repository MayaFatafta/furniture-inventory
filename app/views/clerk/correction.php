<?php $tab = 'correction'; ?>
<h2>Request a correction</h2>
<p class="sub">Correct one of your own receipts or issues. A Store Manager must approve it before stock changes.</p>
<?php require __DIR__ . '/tabs_requests.php'; ?>
<?php if (!$m): ?>
<div class="card">
    <h3>Choose the entry to correct</h3>
    <p class="muted">Only your own receipts and issues without a pending or approved correction are listed.</p>
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>Entry</th>
                    <th>Date</th>
                    <th>Product</th>
                    <th class="num">Change</th>
                    <th>Reference</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="6">No eligible entries on this page.</td>
                </tr><?php endif; ?>
                <?php foreach ($rows as $o): ?>
                <tr>
                    <td data-l="Entry">#<?= (int)$o['movement_id'] ?></td>
                    <td data-l="Date"><?= e(fmt_dt($o['transaction_date'])) ?></td>
                    <td data-l="Product"><?= e($o['product_name']) ?></td>
                    <td data-l="Change" class="num"><?= e(signed((int)$o['quantity_change'])) ?></td>
                    <td data-l="Reference"><?= e($o['reason_or_reference']) ?></td>
                    <td><a class="btn sm p" href="<?= e(url('correction', ['movement' => $o['movement_id']])) ?>">Correct this entry</a></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require __DIR__ . '/movement_pages.php'; ?>
</div>
<?php else: $orig = abs((int)$m['quantity_change']); ?>
<form method="post" class="card" style="max-width:860px"><?= csrf_field() ?><input type="hidden" name="movement_id" value="<?= (int)$m['movement_id'] ?>">
    <h3>Entry #<?= (int)$m['movement_id'] ?> · <?= e($m['product_name']) ?></h3>
    <div class="kv">Recorded <?= $m['movement_type'] === 'Incoming' ? 'receipt' : 'issue' ?> of <b><?= $orig ?></b> on <?= e(fmt_dt($m['transaction_date'])) ?> (<?= e($m['reason_or_reference']) ?>). The original entry stays visible after any correction.
    </div>
    <div class="grid g2" style="margin-top:12px">
        <div class="f"><label for="correct">Correct quantity</label><input id="correct" name="correct" inputmode="numeric" required value="<?= e(post('correct')) ?>">
        </div>
        <div class="f"><label for="reason_code">Reason code</label>
            <select id="reason_code" name="reason_code" required><?php foreach (RequestService::CORRECTION_REASONS as $r): ?>
                <option><?= e($r) ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="f"><label for="explanation">Evidence and explanation</label><textarea id="explanation" name="explanation" required placeholder="What shows the right quantity? For example the delivery note number."><?= e(post('explanation')) ?></textarea>
    </div>
    <button class="btn p" type="submit">Submit correction request</button><a class="btn" href="<?= e(url('correction')) ?>">Choose another entry</a>
</form>
<div class="note" style="max-width:860px">The system calculates the signed change from the correct quantity. Stock stays at its current level while the request is pending.
</div>
<?php endif; ?>

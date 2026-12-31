<?php $tab = 'writeoff'; ?>
<h2>Request a write-off</h2>
<p class="sub">Report damaged or lost stock. A Store Manager checks the evidence before stock is reduced.</p>
<?php require __DIR__ . '/tabs_requests.php'; ?>
<form method="post" class="card" style="max-width:860px"><?= csrf_field() ?>
    <div class="grid g2">
        <div class="f"><label for="product_id">Furniture product</label>
            <select id="product_id" name="product_id" required data-qty-target="qty_now">
                <option value="">Choose…</option>
                <?php $now = ''; foreach ($products as $p): if ($selected === (int)$p['product_id']) $now = $p['current_quantity']; ?>
                <option value="<?= (int)$p['product_id'] ?>" data-qty="<?= (int)$p['current_quantity'] ?>" <?= $selected === (int)$p['product_id'] ? 'selected' : '' ?>><?= e($p['product_name'] . ' (' . $p['product_code'] . ')') ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="f"><label for="qty_now">Current recorded quantity</label><input id="qty_now" readonly value="<?= e((string)$now) ?>">
        </div>
        <div class="f"><label for="quantity">Quantity to write off</label><input id="quantity" name="quantity" inputmode="numeric" required value="<?= e(post('quantity')) ?>">
        </div>
        <div class="f"><label for="reason_code">Reason code</label>
            <select id="reason_code" name="reason_code" required><?php foreach (RequestService::WRITEOFF_REASONS as $r): ?>
                <option <?= post('reason_code') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="f"><label for="explanation">What happened</label><textarea id="explanation" name="explanation" required><?= e(post('explanation')) ?></textarea>
    </div>
    <button class="btn p" type="submit">Submit write-off request</button>
</form>
<div class="note" style="max-width:860px">You cannot write off more than the recorded quantity. Stock is reduced only if a Store Manager approves.
</div>

<?php $in = $type === 'Incoming'; $tab = $page; ?>
<h2><?= $in ? 'Receive stock' : 'Issue stock' ?></h2>
<p class="sub">Only the Stock Clerk records receipts and issues.</p>
<?php require __DIR__ . '/tabs_movements.php'; ?>
<form method="post" class="card" style="max-width:860px"><?= csrf_field() ?>
    <div class="grid g2">
        <div class="f"><label for="product_id">Furniture product</label>
            <select id="product_id" name="product_id" required data-qty-target="qty_now">
                <option value="">Choose…</option>
                <?php
                $now = '';
                foreach ($products as $product):
                    $productId = (int) $product['product_id'];
                    $stock = (int) $product['current_quantity'];
                    $label = $product['product_name'] . ' (' . $product['product_code'] . ')';
                    $selectedAttribute = '';

                    if ($selected === $productId) {
                        $selectedAttribute = 'selected';
                        $now = $product['current_quantity'];
                    }
                ?>
                    <option value="<?= $productId ?>" data-qty="<?= $stock ?>" <?= $selectedAttribute ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="f"><label for="qty_now">Current recorded quantity</label><input id="qty_now" readonly value="<?= e((string)$now) ?>">
        </div>
        <div class="f"><label for="quantity">Quantity</label><input id="quantity" name="quantity" inputmode="numeric" required value="<?= e($old['quantity'] ?? '') ?>">
        </div>
        <div class="f"><label for="date">Transaction date and time (<?= e(Settings::timeZone()) ?>)</label><input id="date" type="datetime-local" name="date" required value="<?= e($old['date'] ?? local_now_input()) ?>">
        </div>
    </div>
    <div class="f"><label for="reference">Reference or reason</label><input id="reference" name="reference" required maxlength="255" placeholder="<?= $in ? 'Delivery note number' : 'Order number' ?>" value="<?= e($old['reference'] ?? '') ?>">
    </div>
    <button class="btn p" type="submit"><?= $in ? 'Save receipt' : 'Save issue' ?></button>
</form>
<div class="note" style="max-width:860px"><?= $in ? 'Saving a receipt increases the balance by exactly this quantity.' : 'An issue larger than the stock on hand is refused, and nothing is saved.' ?> Made a mistake? Request a correction from <a href="<?= e(url('my_movements')) ?>">My recent movements</a>.
</div>

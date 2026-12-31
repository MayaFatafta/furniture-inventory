<h2>Submit physical count</h2>
<p class="sub">Enter what you counted on the shelf. Stock does not change until a Store Manager approves the count.</p>
<form method="post" class="card" style="max-width:860px"><?= csrf_field() ?>
    <div class="grid g2">
        <div class="f"><label for="product_id">Furniture product</label>
            <select id="product_id" name="product_id" required data-qty-target="qty_now">
                <option value="">Choose…</option>
                <?php $now = ''; foreach ($products as $p): if ($selected === (int)$p['product_id']) $now = $p['current_quantity']; ?>
                <option value="<?= (int)$p['product_id'] ?>" data-qty="<?= (int)$p['current_quantity'] ?>" <?= $selected === (int)$p['product_id'] ? 'selected' : '' ?>><?= e($p['product_name'] . ' (' . $p['product_code'] . ')') ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="f"><label for="qty_now">Recorded quantity now</label><input id="qty_now" readonly value="<?= e((string)$now) ?>">
        </div>
        <div class="f"><label for="counted">Counted quantity</label><input id="counted" name="counted" inputmode="numeric" required value="<?= e(post('counted')) ?>">
        </div>
        <div class="f"><label for="note">Note (optional)</label><input id="note" name="note" maxlength="1000" value="<?= e(post('note')) ?>">
        </div>
    </div><button class="btn p" type="submit">Submit count</button>
</form>
<div class="note" style="max-width:860px">The system records the quantity and stock revision at the moment you submit. If stock moves before the review, the count will need to be done again.
</div>

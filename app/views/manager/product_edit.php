<h2><?= $p && !empty($p['product_id']) ? 'Edit product' : 'Add product' ?></h2>
<p class="sub">Codes must be unique. New products start at zero stock; opening stock is recorded as a receipt by a Clerk.</p>
<form method="post" class="card" style="max-width:860px"><?= csrf_field() ?>
    <div class="grid g2">
        <div class="f"><label for="code">Product code</label><input id="code" name="code" required maxlength="50" value="<?= e($p['product_code'] ?? '') ?>">
        </div>
        <div class="f"><label for="name">Product name</label><input id="name" name="name" required maxlength="150" value="<?= e($p['product_name'] ?? '') ?>">
        </div>
        <div class="f"><label for="category">Category</label>
            <select id="category" name="category" required>
                <option value="">Choose…</option>
                <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['category_id'] ?>" <?= ($p['category_id'] ?? '') == $c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="f"><label for="price">Price</label><input id="price" name="price" inputmode="decimal" required value="<?= e($p['price'] ?? '') ?>">
        </div>
        <div class="f"><label for="minimum">Minimum stock level</label><input id="minimum" name="minimum" inputmode="numeric" required value="<?= e($p['minimum_stock_level'] ?? '0') ?>">
        </div>
        <div class="f"><label>Current recorded quantity</label><input readonly value="<?= (int)($p['current_quantity'] ?? 0) ?> · read only">
        </div>
    </div><button class="btn p" type="submit">Save product</button><a class="btn" href="<?= e(url('products')) ?>">Cancel</a>
</form>

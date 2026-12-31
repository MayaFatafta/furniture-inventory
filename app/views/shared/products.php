<h2>Furniture products</h2>
<p class="sub"><?= $isManager ? 'Maintain product details. Quantities change only through Clerk movements or approved adjustments.' : 'Search and filter products. Open a product to see its details.' ?></p>
<form class="filters" method="get"><input type="hidden" name="page" value="products">
    <div class="f"><label for="q">Search</label><input id="q" name="q" placeholder="Name or code" value="<?= e($f['q']) ?>">
    </div>
    <div class="f"><label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>" <?= $f['category'] == $c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="f"><label for="stock">Stock status</label>
        <select id="stock" name="stock">
            <option value="">All statuses</option>
            <option value="low" <?= $f['stock'] === 'low' ? 'selected' : '' ?>>Low stock</option>
            <option value="ok" <?= $f['stock'] === 'ok' ? 'selected' : '' ?>>In stock</option>
            <?php if ($isManager): ?>
            <option value="archived" <?= $f['stock'] === 'archived' ? 'selected' : '' ?>>Archived</option><?php endif; ?>
        </select>
    </div>
    <button class="btn p" type="submit">Search</button><a class="btn" href="<?= e(url('products')) ?>">Clear</a>
    <?php if ($isManager): ?><a class="btn p" href="<?= e(url('product_edit')) ?>">Add product</a><?php endif; ?>
</form>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Product</th>
                <th>Category</th>
                <th class="num">Price</th>
                <th class="num">Current</th>
                <th class="num">Minimum</th>
                <th>Status</th>
                <th><?= $isManager ? 'Manager actions' : '' ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="8" class="empty">No products match these search and filter criteria.</td>
            </tr><?php endif; ?>
            <?php foreach ($rows as $p): $s = stock_status($p); ?>
            <tr>
                <td data-l="Code"><?= e($p['product_code']) ?></td>
                <td data-l="Product"><a href="<?= e(url('product', ['id' => $p['product_id']])) ?>"><?= e($p['product_name']) ?></a></td>
                <td data-l="Category"><?= e($p['category_name']) ?></td>
                <td data-l="Price" class="num"><?= e(number_format((float)$p['price'], 2)) ?></td>
                <td data-l="Current" class="num"><?= (int)$p['current_quantity'] ?></td>
                <td data-l="Minimum" class="num"><?= (int)$p['minimum_stock_level'] ?></td>
                <td data-l="Status"><?= status_badge($s) ?></td>
                <td data-l="Actions"><?php if ($isManager): ?><a class="btn sm" href="<?= e(url('product_edit', ['id' => $p['product_id']])) ?>">Edit</a>
                <form class="inline" method="post" action="<?= e(url('product_action')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>">
                    <?php if ($p['status'] === 'Archived'): ?><button class="btn sm" name="do" value="restore">Restore</button>
                    <?php elseif ((int)$p['current_quantity'] === 0 && !ProductModel::hasHistory((int)$p['product_id'])): ?><button class="btn sm d" name="do" value="delete">Delete</button>
                    <?php else: ?><button class="btn sm" name="do" value="archive">Archive</button><?php endif; ?>
                </form>
                <?php else: ?><a class="btn sm" href="<?= e(url('product', ['id' => $p['product_id']])) ?>">Details</a><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="muted"><?= count($rows) ?> product<?= count($rows) === 1 ? '' : 's' ?> shown.<?= $isManager ? ' Delete appears only for zero-stock products without history; others are archived.' : '' ?></p>

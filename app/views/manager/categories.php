<h2>Manage categories</h2>
<p class="sub">A category used by any product, including archived products, cannot be deleted.</p>
<div class="grid g2">
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>Category</th>
                    <th class="num">Products</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $c): ?>
                <tr>
                    <td data-l="Category">
                    <?php if ($editId === (int)$c['category_id']): ?>
                    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['category_id'] ?>"><span class="f"><input name="name" value="<?= e($c['category_name']) ?>" style="width:60%"></span> <button class="btn sm p">Save</button>
                    </form>
                    <?php else: ?><?= e($c['category_name']) ?><?php endif; ?></td>
                    <td data-l="Products" class="num"><?= (int)$c['product_count'] ?></td>
                    <td data-l="Actions"><a class="btn sm" href="<?= e(url('categories', ['edit' => $c['category_id']])) ?>">Rename</a>
                    <?php if (!(int)$c['product_count']): ?>
                    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['category_id'] ?>"><button class="btn sm d" name="do" value="delete">Delete</button>
                    </form><?php else: ?><span class="muted">In use</span><?php endif; ?></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <form method="post" class="card"><?= csrf_field() ?>
        <h3>Add category</h3>
        <div class="f"><label for="name">Category name</label><input id="name" name="name" required maxlength="100">
        </div><button class="btn p">Add category</button>
    </form>
</div>

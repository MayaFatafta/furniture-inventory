<?php
declare(strict_types=1);

// Choose the product screen and send edits to ProductModel for validation.

final class ProductController
{
    public static function index(): void
    {
        $f = ['q' => query('q'), 'category' => query('category'), 'stock' => query('stock')];
        $isManager = Auth::role() === Auth::MANAGER;
        if (!$isManager && $f['stock'] === 'archived') {
            $f['stock'] = '';
        }
        View::render('shared/products', [
            'title' => 'Products', 'f' => $f, 'isManager' => $isManager,
            'rows' => ProductModel::search($f, $isManager && $f['stock'] === 'archived' || $isManager && $f['stock'] === ''),
            'categories' => ProductModel::categories(),
        ]);
    }

    public static function show(): void
    {
        $p = ProductModel::find((int)query('id'));
        if (!$p || ($p['status'] === 'Archived' && Auth::role() !== Auth::MANAGER)) {
            flash('err', 'Product not found.');
            redirect('products');
        }
        View::render('shared/product', [
            'title' => 'Product details', 'p' => $p, 'isManager' => Auth::role() === Auth::MANAGER,
            'pendingCounts' => (int)Database::value("SELECT COUNT(*) FROM physical_counts WHERE product_id=? AND status='Pending'", [$p['product_id']]),
            'pendingRequests' => (int)Database::value("SELECT COUNT(*) FROM adjustment_requests WHERE product_id=? AND status='Pending'", [$p['product_id']]),
            'hasHistory' => ProductModel::hasHistory((int)$p['product_id']),
        ]);
    }

    public static function edit(): void
    {
        $id = (int)query('id') ?: null;
        if (is_post()) {
            $in = ['code' => post('code'), 'name' => post('name'), 'category' => post('category'), 'price' => post('price'), 'minimum' => post('minimum')];
            try {
                if ($id) {
                    ProductModel::update($id, $in, Auth::id()); flash('ok', 'Product updated.');
                }
                else {
                    $id = ProductModel::create($in, Auth::id()); flash('ok', 'Product added with zero stock. A Clerk records its opening stock as a receipt.');
                }
                redirect('products');
            } catch (BusinessRuleException $ex) {
                flash('err', $ex->getMessage());
                $p = ['product_id' => $id, 'product_code' => $in['code'], 'product_name' => $in['name'], 'category_id' => $in['category'],
                      'price' => $in['price'], 'minimum_stock_level' => $in['minimum'], 'current_quantity' => $id ? ProductModel::find($id)['current_quantity'] : 0];
            }
        } else {
            $p = $id ? ProductModel::find($id) : null;
        }
        View::render('manager/product_edit', ['title' => $id ? 'Edit product' : 'Add product', 'p' => $p, 'categories' => ProductModel::categories()]);
    }

    public static function action(): void
    {
        $id = (int)post('id');
        match (post('do')) {
            'archive' => ProductModel::setStatus($id, 'Archived', Auth::id()),
            'restore' => ProductModel::setStatus($id, 'Active', Auth::id()),
            'delete' => ProductModel::delete($id, Auth::id()),
            default => throw new BusinessRuleException('Unknown action.'),
        };
        flash('ok', ['archive' => 'Product archived. Its history is kept.', 'restore' => 'Product restored.', 'delete' => 'Product deleted.'][post('do')]);
        redirect('products');
    }

    public static function categories(): void
    {
        if (is_post()) {
            if (post('do') === 'delete') {
                ProductModel::deleteCategory((int)post('id'), Auth::id());
                flash('ok', 'Category deleted.');
            } else {
                ProductModel::saveCategory(((int)post('id')) ?: null, post('name'), Auth::id());
                flash('ok', 'Category saved.');
            }
            redirect('categories');
        }
        View::render('manager/categories', ['title' => 'Manage categories', 'rows' => ProductModel::categories(), 'editId' => (int)query('edit')]);
    }

    public static function lowStock(): void
    {
        View::render('shared/lowstock', ['title' => 'Low-stock alerts', 'rows' => ProductModel::lowStock(), 'isManager' => Auth::role() === Auth::MANAGER]);
    }
}

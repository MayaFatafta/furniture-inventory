<?php
declare(strict_types=1);

final class ProductModel
{
    /** FR15: search by name or code and filter by category and stock status; criteria combine. */
    public static function search(array $f, bool $includeArchived = false): array
    {
        $sql = 'SELECT p.*, c.category_name FROM furniture_products p JOIN categories c ON c.category_id = p.category_id WHERE 1=1';
        $params = [];
        if (!$includeArchived) $sql .= " AND p.status = 'Active'";
        if (($f['q'] ?? '') !== '') {
            $sql .= ' AND (p.product_name LIKE ? OR p.product_code LIKE ?)';
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $params[] = $like; $params[] = $like;
        }
        if (($f['category'] ?? '') !== '') { $sql .= ' AND p.category_id = ?'; $params[] = (int)$f['category']; }
        switch ($f['stock'] ?? '') {
            case 'low': $sql .= " AND p.status = 'Active' AND p.current_quantity < p.minimum_stock_level"; break;
            case 'ok': $sql .= " AND p.status = 'Active' AND p.current_quantity >= p.minimum_stock_level"; break;
            case 'archived': $sql .= " AND p.status = 'Archived'"; break;
        }
        $sql .= ' ORDER BY p.status, p.product_code';
        return Database::all($sql, $params);
    }

    public static function find(int $id): ?array
    {
        return Database::one(
            'SELECT p.*, c.category_name FROM furniture_products p JOIN categories c ON c.category_id = p.category_id WHERE p.product_id = ?',
            [$id]
        );
    }

    public static function activeOptions(): array
    {
        return Database::all("SELECT product_id, product_code, product_name, current_quantity FROM furniture_products WHERE status = 'Active' ORDER BY product_name");
    }

    /** FR19: strictly below minimum, active products only. */
    public static function lowStock(): array
    {
        return Database::all(
            "SELECT p.*, c.category_name FROM furniture_products p JOIN categories c ON c.category_id = p.category_id
             WHERE p.status = 'Active' AND p.current_quantity < p.minimum_stock_level
             ORDER BY (p.minimum_stock_level - p.current_quantity) DESC, p.product_name"
        );
    }

    public static function hasHistory(int $id): bool
    {
        return (bool)Database::value(
            'SELECT (SELECT COUNT(*) FROM stock_movements WHERE product_id = ?) + (SELECT COUNT(*) FROM physical_counts WHERE product_id = ?)
                  + (SELECT COUNT(*) FROM adjustment_requests WHERE product_id = ?)',
            [$id, $id, $id]
        );
    }

    /** FR7 validation. Returns the cleaned values; throws on invalid input. */
    public static function validate(array $in, ?int $id = null): array
    {
        $code = strtoupper(trim($in['code'] ?? ''));
        $name = trim($in['name'] ?? '');
        $cat = (int)($in['category'] ?? 0);
        $price = trim($in['price'] ?? '');
        $min = whole_number(trim($in['minimum'] ?? ''));
        if ($code === '' || $name === '') throw new BusinessRuleException('Product code and name are required.');
        if (mb_strlen($code) > 50 || mb_strlen($name) > 150) throw new BusinessRuleException('Code or name is too long.');
        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $price)) throw new BusinessRuleException('Price must be a non-negative amount with up to two decimals.');
        if ($min === null || $min < 0) throw new BusinessRuleException('Minimum stock level must be a whole number of 0 or more.');
        if (!Database::value('SELECT 1 FROM categories WHERE category_id = ?', [$cat])) throw new BusinessRuleException('Choose a valid category.');
        $dup = Database::value('SELECT product_id FROM furniture_products WHERE product_code = ? AND product_id <> ?', [$code, $id ?? 0]);
        if ($dup) throw new BusinessRuleException("Product code $code is already used by another product.");
        return [$code, $name, $cat, $price, $min];
    }

    public static function create(array $in, int $userId): int
    {
        [$code, $name, $cat, $price, $min] = self::validate($in);
        // New products always start at zero stock and revision 0 (FR7 rule).
        Database::run('INSERT INTO furniture_products (category_id, product_code, product_name, price, minimum_stock_level) VALUES (?,?,?,?,?)',
            [$cat, $code, $name, $price, $min]);
        $id = Database::lastId();
        Audit::log($userId, 'Create product', 'product', $id, 'Success', "$code $name");
        return $id;
    }

    public static function update(int $id, array $in, int $userId): void
    {
        [$code, $name, $cat, $price, $min] = self::validate($in, $id);
        Database::run('UPDATE furniture_products SET category_id=?, product_code=?, product_name=?, price=?, minimum_stock_level=? WHERE product_id=?',
            [$cat, $code, $name, $price, $min, $id]);
        Audit::log($userId, 'Update product', 'product', $id, 'Success', "$code $name, minimum $min");
    }

    public static function setStatus(int $id, string $status, int $userId): void
    {
        Database::run('UPDATE furniture_products SET status = ? WHERE product_id = ?', [$status, $id]);
        Audit::log($userId, $status === 'Archived' ? 'Archive product' : 'Restore product', 'product', $id);
    }

    /** FR7: permanent deletion only with zero stock and no dependent records; otherwise archive. */
    public static function delete(int $id, int $userId): void
    {
        $p = self::find($id);
        if (!$p) throw new BusinessRuleException('Product not found.');
        if ((int)$p['current_quantity'] !== 0 || self::hasHistory($id)) {
            throw new BusinessRuleException('This product has stock or history, so it can only be archived.');
        }
        Database::run('DELETE FROM furniture_products WHERE product_id = ?', [$id]);
        Audit::log($userId, 'Delete product', 'product', $id, 'Success', $p['product_code'] . ' ' . $p['product_name']);
    }

    public static function categories(): array
    {
        return Database::all(
            'SELECT c.*, (SELECT COUNT(*) FROM furniture_products p WHERE p.category_id = c.category_id) AS product_count
             FROM categories c ORDER BY c.category_name'
        );
    }

    public static function saveCategory(?int $id, string $name, int $userId): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) throw new BusinessRuleException('Enter a category name of up to 100 characters.');
        if (Database::value('SELECT 1 FROM categories WHERE category_name = ? AND category_id <> ?', [$name, $id ?? 0])) {
            throw new BusinessRuleException("A category called $name already exists.");
        }
        if ($id) {
            Database::run('UPDATE categories SET category_name = ? WHERE category_id = ?', [$name, $id]);
            Audit::log($userId, 'Rename category', 'category', $id, 'Success', $name);
        } else {
            Database::run('INSERT INTO categories (category_name) VALUES (?)', [$name]);
            Audit::log($userId, 'Create category', 'category', Database::lastId(), 'Success', $name);
        }
    }

    /** FR8: a category referenced by any product (active or archived) cannot be deleted. */
    public static function deleteCategory(int $id, int $userId): void
    {
        if (Database::value('SELECT COUNT(*) FROM furniture_products WHERE category_id = ?', [$id])) {
            throw new BusinessRuleException('This category is used by at least one product, including archived products, so it cannot be deleted.');
        }
        Database::run('DELETE FROM categories WHERE category_id = ?', [$id]);
        Audit::log($userId, 'Delete category', 'category', $id);
    }
}

<?php
declare(strict_types=1);

// Example: start with 10 chairs. Receiving 3 adds 3. Issuing 3 subtracts 3. Both operations save a movement.

/**
 * Stock Movement Processing (Figure 8). Every balance change goes through this class, inside one
 * transaction that locks the product row, writes the movement, updates the balance and advances the
 * stock revision together (FR16, FR17, FR21).
 */
final class StockService
{
    /** FR16 / FR17: Clerk receipt or issue. */
    public static function record(int $productId, int $userId, string $type, string $qtyText, string $localDate, string $reference): int
    {
        // Form values arrive as text. Check the number before using it.
        $quantity = whole_number($qtyText);
        if ($quantity === null || $quantity <= 0) {
            throw new BusinessRuleException('Quantity must be a positive whole number.');
        }
        $date = local_to_utc($localDate);
        if ($date === null) {
            throw new BusinessRuleException('Enter a valid transaction date and time.');
        }
        if ($date > gmdate('Y-m-d H:i:s', time() + 300)) {
            throw new BusinessRuleException('The transaction date cannot be in the future.');
        }
        $reference = trim($reference);
        if ($reference === '' || mb_strlen($reference) > 255) {
            throw new BusinessRuleException('Enter a reason or reference (up to 255 characters).');
        }
        if (!in_array($type, ['Incoming', 'Outgoing'], true)) {
            throw new BusinessRuleException('Unknown movement type.');
        }

        return Database::transaction(function (PDO $pdo) use ($productId, $userId, $type, $quantity, $date, $reference) {
            $product = self::lockProduct($pdo, $productId);
            if ($product['status'] !== 'Active') {
                throw new BusinessRuleException('Stock can only be moved for an active product.');
            }
            // Receipts add stock. Issues subtract it.
            if ($type === 'Incoming') {
                $change = $quantity;
                $auditAction = 'Receive stock';
            } else {
                $change = -$quantity;
                $auditAction = 'Issue stock';
            }

            // Reject an issue that would leave a negative balance.
            if ((int)$product['current_quantity'] + $change < 0) {
                throw new BusinessRuleException("Only {$product['current_quantity']} in stock, so {$quantity} cannot be issued.");
            }
            $id = self::apply($pdo, $product, $userId, $type, $change, $date, $reference);
            Audit::log($userId, $auditAction, 'movement', $id, 'Success',
                "{$product['product_code']} " . signed($change) . " ($reference)");
            return $id;
        });
    }

    /** SELECT ... FOR UPDATE holds the product row until commit, so competing updates wait. */
    public static function lockProduct(PDO $pdo, int $productId): array
    {
        $statement = $pdo->prepare('SELECT * FROM furniture_products WHERE product_id = ? FOR UPDATE');
        $statement->execute([$productId]);
        $product = $statement->fetch();
        if (!$product) {
            throw new BusinessRuleException('Product not found.');
        }
        return $product;
    }

    /** Must be called inside a transaction with the product row already locked. */
    public static function apply(PDO $pdo, array $lockedProduct, int $userId, string $type, int $change, string $dateUtc,
                                 string $reference, ?int $decisionId = null, ?int $requestId = null): int
    {
        // 1. Keep a record of the individual change.
        $pdo->prepare('INSERT INTO stock_movements (product_id, recorded_by_user_id, decision_id, adjustment_request_id, movement_type,
                       quantity_change, transaction_date, recorded_at, reason_or_reference) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$lockedProduct['product_id'], $userId, $decisionId, $requestId, $type, $change, $dateUtc, now_utc(), $reference]);
        $movementId = (int)$pdo->lastInsertId();
        // 2. Update the balance and tell any pending counts that stock has changed.
        $pdo->prepare('UPDATE furniture_products SET current_quantity = current_quantity + ?, stock_revision = stock_revision + 1 WHERE product_id = ?')
            ->execute([$change, $lockedProduct['product_id']]);
        return $movementId;
    }

    /** FR3: the Clerk's own receipts and issues only. */
    /** Fetch one extra row to detect an older page without a full history count. */
    public static function movementPage(int $userId, int $number, bool $eligibleOnly = false): array
    {
        $number = max(1, min(100000000, $number));
        $offset = ($number - 1) * 50;
        $sql = self::historySql();
        if ($eligibleOnly) {
            $sql .= ' AND r.original_movement_id IS NULL';
        }
        $rows = Database::all($sql . " ORDER BY m.transaction_date DESC, m.movement_id DESC LIMIT 51 OFFSET $offset", [$userId]);
        $older = count($rows) > 50;
        if ($older) array_pop($rows);
        return ['rows' => $rows, 'number' => $number, 'older' => $older];
    }

    public static function correctable(int $userId, int $movementId): ?array
    {
        return Database::one(self::historySql() . ' AND m.movement_id = ? AND r.original_movement_id IS NULL',
            [$userId, $movementId]);
    }

    private static function historySql(): string
    {
        return "SELECT m.*, p.product_code, p.product_name, r.status AS correction_status
                FROM stock_movements m JOIN furniture_products p ON p.product_id = m.product_id
                LEFT JOIN adjustment_requests r ON r.original_movement_id = m.movement_id
                    AND r.status IN ('Pending','Approved')
                WHERE m.recorded_by_user_id = ? AND m.movement_type IN ('Incoming','Outgoing')";
    }
}

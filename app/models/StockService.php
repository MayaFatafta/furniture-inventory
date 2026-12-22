<?php
declare(strict_types=1);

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
        $qty = whole_number($qtyText);
        if ($qty === null || $qty <= 0) throw new BusinessRuleException('Quantity must be a positive whole number.');
        $date = local_to_utc($localDate);
        if ($date === null) throw new BusinessRuleException('Enter a valid transaction date and time.');
        if ($date > gmdate('Y-m-d H:i:s', time() + 300)) throw new BusinessRuleException('The transaction date cannot be in the future.');
        $reference = trim($reference);
        if ($reference === '' || mb_strlen($reference) > 255) throw new BusinessRuleException('Enter a reason or reference (up to 255 characters).');
        if (!in_array($type, ['Incoming', 'Outgoing'], true)) throw new BusinessRuleException('Unknown movement type.');

        return Database::transaction(function (PDO $pdo) use ($productId, $userId, $type, $qty, $date, $reference) {
            $p = self::lockProduct($pdo, $productId);
            if ($p['status'] !== 'Active') throw new BusinessRuleException('Stock can only be moved for an active product.');
            $change = $type === 'Incoming' ? $qty : -$qty;
            if ((int)$p['current_quantity'] + $change < 0) {
                throw new BusinessRuleException("Only {$p['current_quantity']} in stock, so {$qty} cannot be issued.");
            }
            $id = self::apply($pdo, $p, $userId, $type, $change, $date, $reference);
            Audit::log($userId, $type === 'Incoming' ? 'Receive stock' : 'Issue stock', 'movement', $id, 'Success',
                "{$p['product_code']} " . signed($change) . " ($reference)");
            return $id;
        });
    }

    /** SELECT ... FOR UPDATE holds the product row until commit, so competing updates wait. */
    public static function lockProduct(PDO $pdo, int $productId): array
    {
        $st = $pdo->prepare('SELECT * FROM furniture_products WHERE product_id = ? FOR UPDATE');
        $st->execute([$productId]);
        $p = $st->fetch();
        if (!$p) throw new BusinessRuleException('Product not found.');
        return $p;
    }

    /** Must be called inside a transaction with the product row already locked. */
    public static function apply(PDO $pdo, array $lockedProduct, int $userId, string $type, int $change, string $dateUtc,
                                 string $reference, ?int $decisionId = null, ?int $requestId = null): int
    {
        $pdo->prepare('INSERT INTO stock_movements (product_id, recorded_by_user_id, decision_id, adjustment_request_id, movement_type,
                       quantity_change, transaction_date, recorded_at, reason_or_reference) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$lockedProduct['product_id'], $userId, $decisionId, $requestId, $type, $change, $dateUtc, now_utc(), $reference]);
        $movementId = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE furniture_products SET current_quantity = current_quantity + ?, stock_revision = stock_revision + 1 WHERE product_id = ?')
            ->execute([$change, $lockedProduct['product_id']]);
        return $movementId;
    }

    /** FR3: the Clerk's own receipts and issues only. */
    public static function ownMovements(int $userId, int $limit = 50): array
    {
        return Database::all(
            "SELECT m.*, p.product_code, p.product_name,
                    (SELECT r.status FROM adjustment_requests r WHERE r.original_movement_id = m.movement_id
                       AND r.status IN ('Pending','Approved') LIMIT 1) AS correction_status
             FROM stock_movements m JOIN furniture_products p ON p.product_id = m.product_id
             WHERE m.recorded_by_user_id = ? AND m.movement_type IN ('Incoming','Outgoing')
             ORDER BY m.transaction_date DESC, m.movement_id DESC LIMIT " . (int)$limit,
            [$userId]
        );
    }
}

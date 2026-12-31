<?php
declare(strict_types=1);

// Keep the original movement. A manager can approve one new adjustment to explain the change.

/** Adjustment Requests: corrections and write-offs (FR25-FR28). */
final class RequestService
{
    public const CORRECTION_REASONS = ['Data Entry Error'];
    public const WRITEOFF_REASONS = ['Damaged Goods', 'Lost Stock'];

    /** FR25: correction of the Clerk's own Incoming/Outgoing movement. */
    public static function submitCorrection(int $clerkId, int $movementId, string $correctText, string $reason, string $explanation): int
    {
        $correct = whole_number($correctText);
        if ($correct === null || $correct < 0) {
            throw new BusinessRuleException('The correct quantity must be a whole number of 0 or more.');
        }
        if (!in_array($reason, self::CORRECTION_REASONS, true)) {
            throw new BusinessRuleException('Choose a reason code.');
        }
        $explanation = trim($explanation);
        if ($explanation === '') {
            throw new BusinessRuleException('Explain the evidence for the correction.');
        }

        return Database::transaction(function (PDO $pdo) use ($clerkId, $movementId, $correct, $reason, $explanation) {
            $statement = $pdo->prepare('SELECT * FROM stock_movements WHERE movement_id = ? FOR UPDATE');
            $statement->execute([$movementId]);
            $originalMovement = $statement->fetch();
            if (!$originalMovement || (int)$originalMovement['recorded_by_user_id'] !== $clerkId || !in_array($originalMovement['movement_type'], ['Incoming', 'Outgoing'], true)) {
                throw new BusinessRuleException('You can only correct one of your own receipts or issues.');
            }
            // Assumed rule from the SDD: at most one Pending or Approved correction per original movement.
            $open = Database::value("SELECT COUNT(*) FROM adjustment_requests WHERE original_movement_id = ? AND status IN ('Pending','Approved')", [$movementId]);
            if ($open) {
                throw new BusinessRuleException("Movement #$movementId already has a pending or approved correction.");
            }
            $original = abs((int)$originalMovement['quantity_change']);
            if ($correct === $original) {
                throw new BusinessRuleException('The correct quantity is the same as the recorded one, so there is nothing to correct.');
            }
            // Incoming: change = correct - original. Outgoing: change = original - correct.
            if ($originalMovement['movement_type'] === 'Incoming') {
                // A receipt of 5 corrected to 7 adds 2.
                $change = $correct - $original;
            } else {
                // An issue of 5 corrected to 7 removes 2 more.
                $change = $original - $correct;
            }
            $product = StockService::lockProduct($pdo, (int)$originalMovement['product_id']);
            $pdo->prepare("INSERT INTO adjustment_requests (product_id, requested_by_user_id, request_type, reason_code, original_movement_id,
                           proposed_quantity_change, explanation, recorded_stock_revision, submitted_at, status) VALUES (?,?,?,?,?,?,?,?,?, 'Pending')")
                ->execute([$originalMovement['product_id'], $clerkId, 'Correction', $reason, $movementId, $change, $explanation, $product['stock_revision'], now_utc()]);
            $id = (int)$pdo->lastInsertId();
            Audit::log($clerkId, 'Request correction', 'request', $id, 'Success', "Movement #$movementId, {$product['product_code']} " . signed($change));
            return $id;
        });
    }

    /** FR26: write-off of damaged or lost stock, no more than the recorded balance. */
    public static function submitWriteOff(int $clerkId, int $productId, string $qtyText, string $reason, string $explanation): int
    {
        // Form values arrive as text. Check the number before using it.
        $quantity = whole_number($qtyText);
        if ($quantity === null || $quantity <= 0) {
            throw new BusinessRuleException('Write-off quantity must be a positive whole number.');
        }
        if (!in_array($reason, self::WRITEOFF_REASONS, true)) {
            throw new BusinessRuleException('Choose Damaged Goods or Lost Stock.');
        }
        $explanation = trim($explanation);
        if ($explanation === '') {
            throw new BusinessRuleException('Explain what happened to the stock.');
        }

        return Database::transaction(function (PDO $pdo) use ($clerkId, $productId, $quantity, $reason, $explanation) {
            $product = StockService::lockProduct($pdo, $productId);
            if ($product['status'] !== 'Active') {
                throw new BusinessRuleException('Write-offs can only be requested for active products.');
            }
            if ($quantity > (int)$product['current_quantity']) {
                throw new BusinessRuleException("Only {$product['current_quantity']} recorded, so $quantity cannot be written off.");
            }
            $pdo->prepare("INSERT INTO adjustment_requests (product_id, requested_by_user_id, request_type, reason_code, original_movement_id,
                           proposed_quantity_change, explanation, recorded_stock_revision, submitted_at, status) VALUES (?,?,?,?,NULL,?,?,?,?, 'Pending')")
                ->execute([$productId, $clerkId, 'Write-off', $reason, -$quantity, $explanation, $product['stock_revision'], now_utc()]);
            $id = (int)$pdo->lastInsertId();
            Audit::log($clerkId, 'Request write-off', 'request', $id, 'Success', "{$product['product_code']} −$quantity, $reason");
            return $id;
        });
    }

    /**
     * FR28 and the adjustment-request rule. Lock order: request row, then product row.
     * Returns the resulting status: Approved, Rejected or Stale.
     */
    public static function decide(int $requestId, int $managerId, string $decision, string $reason): string
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessRuleException('A decision reason is required.');
        }
        if (!in_array($decision, ['approve', 'reject'], true)) {
            throw new BusinessRuleException('Unknown decision.');
        }

        return Database::transaction(function (PDO $pdo) use ($requestId, $managerId, $decision, $reason) {
            $statement = $pdo->prepare('SELECT * FROM adjustment_requests WHERE request_id = ? FOR UPDATE');
            $statement->execute([$requestId]);
            $requestRecord = $statement->fetch();
            if (!$requestRecord) {
                throw new BusinessRuleException('Request not found.');
            }
            if ($requestRecord['status'] !== 'Pending') {
                throw new BusinessRuleException("Request #$requestId has already been decided ({$requestRecord['status']}).");
            }
            if ((int)$requestRecord['requested_by_user_id'] === $managerId) {
                throw new BusinessRuleException('You cannot decide your own request.');
            }
            $role = Database::value("SELECT r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.user_id=? AND u.account_status='Active'", [$managerId]);
            if ($role !== Auth::MANAGER) {
                throw new BusinessRuleException('Only an active Store Manager can decide requests.');
            }

            $product = StockService::lockProduct($pdo, (int)$requestRecord['product_id']);
            $now = now_utc();

            if ($decision === 'reject') {
                $pdo->prepare("UPDATE adjustment_requests SET status='Rejected', reviewed_by_user_id=?, decision_reason=?, decided_at=? WHERE request_id=?")
                    ->execute([$managerId, $reason, $now, $requestId]);
                Audit::log($managerId, 'Reject request', 'request', $requestId, 'Success', $reason);
                return 'Rejected';
            }

            $change = (int)$requestRecord['proposed_quantity_change'];
            if ((int)$product['stock_revision'] !== (int)$requestRecord['recorded_stock_revision'] || (int)$product['current_quantity'] + $change < 0) {
                $pdo->prepare("UPDATE adjustment_requests SET status='Stale', reviewed_by_user_id=?, decision_reason=?, decided_at=? WHERE request_id=?")
                    ->execute([$managerId, 'Stock changed after the request was submitted; the Clerk must submit a new request.', $now, $requestId]);
                Audit::log($managerId, 'Approve request', 'request', $requestId, 'Denied', 'Stale: stock revision changed or balance would be negative');
                return 'Stale';
            }

            $pdo->prepare("UPDATE adjustment_requests SET status='Approved', reviewed_by_user_id=?, decision_reason=?, decided_at=? WHERE request_id=?")
                ->execute([$managerId, $reason, $now, $requestId]);
            $reference = $requestRecord['reason_code'] . ($requestRecord['original_movement_id'] ? ' · corrects #' . $requestRecord['original_movement_id'] : '') . " · request #$requestId";
            // The unique key on adjustment_request_id is the second layer against a duplicate movement.
            StockService::apply($pdo, $product, $managerId, 'Adjustment', $change, $now, $reference, null, $requestId);
            Audit::log($managerId, 'Approve request', 'request', $requestId, 'Success', "{$product['product_code']} " . signed($change));
            return 'Approved';
        });
    }

    private const SELECT = "SELECT r.*, p.product_code, p.product_name, p.current_quantity, p.stock_revision,
            q.full_name AS requester, v.full_name AS reviewer, m.quantity_change AS original_change, m.movement_type AS original_type,
            m.reason_or_reference AS original_reference, m.transaction_date AS original_date
        FROM adjustment_requests r JOIN furniture_products p ON p.product_id = r.product_id
        JOIN users q ON q.user_id = r.requested_by_user_id LEFT JOIN users v ON v.user_id = r.reviewed_by_user_id
        LEFT JOIN stock_movements m ON m.movement_id = r.original_movement_id";

    public static function pending(): array
    {
        return Database::all(self::SELECT . " WHERE r.status = 'Pending' ORDER BY r.submitted_at, r.request_id");
    }

    public static function recent(int $limit = 15): array
    {
        return Database::all(self::SELECT . " WHERE r.status <> 'Pending' ORDER BY r.decided_at DESC LIMIT " . (int)$limit);
    }

    public static function mine(int $clerkId, string $type = ''): array
    {
        $sql = self::SELECT . ' WHERE r.requested_by_user_id = ?';
        $parameters = [$clerkId];
        if ($type !== '') {
            $sql .= ' AND r.request_type = ?';
            $parameters[] = $type;
        }
        return Database::all($sql . ' ORDER BY r.submitted_at DESC, r.request_id DESC', $parameters);
    }
}

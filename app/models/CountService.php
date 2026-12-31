<?php
declare(strict_types=1);

// Example: if the shelf has 8 and the system has 10, the difference is -2. Submission alone does not change the balance.

/** Physical Stocktaking and Approval (FR12, FR18). */
final class CountService
{
    public static function submit(int $productId, int $clerkId, string $countedText, string $note): int
    {
        $counted = whole_number($countedText);
        if ($counted === null || $counted < 0) {
            throw new BusinessRuleException('Counted quantity must be a whole number of 0 or more.');
        }
        if (mb_strlen($note) > 1000) {
            throw new BusinessRuleException('The note is too long.');
        }
        return Database::transaction(function (PDO $pdo) use ($productId, $clerkId, $counted, $note) {
            // Lock so the recorded quantity and revision are captured consistently (FR18).
            $product = StockService::lockProduct($pdo, $productId);
            if ($product['status'] !== 'Active') {
                throw new BusinessRuleException('Counts can only be submitted for active products.');
            }
            $pdo->prepare('INSERT INTO physical_counts (product_id, submitted_by_user_id, recorded_quantity, counted_quantity,
                           recorded_stock_revision, submitted_at, status, note) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$productId, $clerkId, $product['current_quantity'], $counted, $product['stock_revision'], now_utc(), 'Pending', $note ?: null]);
            $id = (int)$pdo->lastInsertId();
            $difference = $counted - (int)$product['current_quantity'];
            Audit::log($clerkId, 'Submit count', 'count', $id, 'Success', "{$product['product_code']} counted $counted, difference " . signed($difference));
            return $id;
        });
    }

    /**
     * FR12 / FR22. Lock order: count, then product. Returns the resulting status.
     * Approve: unchanged revision required, otherwise Requires recount. Non-zero difference posts one adjustment.
     */
    public static function decide(int $countId, int $managerId, string $decision, string $reason): string
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessRuleException('Enter a decision reason.');
        }
        if (!in_array($decision, ['approve', 'reject'], true)) {
            throw new BusinessRuleException('Unknown decision.');
        }

        return Database::transaction(function (PDO $pdo) use ($countId, $managerId, $decision, $reason) {
            $statement = $pdo->prepare('SELECT * FROM physical_counts WHERE count_id = ? FOR UPDATE');
            $statement->execute([$countId]);
            $countRecord = $statement->fetch();
            if (!$countRecord) {
                throw new BusinessRuleException('Count not found.');
            }
            if ($countRecord['status'] !== 'Pending') {
                throw new BusinessRuleException("Count #$countId has already been decided ({$countRecord['status']}).");
            }
            if ((int)$countRecord['submitted_by_user_id'] === $managerId) {
                throw new BusinessRuleException('You cannot decide a count you submitted.');
            }
            $role = Database::value("SELECT r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.user_id=? AND u.account_status='Active'", [$managerId]);
            if ($role !== Auth::MANAGER) {
                throw new BusinessRuleException('Only an active Store Manager can decide counts.');
            }

            $product = StockService::lockProduct($pdo, (int)$countRecord['product_id']);
            $now = now_utc();

            if ($decision === 'reject') {
                $pdo->prepare("UPDATE physical_counts SET status='Rejected' WHERE count_id=?")->execute([$countId]);
                $pdo->prepare("INSERT INTO count_decisions (count_id, reviewed_by_user_id, decision_type, reason, decided_at) VALUES (?,?,?,?,?)")
                    ->execute([$countId, $managerId, 'Rejected', $reason, $now]);
                Audit::log($managerId, 'Reject count', 'count', $countId, 'Success', $reason);
                return 'Rejected';
            }

            if ((int)$product['stock_revision'] !== (int)$countRecord['recorded_stock_revision']) {
                // Count-validity rule: outdated count, no decision record and no adjustment.
                $pdo->prepare("UPDATE physical_counts SET status='Requires recount' WHERE count_id=?")->execute([$countId]);
                Audit::log($managerId, 'Approve count', 'count', $countId, 'Denied', 'Stock changed after submission: requires recount');
                return 'Requires recount';
            }

            $pdo->prepare("UPDATE physical_counts SET status='Approved' WHERE count_id=?")->execute([$countId]);
            $pdo->prepare("INSERT INTO count_decisions (count_id, reviewed_by_user_id, decision_type, reason, decided_at) VALUES (?,?,?,?,?)")
                ->execute([$countId, $managerId, 'Approved', $reason, $now]);
            $decisionId = (int)$pdo->lastInsertId();
            $difference = (int)$countRecord['counted_quantity'] - (int)$countRecord['recorded_quantity'];
            if ($difference !== 0) {
                StockService::apply($pdo, $product, $managerId, 'Adjustment', $difference, $now, "Cycle Count Variance · count #$countId", $decisionId, null);
            }
            Audit::log($managerId, 'Approve count', 'count', $countId, 'Success', 'Difference ' . signed($difference) . ($difference ? ', adjustment posted' : ', no adjustment needed'));
            return 'Approved';
        });
    }

    public static function pending(): array
    {
        // FR29: oldest first, with the current revision to flag outdated counts before the decision.
        return Database::all(
            "SELECT c.*, p.product_code, p.product_name, p.current_quantity, p.stock_revision, u.full_name AS submitter
             FROM physical_counts c JOIN furniture_products p ON p.product_id = c.product_id
             JOIN users u ON u.user_id = c.submitted_by_user_id
             WHERE c.status = 'Pending' ORDER BY c.submitted_at, c.count_id"
        );
    }

    public static function recent(int $limit = 15): array
    {
        return Database::all(
            "SELECT c.*, p.product_code, p.product_name, u.full_name AS submitter, d.reason, d.decided_at, m.full_name AS reviewer
             FROM physical_counts c JOIN furniture_products p ON p.product_id = c.product_id
             JOIN users u ON u.user_id = c.submitted_by_user_id
             LEFT JOIN count_decisions d ON d.count_id = c.count_id LEFT JOIN users m ON m.user_id = d.reviewed_by_user_id
             WHERE c.status <> 'Pending' ORDER BY COALESCE(d.decided_at, c.submitted_at) DESC LIMIT " . (int)$limit
        );
    }

    public static function mine(int $clerkId): array
    {
        return Database::all(
            "SELECT c.*, p.product_code, p.product_name, d.reason, d.decided_at, m.full_name AS reviewer, m.user_id AS reviewer_id
             FROM physical_counts c JOIN furniture_products p ON p.product_id = c.product_id
             LEFT JOIN count_decisions d ON d.count_id = c.count_id LEFT JOIN users m ON m.user_id = d.reviewed_by_user_id
             WHERE c.submitted_by_user_id = ? ORDER BY c.submitted_at DESC, c.count_id DESC",
            [$clerkId]
        );
    }
}

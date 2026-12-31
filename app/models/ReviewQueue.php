<?php
declare(strict_types=1);

// Collect items waiting for a manager so older requests are easy to find.

/** Overdue reviews (FR29, peer review F02 and F08). Read-only: waiting never changes a status. */
final class ReviewQueue
{
    /** Days a review may wait before it is overdue (the existing Administrator setting). */
    public static function ageLimit(): int
    {
        return max(1, (int)Settings::get('review_age_days', '2'));
    }

    /** Pending counts and requests that have waited longer than the limit, oldest first. */
    public static function overdue(): array
    {
        $cut = gmdate('Y-m-d H:i:s', time() - self::ageLimit() * 86400);
        return Database::all(
            "SELECT r.request_type AS kind, r.request_id AS id, p.product_code, p.product_name, u.full_name AS submitter,
                    r.proposed_quantity_change AS quantity_change, r.submitted_at, 'requests_review' AS review_page
             FROM adjustment_requests r JOIN furniture_products p ON p.product_id = r.product_id
             JOIN users u ON u.user_id = r.requested_by_user_id
             WHERE r.status = 'Pending' AND r.submitted_at < ?
             UNION ALL
             SELECT 'Count', c.count_id, p.product_code, p.product_name, u.full_name,
                    CAST(c.counted_quantity AS SIGNED) - CAST(c.recorded_quantity AS SIGNED), c.submitted_at, 'counts_review'
             FROM physical_counts c JOIN furniture_products p ON p.product_id = c.product_id
             JOIN users u ON u.user_id = c.submitted_by_user_id
             WHERE c.status = 'Pending' AND c.submitted_at < ?
             ORDER BY submitted_at, kind, id",
            [$cut, $cut]
        );
    }
}

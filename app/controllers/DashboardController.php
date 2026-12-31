<?php
declare(strict_types=1);

// Prepare the information for the signed-in role before loading its dashboard.

final class DashboardController
{
    public static function index(): void
    {
        $role = Auth::role();
        if ($role === Auth::ADMIN) {
            View::render('admin/dashboard', [
                'title' => 'Dashboard',
                'users' => Database::one("SELECT SUM(account_status='Active') AS active, SUM(account_status='Inactive') AS inactive, COUNT(*) AS total FROM users"),
                'recent' => Audit::list(Audit::ADMIN, []),
                'alerts' => LoginThrottle::recentAlerts(),
            ]);
            return;
        }
        $low = ProductModel::lowStock();
        View::render($role === Auth::MANAGER ? 'manager/dashboard' : 'clerk/dashboard', [
            'title' => 'Dashboard',
            'low' => $low,
            'showPopup' => self::popupDue($low),
            'stats' => self::stats(),
        ]);
    }

       /** Overdue requests list for the Store Manager (FR29, peer review F02 and F08). */
    public static function overdue(): void
    {
        View::render('manager/overdue', ['title' => 'Overdue requests', 'rows' => ReviewQueue::overdue(), 'ageLimit' => ReviewQueue::ageLimit()]);
    }

    /**
     * FR23: the popup shows while any product is below minimum, unless it was closed in this session
     * and no further product has fallen below minimum since. Closing records nothing in the database.
     */
    private static function popupDue(array $low): bool
    {
        if (!$low) {
            return false;
        }
        $dismissed = $_SESSION['popup_dismissed'] ?? null;
        if ($dismissed === null) {
            return true;
        }
        return (bool)array_diff(array_column($low, 'product_id'), $dismissed);
    }

    public static function dismissPopup(): void
    {
        $_SESSION['popup_dismissed'] = array_map('intval', array_column(ProductModel::lowStock(), 'product_id'));
        redirect(post('next') === 'lowstock' ? 'lowstock' : 'dashboard');
    }

    private static function stats(): array
    {
        $ageDays = max(1, (int)Settings::get('review_age_days', '2'));
        $cut = gmdate('Y-m-d H:i:s', time() - $ageDays * 86400);
        $uid = Auth::id();
        return [
            'active' => (int)Database::value("SELECT COUNT(*) FROM furniture_products WHERE status='Active'"),
            'low' => (int)Database::value("SELECT COUNT(*) FROM furniture_products WHERE status='Active' AND current_quantity < minimum_stock_level"),
            'pending_counts' => (int)Database::value("SELECT COUNT(*) FROM physical_counts WHERE status='Pending'"),
            'pending_requests' => (int)Database::value("SELECT COUNT(*) FROM adjustment_requests WHERE status='Pending'"),
            'overdue' => (int)Database::value("SELECT (SELECT COUNT(*) FROM physical_counts WHERE status='Pending' AND submitted_at < ?) + (SELECT COUNT(*) FROM adjustment_requests WHERE status='Pending' AND submitted_at < ?)", [$cut, $cut]),
            'age_days' => $ageDays,
            'movements_7d' => (int)Database::value('SELECT COUNT(*) FROM stock_movements WHERE recorded_at >= ?', [gmdate('Y-m-d H:i:s', time() - 7 * 86400)]),
            'my_pending' => (int)Database::value("SELECT (SELECT COUNT(*) FROM physical_counts WHERE status='Pending' AND submitted_by_user_id=?) + (SELECT COUNT(*) FROM adjustment_requests WHERE status='Pending' AND requested_by_user_id=?)", [$uid, $uid]),
            'my_today' => (int)Database::value('SELECT COUNT(*) FROM stock_movements WHERE recorded_by_user_id=? AND recorded_at >= ?', [$uid, gmdate('Y-m-d H:i:s', time() - 86400)]),
            'recent_decisions' => Database::all(
                "SELECT 'Request' AS kind, r.request_id AS id, p.product_name, r.status, r.decided_at FROM adjustment_requests r JOIN furniture_products p ON p.product_id=r.product_id WHERE r.requested_by_user_id=? AND r.status<>'Pending'
                 UNION ALL SELECT 'Count', c.count_id, p.product_name, c.status, COALESCE(d.decided_at, c.submitted_at) FROM physical_counts c JOIN furniture_products p ON p.product_id=c.product_id LEFT JOIN count_decisions d ON d.count_id=c.count_id WHERE c.submitted_by_user_id=? AND c.status<>'Pending'
                 ORDER BY decided_at DESC LIMIT 5", [$uid, $uid]),
        ];
    }
}

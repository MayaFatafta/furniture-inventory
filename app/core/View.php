<?php
declare(strict_types=1);

// A controller supplies named values. The page template displays them inside a shared layout.

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layout/main'): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_ROOT . "/app/views/$view.php";
        $content = ob_get_clean();
        require APP_ROOT . "/app/views/$layout.php";
    }

    /** Navigation for each role, matching the sitemap (Figure 11). */
    public static function nav(): array
    {
        return match (Auth::role()) {
            Auth::MANAGER => [
                'dashboard' => 'Dashboard', 'products' => 'Products', 'categories' => 'Manage categories',
                'lowstock' => 'Low-stock alerts', 'counts_review' => 'Review counts',
                'requests_review' => 'Review adjustments', 'overdue' => 'Overdue requests', 'reports' => 'Reports','stock_audit' => 'Stock audit',
            ],
            Auth::CLERK => [
                'dashboard' => 'Dashboard', 'products' => 'Products', 'receive' => 'Movements',
                'my_requests' => 'My adjustment requests', 'lowstock' => 'Low-stock alerts',
                'count' => 'Submit count', 'my_counts' => 'My counts and decisions',
            ],
            Auth::ADMIN => ['dashboard' => 'Dashboard', 'accounts' => 'Administration'],
            default => [],
        };
    }

    /** Pages that highlight a parent nav item. */
    public static function navParent(string $page): string
    {
        return [
            'issue' => 'receive', 'my_movements' => 'receive', 'correction' => 'my_requests', 'writeoff' => 'my_requests',
            'product_edit' => 'products', 'product' => 'products', 'settings' => 'accounts', 'admin_audit' => 'accounts',
            'user_edit' => 'accounts', 'report_low' => 'reports', 'report_movements' => 'reports',
         
                    ][$page] ?? $page;
    }
}

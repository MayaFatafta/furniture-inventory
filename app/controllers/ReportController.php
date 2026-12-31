<?php
declare(strict_types=1);

// Use the same filters for the screen and the exported report.

final class ReportController
{
    public static function current(): void {
        self::show('current', 'reports');
    }
    public static function low(): void {
        self::show('low', 'report_low');
    }
    public static function movements(): void {
        self::show('movements', 'report_movements');
    }

    private static function show(string $report, string $page): void
    {
        $f = array_map(fn($k) => query($k), array_combine($k = ['q', 'category', 'stock', 'from', 'to', 'product', 'type'], $k));
        $export = query('export');
        if ($export === 'csv' || $export === 'pdf') {
            Audit::log(Auth::id(), 'Export ' . strtoupper($export), 'report', 0, 'Success', ReportService::title($report) . '; filters: ' . ReportService::describeFilters($report, $f));
            $export === 'csv' ? ReportService::exportCsv($report, $f, Auth::user()) : ReportService::exportPdf($report, $f, Auth::user());
            return;
        }
        // The screen shows 100 rows per page so a long history stays fast; CSV and PDF exports always contain every matching row (FR13).
        $per = 100;
        $pageNo = max(1, (int)(whole_number(query('p', '1')) ?? 1));
        if ($report === 'movements') {
            $total = ReportService::movementCount($f);
            $pages = max(1, (int)ceil($total / $per)); $pageNo = min($pageNo, $pages);
            $rows = ReportService::movements($f, $per, ($pageNo - 1) * $per);
        } else {
            $all = ReportService::rows($report, $f); $total = count($all);
            $pages = max(1, (int)ceil($total / $per)); $pageNo = min($pageNo, $pages);
            $rows = array_slice($all, ($pageNo - 1) * $per, $per);
        }
        View::render('manager/report', [
            'title' => 'Reports', 'report' => $report, 'page' => $page, 'f' => $f,
            'rows' => $rows, 'total' => $total, 'pageNo' => $pageNo, 'pages' => $pages, 'cols' => ReportService::columns($report),
            'categories' => ProductModel::categories(),
            'products' => Database::all('SELECT product_id, product_code, product_name, status FROM furniture_products ORDER BY product_name'),
        ]);
    }
}

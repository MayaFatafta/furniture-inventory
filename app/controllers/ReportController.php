<?php
declare(strict_types=1);

final class ReportController
{
    public static function current(): void { self::show('current', 'reports'); }
    public static function low(): void { self::show('low', 'report_low'); }
    public static function movements(): void { self::show('movements', 'report_movements'); }

    private static function show(string $report, string $page): void
    {
        $f = array_map(fn($k) => query($k), array_combine($k = ['q', 'category', 'stock', 'from', 'to', 'product', 'type'], $k));
        $export = query('export');
        if ($export === 'csv' || $export === 'pdf') {
            Audit::log(Auth::id(), 'Export ' . strtoupper($export), 'report', 0, 'Success', ReportService::title($report) . '; filters: ' . ReportService::describeFilters($report, $f));
            $export === 'csv' ? ReportService::exportCsv($report, $f, Auth::user()) : ReportService::exportPdf($report, $f, Auth::user());
            return;
        }
        View::render('manager/report', [
            'title' => 'Reports', 'report' => $report, 'page' => $page, 'f' => $f,
            'rows' => ReportService::rows($report, $f), 'cols' => ReportService::columns($report),
            'categories' => ProductModel::categories(),
            'products' => Database::all('SELECT product_id, product_code, product_name, status FROM furniture_products ORDER BY product_name'),
        ]);
    }
}

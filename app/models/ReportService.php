<?php
declare(strict_types=1);

// Choose the rows first. The column definitions then turn each row into values for the screen or export.

/** Low-Stock Monitoring and Inventory Reports (FR9-FR11, FR13). Screen and export use the same query. */
final class ReportService
{
    public static function current(array $f): array
    {
        $rows = ProductModel::search(['q' => $f['q'] ?? '', 'category' => $f['category'] ?? '', 'stock' => $f['stock'] ?? '']);
        return array_values(array_filter($rows, fn($r) => $r['status'] === 'Active'));
    }

    public static function low(array $f): array
    {
        return ProductModel::search(['q' => $f['q'] ?? '', 'category' => $f['category'] ?? '', 'stock' => 'low']);
    }

    /** FR11: complete history, including archived products and deactivated users. */
    public static function movements(array $f, ?int $limit = null, int $offset = 0): array
    {
        $sql = "SELECT m.*, p.product_code, p.product_name, p.status AS product_status, u.full_name AS recorded_by,
                       ar.request_id, ar.original_movement_id, rq.full_name AS requester,
                       pc.count_id, cs.full_name AS count_submitter
                FROM stock_movements m
                JOIN furniture_products p ON p.product_id = m.product_id
                JOIN users u ON u.user_id = m.recorded_by_user_id
                LEFT JOIN adjustment_requests ar ON ar.request_id = m.adjustment_request_id
                LEFT JOIN users rq ON rq.user_id = ar.requested_by_user_id
                LEFT JOIN count_decisions cd ON cd.decision_id = m.decision_id
                LEFT JOIN physical_counts pc ON pc.count_id = cd.count_id
                LEFT JOIN users cs ON cs.user_id = pc.submitted_by_user_id
                WHERE 1=1";
        $parameters = [];
        if (($f['from'] ?? '') !== '' && ($d = local_to_utc($f['from'] . 'T00:00'))) {
            $sql .= ' AND m.transaction_date >= ?';
            $parameters[] = $d;
        }
        if (($f['to'] ?? '') !== '' && ($d = local_to_utc($f['to'] . 'T23:59'))) { $sql .= ' AND m.transaction_date <= ?'; $parameters[] = gmdate('Y-m-d H:i:59', strtotime($d)); }
        if (($f['product'] ?? '') !== '') { $sql .= ' AND m.product_id = ?'; $parameters[] = (int)$f['product']; }
        if (in_array($f['type'] ?? '', ['Incoming', 'Outgoing', 'Adjustment'], true)) { $sql .= ' AND m.movement_type = ?'; $parameters[] = $f['type']; }
        $sql .= ' ORDER BY m.transaction_date DESC, m.movement_id DESC';
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        }
        return Database::all($sql, $parameters);
    }

    /** Number of movements matching the filters (for paging the on-screen report; exports always use every row). */
    public static function movementCount(array $f): int
    {
        $sql = 'SELECT COUNT(*) FROM stock_movements m WHERE 1=1';
        $parameters = [];
        if (($f['from'] ?? '') !== '' && ($d = local_to_utc($f['from'] . 'T00:00'))) {
            $sql .= ' AND m.transaction_date >= ?';
            $parameters[] = $d;
        }
        if (($f['to'] ?? '') !== '' && ($d = local_to_utc($f['to'] . 'T23:59'))) { $sql .= ' AND m.transaction_date <= ?'; $parameters[] = gmdate('Y-m-d H:i:59', strtotime($d)); }
        if (($f['product'] ?? '') !== '') { $sql .= ' AND m.product_id = ?'; $parameters[] = (int)$f['product']; }
        if (in_array($f['type'] ?? '', ['Incoming', 'Outgoing', 'Adjustment'], true)) { $sql .= ' AND m.movement_type = ?'; $parameters[] = $f['type']; }
        return (int)Database::value($sql, $parameters);
    }

    /** Who is responsible for a movement, as shown on screen and in exports. */
    public static function people(array $m): string
    {
        if ($m['request_id']) {
            return "{$m['requester']} / {$m['recorded_by']}";
        }
        if ($m['count_id']) {
            return "{$m['count_submitter']} / {$m['recorded_by']}";
        }
        return $m['recorded_by'];
    }

    /** Column definitions per report: header => row formatter. */
    public static function columns(string $report): array
    {
        return match ($report) {
            'current' => [
                'Code' => fn($r) => $r['product_code'], 'Product' => fn($r) => $r['product_name'],
                'Category' => fn($r) => $r['category_name'], 'Quantity' => fn($r) => $r['current_quantity'],
                'Minimum' => fn($r) => $r['minimum_stock_level'], 'Status' => fn($r) => stock_status($r),
            ],
            'low' => [
                'Code' => fn($r) => $r['product_code'], 'Product' => fn($r) => $r['product_name'],
                'Category' => fn($r) => $r['category_name'], 'Current' => fn($r) => $r['current_quantity'],
                'Minimum' => fn($r) => $r['minimum_stock_level'], 'Shortfall' => fn($r) => $r['minimum_stock_level'] - $r['current_quantity'],
            ],
            'movements' => [
                'Entry' => fn($r) => '#' . $r['movement_id'], 'Date' => fn($r) => fmt_dt($r['transaction_date'], 'd M Y H:i'),
                'Product' => fn($r) => $r['product_name'] . ($r['product_status'] === 'Archived' ? ' (archived)' : ''),
                'Type' => fn($r) => $r['movement_type'], 'Change' => fn($r) => ($r['quantity_change'] > 0 ? '+' : '') . $r['quantity_change'],
                'Clerk / Manager' => fn($r) => self::people($r), 'Reason or link' => fn($r) => $r['reason_or_reference'],
            ],
        };
    }

    public static function title(string $report): string
    {
        return ['current' => 'Current-stock report', 'low' => 'Low-stock report', 'movements' => 'Movement-history report'][$report];
    }

    /** Human-readable description of the filters for the export header (FR13). */
    public static function describeFilters(string $report, array $f): string
    {
        $parts = [];
        if (($f['q'] ?? '') !== '') {
            $parts[] = 'search "' . $f['q'] . '"';
        }
        if (($f['category'] ?? '') !== '') {
            $parts[] = 'category ' . Database::value('SELECT category_name FROM categories WHERE category_id=?', [(int)$f['category']]);
        }
        if (($f['stock'] ?? '') !== '' && $report === 'current') {
            $parts[] = 'stock status ' . $f['stock'];
        }
        if (($f['from'] ?? '') !== '') {
            $parts[] = 'from ' . $f['from'];
        }
        if (($f['to'] ?? '') !== '') {
            $parts[] = 'to ' . $f['to'];
        }
        if (($f['product'] ?? '') !== '') {
            $parts[] = 'product ' . Database::value('SELECT product_code FROM furniture_products WHERE product_id=?', [(int)$f['product']]);
        }
        if (($f['type'] ?? '') !== '') {
            $parts[] = 'type ' . $f['type'];
        }
        return $parts ? implode(', ', $parts) : 'none (all rows)';
    }

    public static function rows(string $report, array $f): array
    {
        return match ($report) {
            'current' => self::current($f), 'low' => self::low($f), 'movements' => self::movements($f),
        };
    }

    public static function exportCsv(string $report, array $f, array $user): void
    {
        $file = str_replace(' ', '-', strtolower(self::title($report))) . '-' . gmdate('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        echo self::csvText($report, $f, $user);
    }

    /** The whole CSV file: header lines, column names and every matching row. */
    public static function csvText(string $report, array $f, array $user): string
    {
        $rows = self::rows($report, $f);
        $columns = self::columns($report);
        $out = "\xEF\xBB\xBF"; // BOM so Excel reads UTF-8
        $out .= self::csvLine([self::title($report) . ' - ' . Settings::businessName()]);
        $out .= self::csvLine(['Filters: ' . self::describeFilters($report, $f)]);
        $out .= self::csvLine(['Generated by: ' . $user['full_name'] . ' (' . $user['role_name'] . ')']);
        $out .= self::csvLine(['Generated at: ' . fmt_dt(now_utc(), 'd M Y H:i') . ' ' . Settings::timeZone()]);
        $out .= self::csvLine(['Rows: ' . count($rows)]);
        $out .= "\n";
        $out .= self::csvLine(array_keys($columns));
        foreach ($rows as $r) {
            $out .= self::csvLine(array_map(fn($fn) => (string)$fn($r), array_values($columns)));
        }
        return $out;
    }

    /**
     * One CSV line (RFC 4180). Every cell goes through csvSafe() (titles and filter lines too, because the business
     * name and the search text are typed by users) and is always wrapped in double quotes, with inner double quotes
     * doubled. Quoting every cell means a comma or semicolon inside a value can never start a new cell, whatever list
     * separator the spreadsheet uses (OWASP: checking only the first character is not enough).
     */
    public static function csvLine(array $row): string
    {
        return implode(',', array_map(fn($v) => '"' . str_replace('"', '""', self::csvSafe((string)$v)) . '"', $row)) . "\n";
    }

    /**
     * Characters that make a spreadsheet treat a cell as a formula (OWASP "CSV Injection"):
     * = + - @, tab, carriage return, line feed, and the full-width forms of = + - @.
     */
    public const CSV_FORMULA_STARTS = ['=', '+', '-', '@', "\t", "\r", "\n", '＝', '＋', '－', '＠'];

    /**
     * DEF-07: stop spreadsheet formula injection from values typed by users (product names, references, reasons,
     * search text, business name). A cell that starts with one of CSV_FORMULA_STARTS gets a leading apostrophe,
     * so Excel, LibreOffice and Google Sheets show it as text. Plain numbers such as -3 or +4 (stock changes)
     * cannot run anything and are left as numbers. csvLine() then quotes the cell and doubles any double quotes.
     */
    public static function csvSafe(string $v): string
    {
        if ($v === '' || preg_match('/^[+-]?\d+(\.\d+)?$/', $v)) {
            return $v;
        }
        foreach (self::CSV_FORMULA_STARTS as $c) {
            if (str_starts_with($v, $c)) {
                return "'" . $v;
            }
        }
        return $v;
    }

    public static function exportPdf(string $report, array $f, array $user): void
    {
        $rows = self::rows($report, $f);
        $columns = self::columns($report);
        $widths = match ($report) {
            'current' => [70, 220, 120, 80, 80, 100],
            'low' => [70, 240, 120, 80, 80, 80],
            'movements' => [45, 85, 140, 70, 45, 150, 235],
        };
        $pdf = new SimplePdf();
        $pdf->heading(self::title($report) . ' - ' . Settings::businessName());
        $pdf->line('Filters: ' . self::describeFilters($report, $f));
        $pdf->line('Generated by ' . $user['full_name'] . ' (' . $user['role_name'] . ') on ' . fmt_dt(now_utc(), 'd M Y H:i') . ' ' . Settings::timeZone() . '. Rows: ' . count($rows) . '.');
        $pdf->gap();
        $data = [];
        foreach ($rows as $r) {
            $data[] = array_map(fn($fn) => (string)$fn($r), array_values($columns));
        }
        $pdf->table(array_keys($columns), $widths, $data);
        $file = str_replace(' ', '-', strtolower(self::title($report))) . '-' . gmdate('Ymd-His') . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        echo $pdf->output();
    }
}

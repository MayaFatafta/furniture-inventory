<?php
declare(strict_types=1);

/**
 * Minimal PDF writer for the report exports (A4 landscape, Helvetica, text tables).
 * Written for this project so the application has no third-party dependencies to install in XAMPP.
 */
final class SimplePdf
{
    private const W = 842.0, H = 595.0, M = 36.0;
    private array $pages = [];
    private string $cur = '';
    private float $y = 0;
    private int $pageNo = 0;
    private array $tableHead = [];

    public function __construct()
    {
        $this->newPage();
    }

    private function newPage(): void
    {
        if ($this->cur !== '') $this->pages[] = $this->cur;
        $this->pageNo++;
        $this->cur = '';
        $this->y = self::H - self::M;
        $this->text(self::W - self::M - 60, 20, 8, 'Page ' . $this->pageNo, false, 0.45);
    }

    private static function enc(string $s): string
    {
        $s = strtr($s, ['−' => '-', '–' => '-', '—' => '-', '’' => "'", '‘' => "'", '“' => '"', '”' => '"']);
        $s = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s) ?: preg_replace('/[^\x20-\x7E]/', '?', $s);
        return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }

    private static function width(string $s, float $size, bool $bold): float
    {
        return mb_strlen($s) * $size * ($bold ? 0.56 : 0.52);
    }

    private static function fit(string $s, float $w, float $size, bool $bold): string
    {
        if (self::width($s, $size, $bold) <= $w) return $s;
        $n = max(1, (int)floor($w / ($size * ($bold ? 0.56 : 0.52))) - 2);
        return mb_substr($s, 0, $n) . '..';
    }

    private function text(float $x, float $y, float $size, string $s, bool $bold = false, float $grey = 0.1): void
    {
        $font = $bold ? 'F2' : 'F1';
        $this->cur .= sprintf("BT %.3F g /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $grey, $font, $size, $x, $y, self::enc($s));
    }

    private function rect(float $x, float $y, float $w, float $h, float $grey): void
    {
        $this->cur .= sprintf("%.3F g %.2F %.2F %.2F %.2F re f\n", $grey, $x, $y, $w, $h);
    }

    private function hline(float $y): void
    {
        $this->cur .= sprintf("0.85 G 0.5 w %.2F %.2F m %.2F %.2F l S\n", self::M, $y, self::W - self::M, $y);
    }

    private function ensure(float $h): void
    {
        if ($this->y - $h < self::M) {
            $this->newPage();
            if ($this->tableHead) $this->drawHead(...$this->tableHead);
        }
    }

    public function heading(string $s): void
    {
        $this->ensure(24);
        $this->y -= 16;
        $this->text(self::M, $this->y, 15, $s, true);
        $this->y -= 8;
    }

    public function line(string $s): void
    {
        $this->ensure(14);
        $this->y -= 13;
        $this->text(self::M, $this->y, 9.5, self::fit($s, self::W - 2 * self::M, 9.5, false), false, 0.3);
    }

    public function gap(): void
    {
        $this->y -= 10;
    }

    private function drawHead(array $head, array $widths): void
    {
        $this->y -= 18;
        $this->rect(self::M, $this->y - 5, self::W - 2 * self::M, 18, 0.93);
        $x = self::M + 4;
        foreach ($head as $i => $h) {
            $this->text($x, $this->y, 8.5, self::fit($h, $widths[$i] - 6, 8.5, true), true, 0.25);
            $x += $widths[$i];
        }
        $this->y -= 5;
    }

    public function table(array $head, array $widths, array $rows): void
    {
        $this->tableHead = [$head, $widths];
        $this->ensure(40);
        $this->drawHead($head, $widths);
        if (!$rows) {
            $this->y -= 16;
            $this->text(self::M + 4, $this->y, 9, 'No rows match these filters.', false, 0.4);
        }
        foreach ($rows as $row) {
            $this->ensure(16);
            $this->y -= 15;
            $x = self::M + 4;
            foreach ($row as $i => $cell) {
                $this->text($x, $this->y, 8.5, self::fit($cell, $widths[$i] - 6, 8.5, false));
                $x += $widths[$i];
            }
            $this->hline($this->y - 5);
        }
        $this->tableHead = [];
    }

    public function output(): string
    {
        $pages = $this->pages;
        $pages[] = $this->cur;
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $kids = [];
        $n = 5;
        foreach ($pages as $content) {
            $objs[$n] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
            $objs[$n + 1] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.0F %.0F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', self::W, self::H, $n);
            $kids[] = ($n + 1) . ' 0 R';
            $n += 2;
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $i => $body) {
            $offsets[$i] = strlen($out);
            $out .= "$i 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) $out .= sprintf("%010d 00000 n \n", $o);
        $out .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
        return $out;
    }
}

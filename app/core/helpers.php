<?php
declare(strict_types=1);

// Small reusable functions for forms, links, dates and safe HTML output.

/** Escape output for HTML. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid form token. Go back, reload the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function query(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

/** Strict whole-number parsing; returns null when the text is not a whole number. */
function whole_number(string $text): ?int
{
    return preg_match('/^-?\d{1,9}$/', $text) ? (int)$text : null;
}

function now_utc(): string
{
    return gmdate('Y-m-d H:i:s');
}

/** Format a stored UTC timestamp in the configured report time zone. */
function fmt_dt(?string $utc, string $format = 'D d M Y, H:i'): string
{
    if ($utc === null || $utc === '') {
        return '—';
    }
    $d = new DateTime($utc, new DateTimeZone('UTC'));
    $d->setTimezone(new DateTimeZone(Settings::timeZone()));
    return $d->format($format);
}

/** Convert a local (report time zone) datetime-local value to UTC for storage. */
function local_to_utc(string $local): ?string
{
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $local, new DateTimeZone(Settings::timeZone()));
    if (!$d) {
        return null;
    }
    $d->setTimezone(new DateTimeZone('UTC'));
    return $d->format('Y-m-d H:i:s');
}

function local_now_input(): string
{
    return (new DateTime('now', new DateTimeZone(Settings::timeZone())))->format('Y-m-d\TH:i');
}

/** Human-readable waiting time for FR29. */
function age_text(string $utc): string
{
    $secs = time() - (new DateTime($utc, new DateTimeZone('UTC')))->getTimestamp();
    if ($secs < 3600) {
        return max(1, intdiv($secs, 60)) . ' min';
    }
    if ($secs < 86400) {
        return intdiv($secs, 3600) . ' h';
    }
    return intdiv($secs, 86400) . ' d';
}

function age_days(string $utc): float
{
    return (time() - (new DateTime($utc, new DateTimeZone('UTC')))->getTimestamp()) / 86400;
}

function signed(int $n): string
{
    return $n > 0 ? '+' . $n : ($n < 0 ? '−' . abs($n) : '0');
}

function status_badge(string $status): string
{
    $map = ['Pending' => 'pe', 'Approved' => 'ok', 'Rejected' => 're', 'Stale' => 'st', 'Requires recount' => 'st',
            'Active' => 'ok', 'Inactive' => 'ar', 'Archived' => 'ar', 'Low stock' => 'lo', 'In stock' => 'ok',
            'Success' => 'ok', 'Denied' => 're', 'Out of stock' => 're'];
    return '<span class="b ' . ($map[$status] ?? 'ar') . '">' . e($status) . '</span>';
}

function stock_status(array $p): string
{
    if ($p['status'] === 'Archived') {
        return 'Archived';
    }
    if ((int)$p['current_quantity'] < (int)$p['minimum_stock_level']) {
        return 'Low stock'; // FR19: strictly below
    }
    return 'In stock';
}

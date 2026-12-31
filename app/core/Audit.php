<?php
declare(strict_types=1);

// Save a history entry showing who performed an action and what happened.

final class Audit
{
    /** Entity types shown in the Store Manager's inventory audit; the rest belong to the Administrator. */
    public const INVENTORY = ['product', 'category', 'movement', 'count', 'request', 'report'];
    public const ADMIN = ['user', 'setting', 'signin'];

    public static function log(int $userId, string $action, string $entityType, int $entityId,
                               string $outcome = 'Success', string $details = ''): void
    {
        Database::run(
            'INSERT INTO audit_records (user_id, action, entity_type, entity_id, outcome, details, recorded_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $action, $entityType, $entityId, $outcome, mb_substr($details, 0, 255), now_utc()]
        );
    }

    public static function list(array $types, array $f): array
    {
        $in = implode(',', array_fill(0, count($types), '?'));
        $sql = "SELECT a.*, u.full_name, r.role_name FROM audit_records a
                JOIN users u ON u.user_id = a.user_id JOIN roles r ON r.role_id = u.role_id
                WHERE a.entity_type IN ($in)";
        $p = $types;
        if (($f['outcome'] ?? '') !== '') { $sql .= ' AND a.outcome = ?'; $p[] = $f['outcome']; }
        if (($f['type'] ?? '') !== '' && in_array($f['type'], $types, true)) { $sql .= ' AND a.entity_type = ?'; $p[] = $f['type']; }
        $sql .= ' ORDER BY a.recorded_at DESC, a.audit_id DESC LIMIT 200';
        return Database::all($sql, $p);
    }
}

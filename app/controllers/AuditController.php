<?php
declare(strict_types=1);

// Show the inventory audit trail to authorised users.

final class AuditController
{
    public static function inventory(): void
    {
        $f = ['outcome' => query('outcome'), 'type' => query('type')];
        View::render('shared/audit', ['title' => 'Stock audit', 'heading' => 'Inventory audit', 'page' => 'stock_audit',
            'sub' => 'Read-only record of product, movement, count, request and report actions, including denied attempts.',
            'rows' => Audit::list(Audit::INVENTORY, $f), 'types' => Audit::INVENTORY, 'f' => $f, 'tabs' => false]);
    }
}

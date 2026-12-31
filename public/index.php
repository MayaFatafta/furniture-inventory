<?php
declare(strict_types=1);

// Read the route table from left to right. Each page selects a controller, a method, allowed roles and an audit category.

/**
 * Front controller (Request Handling component, Figure 8). Every request comes through here:
 * the route table names the controller action, the roles allowed and the audit entity for denials.
 */
require dirname(__DIR__) . '/app/core/bootstrap.php';

const M = Auth::MANAGER, C = Auth::CLERK, A = Auth::ADMIN;

$routes = [
    // page               => [controller, action, allowed roles (null = public), audit entity]
    'signin'              => ['AuthController', 'signin', null, 'signin'],
    'change_password'     => ['AuthController', 'changePassword', [M, C, A], 'user'],
    'signout'             => ['AuthController', 'signout', [M, C, A], 'signin'],
    'dashboard'           => ['DashboardController', 'index', [M, C, A], 'page'],
    'dismiss_popup'       => ['DashboardController', 'dismissPopup', [M, C], 'page'],
    'products'            => ['ProductController', 'index', [M, C], 'product'],
    'product'             => ['ProductController', 'show', [M, C], 'product'],
    'product_edit'        => ['ProductController', 'edit', [M], 'product'],
    'product_action'      => ['ProductController', 'action', [M], 'product'],
    'categories'          => ['ProductController', 'categories', [M], 'category'],
    'lowstock'            => ['ProductController', 'lowStock', [M, C], 'product'],
    'receive'             => ['StockController', 'receive', [C], 'movement'],
    'issue'               => ['StockController', 'issue', [C], 'movement'],
    'my_movements'        => ['StockController', 'mine', [C], 'movement'],
    'count'               => ['CountController', 'submit', [C], 'count'],
    'my_counts'           => ['CountController', 'mine', [C], 'count'],
    'counts_review'       => ['CountController', 'review', [M], 'count'],
    'correction'          => ['RequestController', 'correction', [C], 'request'],
    'writeoff'            => ['RequestController', 'writeOff', [C], 'request'],
    'my_requests'         => ['RequestController', 'mine', [C], 'request'],
    'requests_review'     => ['RequestController', 'review', [M], 'request'],
    'overdue'             => ['DashboardController', 'overdue', [M], 'request'],
    'reports'             => ['ReportController', 'current', [M], 'report'],    'report_low'          => ['ReportController', 'low', [M], 'report'],
    'report_movements'    => ['ReportController', 'movements', [M], 'report'],
    'stock_audit'         => ['AuditController', 'inventory', [M], 'report'],
    'accounts'            => ['AdminController', 'accounts', [A], 'user'],
    'user_edit'           => ['AdminController', 'editUser', [A], 'user'],
    'settings'            => ['AdminController', 'settings', [A], 'setting'],
    'admin_audit'         => ['AdminController', 'audit', [A], 'user'],
];

$page = query('page', Auth::user() ? 'dashboard' : 'signin');
// Apply the restriction to every route, including direct links and form submissions.
if (!empty(Auth::user()['must_change_password']) && !in_array($page, ['change_password', 'signout'], true)) {
    redirect('change_password');
}
if (!isset($routes[$page])) {
    http_response_code(404);
    $page = Auth::user() ? 'dashboard' : 'signin';
}
[$controller, $action, $roles, $entity] = $routes[$page];

// Check permission before calling the controller.
if ($roles !== null) {
    Auth::requireRole($roles, 'Open ' . str_replace('_', ' ', $page), $entity);
}
if (is_post()) {
    csrf_check();
}

try {
    // For example, receive runs StockController::receive().
    $controller::$action();
} catch (BusinessRuleException $ex) {
    // A broken rule never leaves partial changes: the transaction has already rolled back.
    flash('err', $ex->getMessage());
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('dashboard')));
} catch (PDOException $ex) {
    error_log((string)$ex);
    flash('err', 'The database refused the change, so nothing was saved. ' .
        ($ex->getCode() === '23000' ? 'It would have broken a database rule (duplicate or invalid link).' : 'Please try again.'));
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('dashboard')));
}

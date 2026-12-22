<?php
declare(strict_types=1);

final class StockController
{
    public static function receive(): void { self::form('Incoming'); }
    public static function issue(): void { self::form('Outgoing'); }

    private static function form(string $type): void
    {
        $page = $type === 'Incoming' ? 'receive' : 'issue';
        $old = [];
        if (is_post()) {
            $old = $_POST;
            try {
                $id = StockService::record((int)post('product_id'), Auth::id(), $type, post('quantity'), post('date'), post('reference'));
                flash('ok', ($type === 'Incoming' ? 'Receipt' : 'Issue') . " saved as movement #$id.");
                redirect($page);
            } catch (BusinessRuleException $ex) {
                flash('err', $ex->getMessage());
            }
        }
        View::render('clerk/movement_form', [
            'title' => 'Movements', 'type' => $type, 'page' => $page, 'old' => $old,
            'products' => ProductModel::activeOptions(), 'selected' => (int)($old['product_id'] ?? query('product')),
        ]);
    }

    public static function mine(): void
    {
        View::render('clerk/my_movements', ['title' => 'Movements', 'rows' => StockService::ownMovements(Auth::id())]);
    }
}

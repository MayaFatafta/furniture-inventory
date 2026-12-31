<?php
declare(strict_types=1);

// A receipt and an issue use the same form. The controller chooses the direction and sends the form data to StockService.

final class StockController
{
    public static function receive(): void {
        self::form('Incoming');
    }
    public static function issue(): void {
        self::form('Outgoing');
    }

    private static function form(string $type): void
    {
        if ($type === 'Incoming') {
            $page = 'receive';
            $label = 'Receipt';
        } else {
            $page = 'issue';
            $label = 'Issue';
        }

        // A visitor opening the form has no previous answers.
        $old = [];

        if (is_post()) {
            // Keep the answers so the clerk can correct a mistake without retyping everything.
            $old = $_POST;
            $productId = (int) post('product_id');
            $clerkId = Auth::id();
            $quantity = post('quantity');
            $date = post('date');
            $reference = post('reference');

            try {
                // Let the service check the values and save the movement.
                $id = StockService::record(
                    $productId, $clerkId, $type, $quantity, $date, $reference
                );
                flash('ok', "$label saved as movement #$id.");
                redirect($page);
            } catch (BusinessRuleException $error) {
                flash('err', $error->getMessage());
            }
        }
        View::render('clerk/movement_form', [
            'title' => 'Movements',
            'type' => $type,
            'page' => $page,
            'old' => $old,
            'products' => ProductModel::activeOptions(),
            'selected' => (int)($old['product_id'] ?? query('product')),
        ]);
    }

    public static function mine(): void
    {
        View::render('clerk/my_movements', ['title' => 'Movements', 'route' => 'my_movements']
            + StockService::movementPage(Auth::id(), (int)query('pg', '1')));
    }
}

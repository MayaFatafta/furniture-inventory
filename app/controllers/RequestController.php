<?php
declare(strict_types=1);

// A correction refers to a previous movement. A write-off refers to a product and a quantity.

final class RequestController
{
    public static function correction(): void
    {
        $movementId = (int)(post('movement_id') ?: query('movement'));
        if (is_post()) {
            try {
                $clerkId = Auth::id();
                $correctQuantity = post('correct');
                $reasonCode = post('reason_code');
                $explanation = post('explanation');

                // The clerk enters the correct total. The service works out the difference.
                $id = RequestService::submitCorrection(
                    $clerkId, $movementId, $correctQuantity, $reasonCode, $explanation
                );
                flash('ok', "Correction request #$id submitted. Stock stays the same until a Store Manager decides.");
                redirect('my_requests');
            } catch (BusinessRuleException $error) {
                flash('err', $error->getMessage());
            }
        }
        $selected = $movementId > 0 ? StockService::correctable(Auth::id(), $movementId) : null;
        if (!$selected && $movementId > 0 && !is_post()) {
            flash('err', 'This entry is unavailable for correction.');
        }
        $list = $selected ? [] : StockService::movementPage(Auth::id(), (int)query('pg', '1'), true);
        View::render('clerk/correction', ['title' => 'My adjustment requests', 'route' => 'correction', 'm' => $selected] + $list);
    }

    public static function writeOff(): void
    {
        if (is_post()) {
            try {
                $clerkId = Auth::id();
                $productId = (int) post('product_id');
                $quantity = post('quantity');
                $reasonCode = post('reason_code');
                $explanation = post('explanation');

                $id = RequestService::submitWriteOff(
                    $clerkId, $productId, $quantity, $reasonCode, $explanation
                );
                flash('ok', "Write-off request #$id submitted. Stock stays the same until a Store Manager decides.");
                redirect('my_requests');
            } catch (BusinessRuleException $error) {
                flash('err', $error->getMessage());
            }
        }
        View::render('clerk/writeoff', ['title' => 'My adjustment requests', 'products' => ProductModel::activeOptions(), 'selected' => (int)post('product_id')]);
    }

    public static function mine(): void
    {
        View::render('clerk/my_requests', ['title' => 'My adjustment requests', 'rows' => RequestService::mine(Auth::id())]);
    }

    public static function review(): void
    {
        if (is_post()) {
            $status = RequestService::decide((int)post('id'), Auth::id(), post('decision'), post('reason'));
            flash($status === 'Stale' ? 'err' : 'ok', match ($status) {
                'Approved' => 'Request approved and one linked adjustment posted.',
                'Rejected' => 'Request rejected. Stock is unchanged.',
                'Stale' => 'Stock changed after this request was submitted, so it was marked Stale. No movement was created.',
            });
            redirect('requests_review');
        }
        View::render('manager/requests_review', ['title' => 'Review adjustments', 'pending' => RequestService::pending(), 'recent' => RequestService::recent()]);
    }
}

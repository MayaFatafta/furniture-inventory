<?php
declare(strict_types=1);

final class RequestController
{
    public static function correction(): void
    {
        $movementId = (int)(post('movement_id') ?: query('movement'));
        if (is_post()) {
            try {
                $id = RequestService::submitCorrection(Auth::id(), $movementId, post('correct'), post('reason_code'), post('explanation'));
                flash('ok', "Correction request #$id submitted. Stock stays the same until a Store Manager decides.");
                redirect('my_requests');
            } catch (BusinessRuleException $ex) {
                flash('err', $ex->getMessage());
            }
        }
        $own = StockService::ownMovements(Auth::id(), 100);
        $selected = null;
        foreach ($own as $m) if ((int)$m['movement_id'] === $movementId) $selected = $m;
        View::render('clerk/correction', ['title' => 'My adjustment requests', 'own' => $own, 'm' => $selected]);
    }

    public static function writeOff(): void
    {
        if (is_post()) {
            try {
                $id = RequestService::submitWriteOff(Auth::id(), (int)post('product_id'), post('quantity'), post('reason_code'), post('explanation'));
                flash('ok', "Write-off request #$id submitted. Stock stays the same until a Store Manager decides.");
                redirect('my_requests');
            } catch (BusinessRuleException $ex) {
                flash('err', $ex->getMessage());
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

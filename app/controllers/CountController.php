<?php
declare(strict_types=1);

// The clerk records a physical count. A separate manager action decides what happens to it.

final class CountController
{
    public static function submit(): void
    {
        if (is_post()) {
            try {
                $productId = (int) post('product_id');
                $clerkId = Auth::id();
                $counted = post('counted');
                $note = post('note');

                // Save what the clerk saw on the shelf. The manager reviews it later.
                $id = CountService::submit($productId, $clerkId, $counted, $note);
                flash('ok', "Count #$id submitted. Stock does not change until a Store Manager approves it.");
                redirect('my_counts');
            } catch (BusinessRuleException $error) {
                flash('err', $error->getMessage());
            }
        }
        View::render('clerk/count', ['title' => 'Submit count', 'products' => ProductModel::activeOptions(), 'selected' => (int)(post('product_id') ?: query('product'))]);
    }

    public static function mine(): void
    {
        View::render('clerk/my_counts', ['title' => 'My counts and decisions', 'rows' => CountService::mine(Auth::id())]);
    }

    public static function review(): void
    {
        if (is_post()) {
            $status = CountService::decide((int)post('id'), Auth::id(), post('decision'), post('reason'));
            flash($status === 'Requires recount' ? 'err' : 'ok', match ($status) {
                'Approved' => 'Count approved. Any non-zero difference was posted as one linked adjustment.',
                'Rejected' => 'Count rejected. Stock is unchanged.',
                'Requires recount' => 'Stock changed after this count was submitted, so it now requires a recount. No adjustment was made.',
            });
            redirect('counts_review');
        }
        View::render('manager/counts_review', ['title' => 'Review counts', 'pending' => CountService::pending(), 'recent' => CountService::recent()]);
    }
}

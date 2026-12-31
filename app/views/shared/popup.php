<?php /** FR23 low-stock popup, shared by Manager and Clerk dashboards. Expects $low and $showPopup. */ ?>
<?php if ($low): ?>
<div class="warn"><b>Low-stock alert: <?= count($low) ?> product<?= count($low) === 1 ? '' : 's' ?> below minimum.</b>
    <?= e(implode(', ', array_slice(array_column($low, 'product_name'), 0, 3))) ?><?= count($low) > 3 ? ' and others' : '' ?> need attention.
    <a class="link" href="<?= e(url('lowstock')) ?>">View all low-stock alerts</a>
</div>
<?php endif; ?>
<?php if ($showPopup): ?>
<div class="shade">
</div>
<div class="modal" role="dialog" aria-modal="true" aria-labelledby="popup-title">
    <h3 id="popup-title">Low-stock alert</h3>
    <p class="sub"><?= count($low) ?> active product<?= count($low) === 1 ? ' is' : 's are' ?> below the minimum stock level.</p>
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="num">Current</th>
                    <th class="num">Minimum</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($low as $p): ?>
                <tr>
                    <td data-l="Product"><span><?= e($p['product_name']) ?> <span class="muted"><?= e($p['product_code']) ?></span></span></td>
                    <td data-l="Current" class="num"><span><?= (int)$p['current_quantity'] ?></span></td>
                    <td data-l="Minimum" class="num"><span><?= (int)$p['minimum_stock_level'] ?></span></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <form method="post" action="<?= e(url('dismiss_popup')) ?>" class="actions" style="margin-top:14px"><?= csrf_field() ?>
        <button class="btn p" name="next" value="lowstock">View all low-stock alerts</button><button class="btn" name="next" value="dashboard">Close</button>
    </form>
    <p class="sub" style="margin:6px 0 0">Closing hides this popup for this session. The alert link stays on your dashboard.</p>
</div>
<?php endif; ?>

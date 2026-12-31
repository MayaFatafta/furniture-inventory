<?php if ($number > 1 || $older): ?>
<nav aria-label="Movement history">
    <?php if ($number > 1): ?><a class="btn sm" href="<?= e(url($route, ['pg' => $number - 1])) ?>">Newer entries</a><?php endif; ?>
    Page <?= (int)$number ?>
    <?php if ($older): ?><a class="btn sm" href="<?= e(url($route, ['pg' => $number + 1])) ?>">Older entries</a><?php endif; ?>
</nav>
<?php endif; ?>

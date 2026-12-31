<?php $u = Auth::user(); $nav = empty($u['must_change_password']) ? View::nav() : [];
$nav['change_password'] = 'Change password';
 $active = View::navParent(query('page', 'dashboard')); ?>
<!DOCTYPE html>
<html lang="en">
    <head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= e($title ?? 'Inventory') ?> · <?= e(Settings::businessName()) ?></title>
        <link rel="stylesheet" href="assets/app.css">
    </head>
    <body>
        <div class="side">
            <div class="brand"><b><?= e(strtoupper(Settings::businessName())) ?></b><span>Furniture inventory</span>
            </div>
            <?php foreach ($nav as $p => $label): ?><a href="<?= e(url($p)) ?>" class="<?= $active === $p ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
            <form class="so" method="post" action="<?= e(url('signout')) ?>"><?= csrf_field() ?><button type="submit">Sign out</button>
            </form>
        </div>
        <div class="mbar">
            <div class="top"><b><?= e(strtoupper(Settings::businessName())) ?></b><span class="menu">&#9776; Menu</span>
            </div>
            <nav>
                <?php foreach ($nav as $p => $label): ?><a href="<?= e(url($p)) ?>" class="<?= $active === $p ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
                <form class="inline" method="post" action="<?= e(url('signout')) ?>"><?= csrf_field() ?><button type="submit">Sign out</button>
                </form>
            </nav>
        </div>
        <div class="head">
            <h1><?= e($title ?? '') ?></h1><span class="role who"><b><?= e($u['full_name'] ?? '') ?></b><?= e($u['role_name'] ?? '') ?></span>
        </div>
        <div class="main">
            <?php foreach (take_flashes() as [$type, $msg]): ?>
            <div class="flash <?= e($type) ?>"><?= e($msg) ?>
            </div><?php endforeach; ?>
            <?= $content ?>
        </div>
        <script src="assets/app.js"></script>
    </body>
</html>

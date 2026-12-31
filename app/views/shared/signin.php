<div class="signin">
    <div class="brand"><b><?= e(Settings::businessName()) ?></b><span>Furniture inventory and stock management</span>
    </div>
    <div class="card">
        <?php foreach (take_flashes() as [$type, $msg]): ?>
        <div class="flash <?= e($type) ?>"><?= e($msg) ?>
        </div><?php endforeach; ?>
        <?php if ($error): ?>
        <div class="flash err"><?= e($error) ?>
        </div><?php endif; ?>
        <h2>Sign in</h2>
        <p class="sub">Use your individual account. Your role decides what you can see and do.</p>
        <form method="post" action="<?= e(url('signin')) ?>"><?= csrf_field() ?>
            <div class="f"><label for="email">Email</label><input id="email" name="email" type="email" required autofocus value="<?= e($email) ?>">
            </div>
            <div class="f"><label for="password">Password</label><input id="password" name="password" type="password" required>
            </div>
            <button class="btn p" type="submit" style="width:100%">Sign in</button>
        </form>
        <p class="muted">Forgotten your password? Ask the Administrator to reset it.</p>
    </div>
</div>

<form method="post" action="<?= e(url('change_password')) ?>" class="card" style="max-width:540px">
    <?= csrf_field() ?>
    <?php if ($required): ?>
        <h2>Replace your temporary password</h2>
        <p>Your administrator reset your password. Choose a new one before continuing.</p>
    <?php else: ?>
        <h2>Choose a new password</h2>
    <?php endif; ?>
    <div class="f">
        <label for="current_password"><?= $required ? 'Temporary password' : 'Current password' ?></label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
    </div>
    <div class="f">
        <label for="new_password">New password</label>
        <input id="new_password" name="new_password" type="password" autocomplete="new-password" required minlength="8" aria-describedby="rules">
        <small id="rules">Use at least 8 characters and at most 72 bytes. Choose a different password.</small>
    </div>
    <div class="f">
        <label for="confirm_password">Confirm new password</label>
        <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
    </div>
    <p>Changing your password signs you out on other devices.</p>
    <button type="submit" class="btn p">Save password</button>
    <?php if (!$required): ?><a class="btn" href="<?= e(url('dashboard')) ?>">Cancel</a><?php endif; ?>
</form>

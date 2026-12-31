<?php $tab = 'accounts'; ?>
<h2><?= $id ? 'Edit account' : 'Add account' ?></h2>
<p class="sub">Each account belongs to one person and has exactly one role.</p>
<?php require __DIR__ . '/tabs.php'; ?>
<form method="post" class="card" style="max-width:860px"><?= csrf_field() ?>
    <div class="grid g2">
        <div class="f"><label for="full_name">Full name</label><input id="full_name" name="full_name" required value="<?= e($u['full_name'] ?? '') ?>">
        </div>
        <div class="f"><label for="email">Email</label><input id="email" name="email" type="email" required value="<?= e($u['email'] ?? '') ?>">
        </div>
        <div class="f"><label for="role_id">Role</label>
            <select id="role_id" name="role_id"><?php foreach ($roles as $r): ?>
                <option value="<?= (int)$r['role_id'] ?>" <?= ($u['role_id'] ?? 3) == $r['role_id'] ? 'selected' : '' ?>><?= e($r['role_name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="f"><label for="account_status">Status</label>
            <select id="account_status" name="account_status"><?php foreach (['Active', 'Inactive'] as $s): ?>
                <option <?= ($u['account_status'] ?? 'Active') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="f"><label for="password"><?= $id ? 'New password (leave blank to keep)' : 'Temporary password' ?></label><input id="password" name="password" type="password" minlength="8" <?= $id ? '' : 'required' ?> autocomplete="new-password">
        </div>
    </div><button class="btn p">Save account</button><a class="btn" href="<?= e(url('accounts')) ?>">Cancel</a>
</form>

<h2><?= e($heading) ?></h2>
<p class="sub"><?= e($sub) ?></p>
<?php if ($tabs): ?>
<div class="tabs"><a href="<?= e(url('accounts')) ?>">User accounts</a><a href="<?= e(url('settings')) ?>">Settings</a><a class="on" href="<?= e(url('admin_audit')) ?>">Admin audit</a>
</div><?php endif; ?>
<form class="filters" method="get"><input type="hidden" name="page" value="<?= e($page) ?>">
    <div class="f"><label for="type">Area</label>
        <select id="type" name="type">
            <option value="">All areas</option><?php foreach ($types as $t): ?>
            <option <?= $f['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="f"><label for="outcome">Outcome</label>
        <select id="outcome" name="outcome">
            <option value="">All outcomes</option>
            <option <?= $f['outcome'] === 'Success' ? 'selected' : '' ?>>Success</option>
            <option <?= $f['outcome'] === 'Denied' ? 'selected' : '' ?>>Denied</option>
        </select>
    </div>
    <button class="btn p">Filter</button>
</form>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>When</th>
                <th>User</th>
                <th>Action</th>
                <th>Area</th>
                <th>Record</th>
                <th>Outcome</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="7" class="empty">No audit records match.</td>
            </tr><?php endif; ?>
            <?php foreach ($rows as $a): ?>
            <tr>
                <td data-l="When"><?= e(fmt_dt($a['recorded_at'], 'd M Y H:i')) ?></td>
                <td data-l="User"><?= e($a['full_name']) ?> <span class="muted">#<?= (int)$a['user_id'] ?> <?= e($a['role_name']) ?></span></td>
                <td data-l="Action"><?= e($a['action']) ?></td>
                <td data-l="Area"><?= e($a['entity_type']) ?></td>
                <td data-l="Record"><?= $a['entity_id'] ? '#' . (int)$a['entity_id'] : '—' ?></td>
                <td data-l="Outcome"><?= status_badge($a['outcome']) ?></td>
                <td data-l="Details"><?= e($a['details']) ?></td>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="muted">Showing the latest <?= count($rows) ?> records. This view is read-only.</p>

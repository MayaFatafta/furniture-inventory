<h2>Administrator workspace</h2>
<p class="sub">Manage accounts, roles and settings. Inventory actions are not available to this role.</p>
<div class="grid g3">
    <div class="card kpi">Active accounts<b><?= (int)$users['active'] ?></b>
    </div>
    <div class="card kpi">Inactive accounts<b><?= (int)$users['inactive'] ?></b>
    </div>
    <div class="card kpi">Report time zone<b style="font-size:20px"><?= e(Settings::timeZone()) ?></b>
    </div>
</div>
<?php if ($alerts): ?>
<div class="card" role="alert" style="border-left:4px solid #b42318">
    <h3>Security alert: accounts locked after repeated wrong passwords</h3>
    <p class="sub">Shown for 7 days. If you do not recognise these attempts, check with the user and consider resetting the password.</p>
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>When</th>
                    <th>Account</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($alerts as $a): ?>
                <tr>
                    <td data-l="When"><?= e(fmt_dt($a['recorded_at'], 'd M H:i')) ?></td>
                    <td data-l="Account"><?= e($a['full_name']) ?> (<?= e($a['email']) ?>)</td>
                    <td data-l="Details"><?= e($a['details']) ?></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p><a class="btn sm" href="<?= e(url('accounts')) ?>">Open user accounts</a></p>
</div><?php endif; ?>
<div class="card">
    <h3>Administration</h3><a class="btn p" href="<?= e(url('accounts')) ?>">User accounts</a><a class="btn" href="<?= e(url('settings')) ?>">Application settings</a><a class="btn" href="<?= e(url('admin_audit')) ?>">Admin audit</a>
</div>
<div class="card">
    <h3>Latest account, settings and sign-in activity</h3>
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>When</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Outcome</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($recent, 0, 6) as $a): ?>
                <tr>
                    <td data-l="When"><?= e(fmt_dt($a['recorded_at'], 'd M H:i')) ?></td>
                    <td data-l="User"><?= e($a['full_name']) ?></td>
                    <td data-l="Action"><?= e($a['action']) ?></td>
                    <td data-l="Outcome"><?= status_badge($a['outcome']) ?></td>
                    <td data-l="Details"><?= e($a['details']) ?></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

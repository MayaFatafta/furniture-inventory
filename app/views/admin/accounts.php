<?php $tab = 'accounts'; ?>
<h2>User accounts</h2>
<p class="sub">One fixed role per account. Deactivation blocks access and keeps history; only unused inactive accounts can be deleted.</p>
<?php require __DIR__ . '/tabs.php'; ?>
<p><a class="btn p" href="<?= e(url('user_edit')) ?>">Add user</a></p>
<div class="tw">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>Email</th>
                <th>Assigned role</th>
                <th>Status</th>
                <th>Admin actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $u): $self = (int)$u['user_id'] === Auth::id(); ?>
            <tr>
                <td data-l="#"><?= (int)$u['user_id'] ?></td>
                <td data-l="Name"><?= e($u['full_name']) ?></td>
                <td data-l="Email"><?= e($u['email']) ?></td>
                <td data-l="Role"><?= e($u['role_name']) ?></td>
                <td data-l="Status"><?= status_badge($u['account_status']) ?><?php $lockLeft = LoginThrottle::remainingSeconds($u); if ($lockLeft > 0): ?> <span class="b re">Locked <?= (int)ceil($lockLeft / 60) ?> min</span><?php endif; ?></td>
                <td data-l="Actions"><a class="btn sm" href="<?= e(url('user_edit', ['id' => $u['user_id']])) ?>">Edit</a>
                <?php if ($lockLeft > 0 || (int)($u['failed_sign_ins'] ?? 0) > 0): ?>
                <form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['user_id'] ?>"><button class="btn sm" name="do" value="unlock">Clear sign-in lock</button>
                </form><?php endif; ?>
                <?php if (!$self): ?>
                <form class="inline" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['user_id'] ?>">
                    <?php if ($u['account_status'] === 'Active'): ?><button class="btn sm" name="do" value="deactivate">Deactivate</button><?php else: ?><button class="btn sm" name="do" value="activate">Activate</button><button class="btn sm d" name="do" value="delete">Delete</button><?php endif; ?>
                </form><?php endif; ?></td>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>

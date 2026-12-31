<?php $tab = 'settings'; ?>
<h2>Application settings</h2>
<p class="sub">Only the Administrator can change these settings.</p>
<?php require __DIR__ . '/tabs.php'; ?>
<form method="post" class="card" style="max-width:860px"><?= csrf_field() ?>
    <h3>Business details</h3>
    <div class="grid g2">
        <div class="f"><label for="business_name">Business display name</label><input id="business_name" name="business_name" required maxlength="100" value="<?= e(Settings::businessName()) ?>">
        </div>
        <div class="f"><label for="report_time_zone">Report time zone</label>
            <select id="report_time_zone" name="report_time_zone"><?php foreach ($zones as $z): ?>
                <option <?= Settings::timeZone() === $z ? 'selected' : '' ?>><?= e($z) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="f"><label for="review_age_days">Highlight reviews waiting longer than (days)</label><input id="review_age_days" name="review_age_days" inputmode="numeric" value="<?= e(Settings::get('review_age_days', '2')) ?>">
        </div>
    </div>
    <h3>Security</h3>
    <div class="grid g2">
        <div class="f"><label for="idle_timeout_minutes">Sign users out after this many minutes without activity</label><input id="idle_timeout_minutes" name="idle_timeout_minutes" inputmode="numeric" value="<?= (int)Settings::idleTimeoutMinutes() ?>"><small class="muted">Between <?= Settings::IDLE_MIN ?> and <?= Settings::IDLE_MAX ?>. Default <?= Settings::IDLE_DEFAULT ?>.</small>
        </div>
    </div><button class="btn p">Save settings</button>
</form>
<div class="note" style="max-width:860px">Changing the time zone changes how report times are displayed. Stored timestamps are not rewritten. A new idle sign-out time applies to every open session from its next request.<br>
    After <?= LoginThrottle::FREE_ATTEMPTS ?> wrong passwords in a row an account is locked for <?= LoginThrottle::FIRST_LOCK_MINUTES ?> minute, doubling with each further wrong password up to <?= LoginThrottle::MAX_LOCK_MINUTES ?> minutes. Locks always expire and can be cleared on the accounts page.
</div>

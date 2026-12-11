<?php $tab = 'settings'; ?>
<h2>Application settings</h2><p class="sub">Only the Administrator can change these settings.</p>
<?php require __DIR__ . '/tabs.php'; ?>
<form method="post" class="card" style="max-width:860px"><?= csrf_field() ?><h3>Business details</h3><div class="grid g2">
<div class="f"><label for="business_name">Business display name</label><input id="business_name" name="business_name" required maxlength="100" value="<?= e(Settings::businessName()) ?>"></div>
<div class="f"><label for="report_time_zone">Report time zone</label><select id="report_time_zone" name="report_time_zone"><?php foreach ($zones as $z): ?><option <?= Settings::timeZone() === $z ? 'selected' : '' ?>><?= e($z) ?></option><?php endforeach; ?></select></div>
<div class="f"><label for="review_age_days">Highlight reviews waiting longer than (days)</label><input id="review_age_days" name="review_age_days" inputmode="numeric" value="<?= e(Settings::get('review_age_days', '2')) ?>"></div>
</div><button class="btn p">Save settings</button></form>
<div class="note" style="max-width:860px">Changing the time zone changes how report times are displayed. Stored timestamps are not rewritten.</div>

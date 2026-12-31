<?php $q = array_filter($f, fn($v) => $v !== ''); ?>
<h2><?= e(ReportService::title($report)) ?></h2>
<p class="sub">Filter, generate and export. Exports use the filters shown below and contain every matching row.</p>
<div class="tabs"><a class="<?= $report === 'current' ? 'on' : '' ?>" href="<?= e(url('reports')) ?>">Current stock</a><a class="<?= $report === 'low' ? 'on' : '' ?>" href="<?= e(url('report_low')) ?>">Low stock</a><a class="<?= $report === 'movements' ? 'on' : '' ?>" href="<?= e(url('report_movements')) ?>">Movement history</a>
</div>
<form class="filters" method="get"><input type="hidden" name="page" value="<?= e($page) ?>">
    <?php if ($report !== 'movements'): ?>
    <div class="f"><label for="q">Search</label><input id="q" name="q" placeholder="Name or code" value="<?= e($f['q']) ?>">
    </div>
    <div class="f"><label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option><?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['category_id'] ?>" <?= $f['category'] == $c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <?php if ($report === 'current'): ?>
    <div class="f"><label for="stock">Stock status</label>
        <select id="stock" name="stock">
            <option value="">All statuses</option>
            <option value="low" <?= $f['stock'] === 'low' ? 'selected' : '' ?>>Low stock</option>
            <option value="ok" <?= $f['stock'] === 'ok' ? 'selected' : '' ?>>In stock</option>
        </select>
    </div><?php endif; ?>
    <?php else: ?>
    <div class="f"><label for="from">From</label><input id="from" type="date" name="from" value="<?= e($f['from']) ?>">
    </div>
    <div class="f"><label for="to">To</label><input id="to" type="date" name="to" value="<?= e($f['to']) ?>">
    </div>
    <div class="f"><label for="product">Product</label>
        <select id="product" name="product">
            <option value="">All products</option><?php foreach ($products as $p): ?>
            <option value="<?= (int)$p['product_id'] ?>" <?= $f['product'] == $p['product_id'] ? 'selected' : '' ?>><?= e($p['product_name'] . ($p['status'] === 'Archived' ? ' (archived)' : '')) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="f"><label for="type">Type</label>
        <select id="type" name="type">
            <option value="">All types</option><?php foreach (['Incoming', 'Outgoing', 'Adjustment'] as $t): ?>
            <option <?= $f['type'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>
    <button class="btn p" type="submit">Generate report</button>
    <?php /* DEF-06: the export buttons submit this form, so a file always uses the filters on screen, even ones not yet applied with Generate report. */ ?>
    <button class="btn" type="submit" name="export" value="csv">Download CSV</button><button class="btn" type="submit" name="export" value="pdf">Save as PDF</button>
</form>
<div class="tw">
    <table>
        <thead>
            <tr><?php foreach (array_keys($cols) as $h): ?>
                <th><?= e($h) ?></th><?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
            <tr>
                <td colspan="<?= count($cols) ?>" class="empty">No rows match these filters.</td>
            </tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
            <tr><?php foreach ($cols as $h => $fn): $v = (string)$fn($r); ?>
                <td data-l="<?= e($h) ?>"><?= in_array($h, ['Status'], true) ? status_badge($v) : e($v) ?></td><?php endforeach; ?>
            </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($pages > 1): ?>
<div class="pager"><?php if ($pageNo > 1): ?><a class="btn sm" href="<?= e(url($page, $q + ['p' => $pageNo - 1])) ?>">Previous</a><?php endif; ?> Page <?= $pageNo ?> of <?= $pages ?> <?php if ($pageNo < $pages): ?><a class="btn sm" href="<?= e(url($page, $q + ['p' => $pageNo + 1])) ?>">Next</a><?php endif; ?>
</div><?php endif; ?>
<p class="muted"><?= $total ?> matching row<?= $total === 1 ? '' : 's' ?><?= $pages > 1 ? ', 100 per page; exports contain all of them' : '' ?>. Times are shown in <?= e(Settings::timeZone()) ?>.<?= $report === 'movements' ? ' A correction is a new linked Adjustment; the original entry stays unchanged.' : '' ?></p>

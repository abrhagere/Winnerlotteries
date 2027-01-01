<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<div class="panel-head">
    <h1>Tickets</h1>
    <div class="actions">
        <a class="button" href="<?= site_url('admin/register') ?>">Register a ticket</a>
        <a class="button" href="<?= site_url('admin/patterns/create') ?>">Generate tickets</a>
    </div>
</div>
<p class="muted">Ticket numbers run from 00000 to 99999. Generate by range or by ticket number, then customers pick them on the buy page.</p>
<table>
    <thead>
        <tr>
            <th>Tickets</th>
            <th>Digits</th>
            <th>Prize</th>
            <th>Price</th>
            <th>Deadline</th>
            <th>Available</th>
            <th>Pending</th>
            <th>Ready</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($patterns === []) : ?>
            <tr><td colspan="9">No tickets yet.</td></tr>
        <?php endif ?>
        <?php foreach ($patterns as $pattern) : ?>
            <tr>
                <td><a href="<?= site_url('admin/patterns/' . $pattern['id']) ?>"><?= esc(($pattern['pattern'] ?? '') === '*' ? '00000–99999' : (string) $pattern['pattern']) ?></a></td>
                <td><?= (int) $pattern['digits'] ?></td>
                <td><?= esc(etb((int) $pattern['prize'])) ?></td>
                <td><?= ($pattern['price_name'] ?? '') !== '' ? esc($pattern['price_name']) . ' · ' : '' ?><?= esc(etb((int) $pattern['price'])) ?></td>
                <td><?= esc(draw_when((string) $pattern['deadline'], true)) ?></td>
                <td><?= (int) $pattern['available'] ?></td>
                <td><?= (int) $pattern['pending'] ?></td>
                <td><?= (int) $pattern['ready'] ?></td>
                <td><span class="pill <?= $pattern['on_sale'] ? 'open' : 'closed' ?>"><?= $pattern['on_sale'] ? 'On sale' : ($pattern['status'] === 'open' ? 'Deadline passed' : 'Closed') ?></span></td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
<?= view('partials/pager', ['page' => $page, 'pages' => $pages]) ?>
<?= $this->endSection() ?>

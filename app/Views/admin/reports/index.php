<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$totals = $report['totals'];
$filters = [
    'all'     => 'All tickets',
    'pending' => 'Pending',
    'sold'    => 'Sold',
    'unsold'  => 'Unsold',
    'ft'      => 'Approved using FT',
];
$statusLabel = [
    'available' => 'Unsold',
    'pending'   => 'Pending',
    'ready'     => 'Sold',
];
?>
<div class="panel-head">
    <div>
        <h1>Reports</h1>
        <p class="muted">Pending receipts, tickets approved with an FT, money earned, and unsold or sold tickets. Generated <?= esc((string) $report['generated_at']) ?>.</p>
    </div>
</div>
<div class="report-export">
    <a class="button" href="<?= site_url('admin/reports/excel') ?>">Excel</a>
    <a class="button" href="<?= site_url('admin/reports/pdf') ?>">PDF</a>
    <a class="button ghost" href="<?= site_url('admin/reports/csv') ?>">CSV</a>
    <button class="ghost" type="button" data-print>Print</button>
</div>
<div class="stats report-stats">
    <a href="<?= site_url('admin/reports?show=pending') ?>"><strong><?= (int) $totals['pending'] ?></strong><span>Pending tickets</span><small><?= esc(etb((int) $totals['pending_value'])) ?> waiting</small></a>
    <a href="<?= site_url('admin/reports?show=ft') ?>"><strong><?= (int) $totals['ft_approved'] ?></strong><span>Approved using FT</span><small><?= esc(etb((int) $totals['ft_earned'])) ?></small></a>
    <a href="<?= site_url('admin/reports?show=sold') ?>"><strong><?= esc(etb((int) $totals['earned'])) ?></strong><span>Money earned</span><small><?= (int) $totals['sold'] ?> sold tickets</small></a>
    <a href="<?= site_url('admin/reports?show=unsold') ?>"><strong><?= (int) $totals['unsold'] ?></strong><span>Unsold tickets</span><small><?= esc(etb((int) $totals['unsold_value'])) ?> still on the shelf</small></a>
    <a href="<?= site_url('admin/reports?show=sold') ?>"><strong><?= (int) $totals['sold'] ?></strong><span>Sold tickets</span><small><?= esc(etb((int) $totals['earned'])) ?> earned</small></a>
</div>
<section class="panel">
    <div class="panel-head">
        <h2>By pattern</h2>
    </div>
    <table>
        <thead>
            <tr>
                <th>Pattern</th>
                <th>Price</th>
                <th>Unsold</th>
                <th>Pending</th>
                <th>Sold</th>
                <th>FT approved</th>
                <th>Earned</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($report['patterns'] === []) : ?>
                <tr><td colspan="7">No tickets yet.</td></tr>
            <?php endif ?>
            <?php foreach ($report['patterns'] as $pattern) : ?>
                <tr>
                    <td><?= esc($pattern['pattern']) ?> · <?= (int) $pattern['digits'] ?> digits</td>
                    <td><?= esc(etb((int) $pattern['price'])) ?></td>
                    <td><?= (int) $pattern['unsold'] ?></td>
                    <td><?= (int) $pattern['pending'] ?></td>
                    <td><?= (int) $pattern['sold'] ?></td>
                    <td><?= (int) $pattern['ft_approved'] ?></td>
                    <td><?= esc(etb((int) $pattern['earned'])) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</section>
<section class="panel">
    <div class="panel-head">
        <h2><?= esc($filters[$show]) ?></h2>
        <span class="muted"><?= (int) $total ?> tickets</span>
    </div>
    <nav class="report-filters" aria-label="Report lists">
        <?php foreach ($filters as $key => $label) : ?>
            <a href="<?= site_url('admin/reports' . ($key === 'all' ? '' : '?show=' . $key)) ?>" <?= $show === $key ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
        <?php endforeach ?>
    </nav>
    <table>
        <thead>
            <tr>
                <th>Ticket</th>
                <th>Pattern</th>
                <th>Status</th>
                <th>Buyer</th>
                <th>Price</th>
                <th>FT</th>
                <th>Sender</th>
                <th>Paid on</th>
                <th>When</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []) : ?>
                <tr><td colspan="9">No tickets in this list.</td></tr>
            <?php endif ?>
            <?php foreach ($rows as $ticket) : ?>
                <?php
                $status = (string) $ticket['status'];
                $when   = (string) ($ticket['approved_at'] ?: $ticket['bought_at'] ?: '—');
                ?>
                <tr>
                    <td>
                        <?php if ($status === 'pending') : ?>
                            <a href="<?= site_url('admin/approvals/' . $ticket['id']) ?>"><?= esc(ticket_no($ticket['number'])) ?></a>
                        <?php else : ?>
                            <?= esc(ticket_no($ticket['number'])) ?>
                        <?php endif ?>
                    </td>
                    <td><?= esc($ticket['pattern']) ?></td>
                    <td><span class="pill <?= $status === 'ready' ? 'sold' : ($status === 'pending' ? 'pending' : 'unsold') ?>"><?= esc($statusLabel[$status] ?? $status) ?></span></td>
                    <td>
                        <?php if ((string) ($ticket['buyer_name'] ?? '') !== '') : ?>
                            <?= esc((string) $ticket['buyer_name']) ?><br><span class="muted"><?= esc((string) $ticket['buyer_phone']) ?></span>
                        <?php else : ?>
                            <span class="muted">—</span>
                        <?php endif ?>
                    </td>
                    <td><?= esc(etb((int) $ticket['price'])) ?></td>
                    <td><?= $ticket['ft'] !== '' ? esc((string) $ticket['ft']) : '—' ?></td>
                    <td><?= ($ticket['sender_name'] ?? '') !== '' ? esc((string) $ticket['sender_name']) : '—' ?></td>
                    <td><?= ($ticket['paid_on'] ?? '') !== '' ? esc((string) $ticket['paid_on']) : '—' ?></td>
                    <td><?= esc($when) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <?= view('partials/pager', ['page' => $page, 'pages' => $pages, 'query' => $show === 'all' ? [] : ['show' => $show]]) ?>
</section>
<script>
    document.querySelector('[data-print]')?.addEventListener('click', function () {
        window.print();
    });
</script>
<?= $this->endSection() ?>

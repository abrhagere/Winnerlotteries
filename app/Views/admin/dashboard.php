<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<h1>Desk</h1>
<p class="muted">Generate number tickets, buy tickets for customers who cannot buy themselves or who sent numbers on Telegram, WhatsApp, or imo, approve manual receipts, and post winners by hand.</p>
<p><a class="button" href="<?= site_url('admin/register') ?>">Buy a ticket</a></p>
<div class="stats">
    <a href="<?= site_url('admin/patterns') ?>"><strong><?= (int) $shop['patterns'] ?></strong><span>Tickets</span></a>
    <a href="<?= site_url('admin/approvals') ?>"><strong><?= (int) $shop['pending'] ?></strong><span>To approve</span></a>
    <a href="<?= site_url('admin/winners') ?>"><strong><?= (int) $winners ?></strong><span>Winners</span></a>
    <a href="<?= site_url('admin/users') ?>"><strong><?= (int) $users ?></strong><span>Users</span></a>
    <a href="<?= site_url('admin/reports') ?>"><strong><?= esc(etb((int) $report['earned'])) ?></strong><span>Money earned</span></a>
    <a href="<?= site_url('admin/tester') ?>"><strong>Tester</strong><span>Check failures</span></a>
</div>
<section class="panel">
    <div class="panel-head">
        <h2>Receipts to approve</h2>
        <a href="<?= site_url('admin/approvals') ?>">All approvals</a>
    </div>
    <?php if ($pending === []) : ?>
        <p class="muted">No manual receipts are waiting.</p>
    <?php else : ?>
        <ul class="plain">
            <?php foreach ($pending as $number) : ?>
                <li>
                    <a href="<?= site_url('admin/approvals/' . $number['id']) ?>"><?= esc(ticket_no($number['number'])) ?></a>
                    <?= esc((string) $number['buyer_name']) ?> · <?= esc(etb((int) $number['price'])) ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>
<section class="panel">
    <div class="panel-head">
        <h2>Posted winners</h2>
        <a href="<?= site_url('admin/winners') ?>">All winners</a>
    </div>
    <?php if ($posted === []) : ?>
        <p class="muted">No winners have been posted. <a href="<?= site_url('admin/winners/create') ?>">Post one</a>.</p>
    <?php else : ?>
        <ul class="plain">
            <?php foreach ($posted as $winner) : ?>
                <li>
                    <a href="<?= site_url('admin/winners/' . $winner['id']) ?>"><?= esc($winner['name']) ?></a>
                    <?= esc(ticket_no($winner['number'])) ?> · <?= esc(etb((int) $winner['prize'])) ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>
<?php $this->endSection() ?>

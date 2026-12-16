<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<p class="kicker"><a href="<?= site_url('admin/approvals') ?>">Approvals</a></p>
<h1><?= esc(ticket_no($number['number'])) ?></h1>
<p class="muted">Pattern <?= esc($number['pattern']) ?> · <?= (int) $number['digits'] ?> digits · <?= esc(etb((int) $number['price'])) ?> · prize <?= esc(etb((int) $number['prize'])) ?></p>
<dl class="stack">
    <div><strong>Buyer</strong><br><?= esc((string) $number['buyer_name']) ?> · <?= esc((string) $number['buyer_phone']) ?></div>
    <div><strong>Submitted</strong><br><?= esc((string) $number['bought_at']) ?></div>
    <div><strong>Deadline</strong><br><?= esc(draw_when((string) $number['deadline'], true)) ?></div>
</dl>
<?php if (! empty($number['receipt'])) : ?>
    <?php if (str_starts_with((string) $number['receipt_mime'], 'image/')) : ?>
        <img class="preview" src="<?= site_url('admin/approvals/' . $number['id'] . '/receipt') ?>" alt="Transfer receipt for <?= esc(ticket_no($number['number'])) ?>">
    <?php else : ?>
        <p><a href="<?= site_url('admin/approvals/' . $number['id'] . '/receipt') ?>">Open the PDF receipt</a></p>
    <?php endif ?>
<?php endif ?>
<div class="actions" style="margin-top: 16px;">
    <form method="post" action="<?= site_url('admin/approvals/' . $number['id'] . '/approve') ?>">
        <?= csrf_field() ?>
        <button type="submit">Approve and mark ready</button>
    </form>
    <form method="post" action="<?= site_url('admin/approvals/' . $number['id'] . '/reject') ?>" onsubmit="return confirm('Reject this receipt and put the number back on sale?')">
        <?= csrf_field() ?>
        <button class="danger" type="submit">Reject</button>
    </form>
</div>
<?= $this->endSection() ?>
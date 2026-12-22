<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<h1>Approvals</h1>
<p class="muted">Manual payments stay pending until a receipt is approved. Telebirr and CBE tickets are marked ready when the buyer submits a reference.</p>
<table>
    <thead>
        <tr>
            <th>Number</th>
            <th>Pattern</th>
            <th>Buyer</th>
            <th>Price</th>
            <th>Submitted</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php if ($pending === []) : ?>
            <tr><td colspan="6">No receipts are waiting.</td></tr>
        <?php endif ?>
        <?php foreach ($pending as $number) : ?>
            <tr>
                <td><a href="<?= site_url('admin/approvals/' . $number['id']) ?>"><?= esc(ticket_no($number['number'])) ?></a></td>
                <td><?= esc($number['pattern']) ?> · <?= (int) $number['digits'] ?> digits</td>
                <td><?= esc((string) $number['buyer_name']) ?><br><span class="muted"><?= esc((string) $number['buyer_phone']) ?></span></td>
                <td><?= esc(etb((int) $number['price'])) ?></td>
                <td><?= esc((string) $number['bought_at']) ?></td>
                <td class="actions">
                    <a class="button" href="<?= site_url('admin/approvals/' . $number['id']) ?>">Review</a>
                </td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
<?php if ($pending !== []) : ?>
    <link rel="prefetch" href="<?= base_url('assets/ocr/tesseract.min.js') ?>">
    <link rel="prefetch" href="<?= base_url('assets/ocr/worker.min.js') ?>">
    <link rel="prefetch" href="<?= base_url('assets/ocr/eng.traineddata.gz') ?>">
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$isImage = ! empty($number['receipt']) && str_starts_with((string) $number['receipt_mime'], 'image/');
$receiptUrl = site_url('admin/approvals/' . $number['id'] . '/receipt');
?>
<article class="approval-card">
    <div class="approval-card-head">
        <div>
            <p class="kicker"><a href="<?= site_url('admin/approvals') ?>">Approvals</a></p>
            <h1><?= esc(ticket_no($number['number'])) ?></h1>
            <p class="muted">Pattern <?= esc($number['pattern']) ?> · <?= (int) $number['digits'] ?> digits · <?= esc(etb((int) $number['price'])) ?> · prize <?= esc(etb((int) $number['prize'])) ?></p>
        </div>
        <div class="approval-ft" data-ft-box>
            <span class="approval-ft-label">FT</span>
            <button class="approval-ft-copy" type="button" data-ft-copy hidden>
                <span data-ft-value></span>
                <small>Copy</small>
            </button>
            <span class="muted" data-ft-status><?= $isImage ? 'Reading FT…' : 'FT is read from a photo receipt.' ?></span>
        </div>
    </div>
    <dl class="approval-meta">
        <div><strong>Buyer</strong><br><?= esc((string) $number['buyer_name']) ?> · <?= esc((string) $number['buyer_phone']) ?></div>
        <div><strong>Submitted</strong><br><?= esc((string) $number['bought_at']) ?></div>
        <div><strong>Deadline</strong><br><?= esc(draw_when((string) $number['deadline'], true)) ?></div>
    </dl>
    <?php if (! empty($number['receipt'])) : ?>
        <div class="receipt-full-wrap">
            <?php if ($isImage) : ?>
                <a href="<?= esc($receiptUrl) ?>" target="_blank" rel="noopener">
                    <img class="receipt-full" data-receipt-image src="<?= esc($receiptUrl) ?>" alt="Transfer receipt for <?= esc(ticket_no($number['number'])) ?>">
                </a>
            <?php else : ?>
                <iframe class="receipt-pdf" src="<?= esc($receiptUrl) ?>" title="PDF receipt for <?= esc(ticket_no($number['number'])) ?>"></iframe>
                <p><a href="<?= esc($receiptUrl) ?>" target="_blank" rel="noopener">Open the PDF receipt</a></p>
            <?php endif ?>
        </div>
    <?php endif ?>
    <div class="actions approval-actions">
        <form method="post" action="<?= site_url('admin/approvals/' . $number['id'] . '/approve') ?>">
            <?= csrf_field() ?>
            <label class="approval-ft-field">
                FT used for approval
                <input type="text" name="ft" data-ft-input maxlength="18" autocomplete="off" spellcheck="false" placeholder="FT…" required>
            </label>
            <button type="submit">Approve and mark ready</button>
        </form>
        <form method="post" action="<?= site_url('admin/approvals/' . $number['id'] . '/reject') ?>" onsubmit="return confirm('Reject this receipt and put the number back on sale?')">
            <?= csrf_field() ?>
            <button class="danger" type="submit">Reject</button>
        </form>
    </div>
</article>
<?php if ($isImage) : ?>
    <script src="<?= base_url('assets/ocr/tesseract.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/approval-receipt.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/approval-receipt.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>

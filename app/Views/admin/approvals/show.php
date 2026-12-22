<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$isImage = ! empty($number['receipt']) && str_starts_with((string) $number['receipt_mime'], 'image/');
$receiptUrl = site_url('admin/approvals/' . $number['id'] . '/receipt');
$used = is_array($used ?? null) ? $used : [];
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
            <span class="muted" data-ft-status><?= $isImage ? 'Reading receipt…' : 'FT, sender, and date are read from a photo receipt.' ?></span>
            <dl class="approval-ft-meta">
                <div>
                    <dt>Sender</dt>
                    <dd data-sender-value>—</dd>
                </div>
                <div>
                    <dt>Date</dt>
                    <dd data-date-value>—</dd>
                </div>
            </dl>
            <p class="approval-ft-used" data-ft-used hidden></p>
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
        <form method="post" action="<?= site_url('admin/approvals/' . $number['id'] . '/approve') ?>" data-approve-form data-ticket-id="<?= (int) $number['id'] ?>" data-ft-check="<?= site_url('admin/approvals/ft-check') ?>">
            <?= csrf_field() ?>
            <label class="approval-ft-field">
                FT used for approval
                <input type="text" name="ft" data-ft-input maxlength="18" autocomplete="off" spellcheck="false" placeholder="FT…" required>
            </label>
            <label class="approval-ft-field">
                Sender name
                <input type="text" name="sender_name" data-sender-input maxlength="80" autocomplete="off" placeholder="Name on the receipt" required>
            </label>
            <label class="approval-ft-field">
                Transaction date
                <input type="date" name="paid_on" data-date-input required>
            </label>
            <button type="submit" data-approve-button>Approve and mark ready</button>
        </form>
        <p class="note bad approval-ft-error" data-approve-error hidden role="alert"></p>
        <p class="muted">Each FT can approve only one ticket. Approving tells the buyer in the app and by SMS.</p>
        <form method="post" action="<?= site_url('admin/approvals/' . $number['id'] . '/reject') ?>" onsubmit="return confirm('Reject this receipt and put the number back on sale?')">
            <?= csrf_field() ?>
            <button class="danger" type="submit">Reject</button>
        </form>
    </div>
</article>
<script type="application/json" data-used-ft><?= json_encode($used, JSON_UNESCAPED_UNICODE) ?></script>
<?php if ($isImage) : ?>
    <link rel="preload" href="<?= base_url('assets/ocr/tesseract.min.js') ?>" as="script">
    <link rel="preload" href="<?= base_url('assets/ocr/worker.min.js') ?>" as="script">
    <link rel="preload" href="<?= base_url('assets/ocr/eng.traineddata.gz') ?>" as="fetch" crossorigin>
    <script src="<?= base_url('assets/ocr/tesseract.min.js') ?>"></script>
<?php endif ?>
<script src="<?= base_url('assets/js/approval-receipt.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/approval-receipt.js') ?>"></script>
<?= $this->endSection() ?>

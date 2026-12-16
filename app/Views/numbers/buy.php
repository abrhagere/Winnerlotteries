<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero compact-hero">
    <p class="crumb"><a href="<?= site_url('numbers/pattern/' . $number['pattern_id']) ?>">Pattern <?= esc($number['pattern']) ?></a></p>
    <p class="eyebrow"><?= (int) $number['digits'] ?> digits</p>
    <h1 class="ticket-figure"><?= esc(ticket_no($number['number'])) ?></h1>
</section>

<section class="wrap page-body buy-layout">
    <article class="detail-card">
        <dl class="fact-list">
            <div>
                <dt>Prize</dt>
                <dd><?= ($number['prize_place'] ?? '') !== '' ? esc($number['prize_place']) . ' · ' : '' ?><?= ($number['prize_description'] ?? '') !== '' ? esc($number['prize_description']) . ' · ' : '' ?><?= esc(etb((int) $number['prize'])) ?></dd>
            </div>
            <div>
                <dt>Deadline</dt>
                <dd><?= esc(draw_when((string) $number['deadline'], true)) ?></dd>
            </div>
            <div>
                <dt>Price</dt>
                <dd><?= esc(etb((int) $number['price'])) ?></dd>
            </div>
        </dl>
        <p class="hint">Telebirr and CBE tickets are ready as soon as you submit a reference. A manual receipt stays pending until the desk approves it. This page records the payment; it does not charge a wallet.</p>
    </article>

    <form class="pay-card" method="post" action="<?= site_url('numbers/' . $number['id'] . '/buy') ?>" enctype="multipart/form-data" data-pay>
        <?= csrf_field() ?>
        <h2>Buy this ticket</h2>

        <?php if ($errors !== []) : ?>
            <div class="form-errors" role="alert">
                <ul>
                    <?php foreach ($errors as $error) : ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endif ?>

        <div class="field">
            <label for="buyer_name">Name</label>
            <input id="buyer_name" value="<?= esc($customerName) ?>" readonly>
        </div>
        <div class="field">
            <label for="buyer_phone">Phone</label>
            <input id="buyer_phone" value="<?= esc($customerPhone) ?>" readonly>
        </div>

        <fieldset class="choice">
            <legend>Payment method</legend>
            <?php $method = old('method', 'telebirr', false) ?: 'telebirr'; ?>
            <label>
                <input type="radio" name="method" value="telebirr" <?= $method === 'telebirr' ? 'checked' : '' ?>>
                <span>
                    <strong>Telebirr</strong>
                    <?php if ($number['telebirr'] !== '') : ?>
                        <small>Send <?= esc(etb((int) $number['price'])) ?> to <?= esc($number['telebirr']) ?></small>
                    <?php else : ?>
                        <small>Pay <?= esc(etb((int) $number['price'])) ?>, then enter the receipt number</small>
                    <?php endif ?>
                </span>
            </label>
            <label>
                <input type="radio" name="method" value="cbe" <?= $method === 'cbe' ? 'checked' : '' ?>>
                <span>
                    <strong>CBE</strong>
                    <?php if ($number['cbe'] !== '') : ?>
                        <small>Send <?= esc(etb((int) $number['price'])) ?> to account <?= esc($number['cbe']) ?></small>
                    <?php else : ?>
                        <small>Pay <?= esc(etb((int) $number['price'])) ?>, then enter the transaction number</small>
                    <?php endif ?>
                </span>
            </label>
            <label>
                <input type="radio" name="method" value="manual" <?= $method === 'manual' ? 'checked' : '' ?>>
                <span>
                    <strong>Manual</strong>
                    <small>Attach the transfer receipt. The ticket is ready after the desk approves it.</small>
                </span>
            </label>
        </fieldset>

        <div class="field" data-pay-reference>
            <label for="reference">Transaction reference</label>
            <input id="reference" name="reference" maxlength="40" autocomplete="off" value="<?= esc(old('reference', '', false) ?: '') ?>" placeholder="Receipt or transaction number">
        </div>
        <div class="field" data-pay-receipt>
            <label for="receipt">Receipt</label>
            <input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf">
            <p class="hint">JPG, PNG, WEBP, or PDF. 4 MB at most.</p>
        </div>

        <button class="btn btn-gold" type="submit">Confirm payment</button>
    </form>
</section>
<?= $this->endSection() ?>

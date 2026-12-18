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
        <p class="hint">Send <?= esc(etb((int) $number['price'])) ?> to one of these accounts, then attach the receipt. The ticket is ready after the desk approves the file.</p>
        <?= $this->include('partials/pay_accounts') ?>
    </article>

    <form class="pay-card" method="post" action="<?= site_url('numbers/' . $number['id'] . '/buy') ?>" enctype="multipart/form-data">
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

        <div class="field">
            <label for="receipt">Receipt</label>
            <input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required>
            <p class="hint">JPG, PNG, WEBP, or PDF. 4 MB at most.</p>
        </div>

        <button class="btn btn-gold" type="submit">Send receipt</button>
    </form>
</section>
<?= $this->endSection() ?>

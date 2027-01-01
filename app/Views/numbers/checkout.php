<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero compact-hero">
    <p class="crumb"><a href="<?= site_url('numbers') ?>">Select Tickets</a></p>
    <h1>Pay for <?= count($tickets) ?> <?= count($tickets) === 1 ? 'ticket' : 'tickets' ?></h1>
    <p class="lede">Send <?= esc(etb((int) $total)) ?> for the tickets below, then attach one receipt.</p>
    <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>">Add more tickets</a></p>
</section>

<section class="wrap page-body buy-layout">
    <article class="detail-card">
        <dl class="fact-list">
            <?php foreach ($tickets as $ticket) : ?>
                <div>
                    <dt><?= esc((string) $ticket['number']) ?></dt>
                    <dd><?= esc(etb((int) $ticket['price'])) ?></dd>
                </div>
            <?php endforeach ?>
            <div>
                <dt>Total</dt>
                <dd><?= esc(etb((int) $total)) ?></dd>
            </div>
        </dl>
        <p class="hint">Send <?= esc(etb((int) $total)) ?> to one of these accounts, then attach the receipt. The tickets are ready after the desk approves the file.</p>
        <?= $this->include('partials/pay_accounts') ?>
    </article>

    <form class="pay-card" method="post" action="<?= site_url('numbers/checkout') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <h2>Buy <?= count($tickets) === 1 ? 'this ticket' : 'these tickets' ?></h2>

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
            <input id="buyer_name" name="buyer_name" value="<?= esc($customerName) ?>" maxlength="80" required autocomplete="name">
        </div>
        <div class="field">
            <label for="buyer_phone">Phone</label>
            <input id="buyer_phone" name="buyer_phone" value="<?= esc($customerPhone) ?>" maxlength="16" required inputmode="tel" autocomplete="tel" placeholder="0911000000">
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

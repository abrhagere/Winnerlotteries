<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Tickets</p>
    <h1>Check My Ticket</h1>
    <p class="lede">Enter the phone number used to buy the ticket.</p>
</section>

<section class="wrap page-body">
    <form class="lookup lookup-numbers" method="post" action="<?= site_url('account/tickets') ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="phone">Phone number</label>
            <input id="phone" name="phone" value="<?= esc(old('phone') ?: ($phone ?? '')) ?>" maxlength="16" required inputmode="tel" autocomplete="tel" placeholder="0911000000">
        </div>
        <button class="btn btn-ink" type="submit">Check</button>
    </form>

    <?php if (! empty($errors)) : ?>
        <div class="form-errors" role="alert">
            <ul>
                <?php foreach ($errors as $error) : ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <?php if (($phone ?? '') === '') : ?>
        <p class="hint">Use the same phone number from the payment form.</p>
    <?php elseif ($tickets === []) : ?>
        <p class="hint">No tickets were found for <?= esc($phone) ?>.</p>
        <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>">Buy Ticket</a></p>
    <?php else : ?>
        <div class="number-grid">
            <?php foreach ($tickets as $ticket) : ?>
                <article class="number-option">
                    <b><?= esc((string) $ticket['number']) ?></b>
                    <span><?= esc(etb((int) $ticket['price'])) ?> · Prize <?= esc(etb((int) $ticket['prize'])) ?></span>
                    <span><?= service('winnerBoard')->matches((string) $ticket['number']) ? 'Won' : ($ticket['status'] === 'ready' ? 'Ready' : 'Waiting for approval') ?></span>
                    <a class="btn btn-gold" href="<?= site_url('numbers/' . $ticket['id'] . '/ticket') ?>">Open</a>
                </article>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow"><?= esc(t('tickets')) ?></p>
    <h1><?= esc(t('check_ticket')) ?></h1>
    <p class="lede"><?= esc(t('check_lede')) ?></p>
</section>

<section class="wrap page-body">
    <form class="lookup lookup-numbers" method="post" action="<?= site_url('account/tickets') ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="phone"><?= esc(t('phone_number')) ?></label>
            <input id="phone" name="phone" value="<?= esc(old('phone') ?: ($phone ?? '')) ?>" maxlength="16" required inputmode="tel" autocomplete="tel" placeholder="0911000000">
        </div>
        <button class="btn btn-ink" type="submit"><?= esc(t('check')) ?></button>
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
        <p class="hint"><?= esc(t('same_phone')) ?></p>
    <?php elseif ($tickets === []) : ?>
        <p class="hint"><?= esc(t('no_found', ['phone' => (string) $phone])) ?></p>
        <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>"><?= esc(t('buy_ticket')) ?></a></p>
    <?php else : ?>
        <div class="number-grid">
            <?php foreach ($tickets as $ticket) : ?>
                <article class="number-option">
                    <b><?= esc((string) $ticket['number']) ?></b>
                    <span><?= esc((string) ($ticket['buyer_name'] ?? '')) ?></span>
                    <span><?= esc(etb((int) $ticket['price'])) ?> · <?= esc(t('prize')) ?> <?= esc(etb((int) $ticket['prize'])) ?></span>
                    <span><?= service('winnerBoard')->matches((string) $ticket['number']) ? esc(t('won')) : ($ticket['status'] === 'ready' ? esc(t('ready')) : esc(t('waiting'))) ?></span>
                    <a class="btn btn-gold" href="<?= site_url('numbers/' . $ticket['id'] . '/ticket') ?>"><?= esc(t('open')) ?></a>
                </article>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

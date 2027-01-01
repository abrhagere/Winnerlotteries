<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero compact-hero">
    <p class="crumb"><a href="<?= site_url('numbers/pattern/' . $number['pattern_id']) ?>"><?= esc(t('pattern')) ?> <?= esc($number['pattern']) ?></a></p>
    <p class="eyebrow"><?= (int) $number['digits'] ?> <?= esc(t('digits')) ?></p>
    <h1 class="ticket-figure"><?= esc(ticket_no($number['number'])) ?></h1>
</section>

<section class="wrap page-body buy-layout">
    <article class="detail-card">
        <dl class="fact-list">
            <div>
                <dt><?= esc(t('prize')) ?></dt>
                <dd><?= ($number['prize_place'] ?? '') !== '' ? esc(place_name(place_from_text((string) $number['prize_place']))) . ' · ' : '' ?><?= ($number['prize_description'] ?? '') !== '' ? esc(prize_name((string) $number['prize_description'])) . ' · ' : '' ?><?= esc(etb((int) $number['prize'])) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('deadline')) ?></dt>
                <dd><?= esc(draw_when((string) $number['deadline'], true)) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('price')) ?></dt>
                <dd><?= esc(etb((int) $number['price'])) ?></dd>
            </div>
        </dl>
        <p class="hint"><?= esc(t('pay_hint_buy', ['price' => etb((int) $number['price'])])) ?></p>
        <?= $this->include('partials/pay_accounts') ?>
    </article>

    <form class="pay-card" method="post" action="<?= site_url('numbers/' . $number['id'] . '/buy') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <h2><?= esc(t('buy_this')) ?></h2>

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
            <label for="buyer_name"><?= esc(t('name')) ?></label>
            <input id="buyer_name" value="<?= esc($customerName) ?>" readonly>
        </div>
        <div class="field">
            <label for="buyer_phone"><?= esc(t('phone_number')) ?></label>
            <input id="buyer_phone" value="<?= esc($customerPhone) ?>" readonly>
        </div>

        <div class="field">
            <label for="receipt"><?= esc(t('receipt')) ?></label>
            <input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required>
            <p class="hint"><?= esc(t('receipt_hint')) ?></p>
        </div>

        <button class="btn btn-gold" type="submit"><?= esc(t('send_receipt')) ?></button>
    </form>
</section>
<?= $this->endSection() ?>

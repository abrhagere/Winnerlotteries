<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow"><?= esc(pay_method((string) $number['method'])) ?></p>
    <h1 class="ticket-figure"><?= esc(ticket_no($number['number'])) ?></h1>
    <?php if (! empty($won)) : ?>
        <p class="lede"><?= esc(t('ticket_won')) ?></p>
    <?php elseif ($number['status'] === 'ready') : ?>
        <p class="lede"><?= esc(t('ticket_ready')) ?></p>
    <?php else : ?>
        <p class="lede"><?= esc(t('ticket_held')) ?></p>
    <?php endif ?>
</section>

<section class="wrap page-body">
    <article class="detail-card detail-wide">
        <dl class="fact-list">
            <div>
                <dt><?= esc(t('pattern')) ?></dt>
                <dd><?= esc($number['pattern']) ?> · <?= (int) $number['digits'] ?> <?= esc(t('digits')) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('prize')) ?></dt>
                <dd><?= esc(etb((int) $number['prize'])) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('deadline')) ?></dt>
                <dd><?= esc(draw_when((string) $number['deadline'], true)) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('paid')) ?></dt>
                <dd><?= esc(etb((int) $number['price'])) ?> · <?= esc(pay_method((string) $number['method'])) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('name')) ?></dt>
                <dd><?= esc((string) $number['buyer_name']) ?> · <?= esc((string) $number['buyer_phone']) ?></dd>
            </div>
            <?php if (! empty($number['reference'])) : ?>
                <div>
                    <dt><?= esc(t('reference')) ?></dt>
                    <dd><?= esc((string) $number['reference']) ?></dd>
                </div>
            <?php endif ?>
            <div>
                <dt><?= esc(t('status')) ?></dt>
                <dd><?= $number['status'] === 'ready' ? esc(t('ready')) : esc(t('waiting')) ?></dd>
            </div>
        </dl>
        <p><a href="<?= site_url('numbers') ?>"><?= esc(t('search_another')) ?></a></p>
    </article>
</section>
<?= $this->endSection() ?>

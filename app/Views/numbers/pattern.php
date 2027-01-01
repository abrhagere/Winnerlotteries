<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="crumb"><a href="<?= site_url('numbers') ?>"><?= esc(t('numbers')) ?></a></p>
    <p class="eyebrow"><?= (int) $pattern['digits'] ?> <?= esc(t('digits')) ?></p>
    <h1 class="ticket-figure"><?= esc($pattern['pattern']) ?></h1>
    <p class="lede"><?= esc(t('choose_from_pattern')) ?></p>
</section>

<section class="wrap page-body">
    <div class="detail-card detail-wide">
        <dl class="fact-list">
            <div>
                <dt><?= esc(t('prize')) ?></dt>
                <dd><?= esc(etb((int) $pattern['prize'])) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('ticket_price')) ?></dt>
                <dd><?= esc(etb((int) $pattern['price'])) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('deadline')) ?></dt>
                <dd><?= esc(draw_when((string) $pattern['deadline'], true)) ?></dd>
            </div>
            <div>
                <dt><?= esc(t('still_available')) ?></dt>
                <dd><?= (int) $pattern['available'] ?></dd>
            </div>
        </dl>
    </div>

    <?php if (! $pattern['on_sale']) : ?>
        <p class="hint"><?= esc(t('sales_closed_copy')) ?></p>
    <?php elseif ((int) $pattern['available'] === 0) : ?>
        <p class="hint"><?= esc(t('all_taken')) ?></p>
    <?php else : ?>
        <h2><?= esc(t('choose_a_ticket')) ?></h2>
        <div class="number-grid">
            <?php foreach ($pattern['numbers'] as $number) : ?>
                <?php if ($number['status'] !== 'available') {
                    continue;
                } ?>
                <article class="number-option">
                    <b><?= esc(ticket_no($number['number'])) ?></b>
                    <a class="btn btn-gold" href="<?= site_url('numbers/' . $number['id']) ?>"><?= esc(t('buy')) ?></a>
                </article>
            <?php endforeach ?>
        </div>
        <?= view('partials/pager', ['page' => $page, 'pages' => $pages]) ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

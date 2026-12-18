<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="crumb"><a href="<?= site_url('numbers') ?>">Numbers</a></p>
    <p class="eyebrow"><?= (int) $pattern['digits'] ?> digits</p>
    <h1 class="ticket-figure"><?= esc($pattern['pattern']) ?></h1>
    <p class="lede">Choose one ticket from this pattern. The prize and the deadline apply to every number below.</p>
</section>

<section class="wrap page-body">
    <div class="detail-card detail-wide">
        <dl class="fact-list">
            <div>
                <dt>Prize</dt>
                <dd><?= esc(etb((int) $pattern['prize'])) ?></dd>
            </div>
            <div>
                <dt>Ticket price</dt>
                <dd><?= esc(etb((int) $pattern['price'])) ?></dd>
            </div>
            <div>
                <dt>Deadline</dt>
                <dd><?= esc(draw_when((string) $pattern['deadline'], true)) ?></dd>
            </div>
            <div>
                <dt>Still available</dt>
                <dd><?= (int) $pattern['available'] ?></dd>
            </div>
        </dl>
    </div>

    <?php if (! $pattern['on_sale']) : ?>
        <p class="hint">Sales for this pattern are closed.</p>
    <?php elseif ((int) $pattern['available'] === 0) : ?>
        <p class="hint">Every ticket for this pattern has been taken.</p>
    <?php else : ?>
        <h2>Choose a ticket</h2>
        <div class="number-grid">
            <?php foreach ($pattern['numbers'] as $number) : ?>
                <?php if ($number['status'] !== 'available') {
                    continue;
                } ?>
                <article class="number-option">
                    <b><?= esc(ticket_no($number['number'])) ?></b>
                    <a class="btn btn-gold" href="<?= site_url('numbers/' . $number['id']) ?>">Buy</a>
                </article>
            <?php endforeach ?>
        </div>
        <?= view('partials/pager', ['page' => $page, 'pages' => $pages]) ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

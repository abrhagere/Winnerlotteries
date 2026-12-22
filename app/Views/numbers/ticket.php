<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow"><?= esc(pay_method((string) $number['method'])) ?></p>
    <h1 class="ticket-figure"><?= esc(ticket_no($number['number'])) ?></h1>
    <?php if (! empty($won)) : ?>
        <p class="lede">This ticket won.</p>
    <?php elseif ($number['status'] === 'ready') : ?>
        <p class="lede">This ticket is ready.</p>
    <?php else : ?>
        <p class="lede">This ticket is held for you. It becomes ready when the desk approves the receipt.</p>
    <?php endif ?>
</section>

<section class="wrap page-body">
    <article class="detail-card detail-wide">
        <dl class="fact-list">
            <div>
                <dt>Pattern</dt>
                <dd><?= esc($number['pattern']) ?> · <?= (int) $number['digits'] ?> digits</dd>
            </div>
            <div>
                <dt>Prize</dt>
                <dd><?= esc(etb((int) $number['prize'])) ?></dd>
            </div>
            <div>
                <dt>Deadline</dt>
                <dd><?= esc(draw_when((string) $number['deadline'], true)) ?></dd>
            </div>
            <div>
                <dt>Paid</dt>
                <dd><?= esc(etb((int) $number['price'])) ?> · <?= esc(pay_method((string) $number['method'])) ?></dd>
            </div>
            <div>
                <dt>Buyer</dt>
                <dd><?= esc((string) $number['buyer_name']) ?> · <?= esc((string) $number['buyer_phone']) ?></dd>
            </div>
            <?php if (! empty($number['reference'])) : ?>
                <div>
                    <dt>Reference</dt>
                    <dd><?= esc((string) $number['reference']) ?></dd>
                </div>
            <?php endif ?>
            <div>
                <dt>Status</dt>
                <dd><?= $number['status'] === 'ready' ? 'Ready' : 'Waiting for approval' ?></dd>
            </div>
        </dl>
        <p><a href="<?= site_url('numbers') ?>">Search another ticket</a></p>
    </article>
</section>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Account</p>
    <h1>My tickets.</h1>
    <p class="lede">
        <?php if (! empty($customer['photo'])) : ?>
            <img class="avatar avatar-small" src="<?= site_url('account/photo') ?>" alt="">
        <?php endif ?>
        <?= esc($customer['name']) ?> · <?= esc(\App\Services\Customers::local((string) $customer['phone'])) ?>
        · <a href="<?= site_url('account/profile') ?>">Update profile</a>
    </p>
</section>

<section class="wrap page-body">
    <?php if ($tickets === []) : ?>
        <p class="hint">You have not booked a ticket yet.</p>
        <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>">Search a ticket</a></p>
    <?php else : ?>
        <div class="number-grid">
            <?php foreach ($tickets as $ticket) : ?>
                <article class="number-option">
                    <b><?= esc(ticket_no($ticket['number'])) ?></b>
                    <span><?= esc(etb((int) $ticket['price'])) ?> · Prize <?= esc(etb((int) $ticket['prize'])) ?></span>
                    <span><?= service('winnerBoard')->matches((string) $ticket['number']) ? 'Won' : ($ticket['status'] === 'ready' ? 'Ready' : 'Waiting for approval') ?></span>
                    <a class="btn btn-gold" href="<?= site_url('numbers/' . $ticket['id'] . '/ticket') ?>">Open</a>
                </article>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

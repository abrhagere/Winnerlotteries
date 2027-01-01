<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow"><?= esc(t('numbers')) ?></p>
    <h1 class="ticket-figure"><?= esc($label ?? ticket_no((string) $number['number'])) ?></h1>
    <?php if ($number['status'] === 'available') : ?>
        <p class="lede"><?= esc(t('sales_closed_copy')) ?></p>
    <?php else : ?>
        <p class="lede"><?= esc(t('number_taken_copy')) ?></p>
    <?php endif ?>
    <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>"><?= esc(t('search_ticket')) ?></a></p>
</section>
<?= $this->endSection() ?>

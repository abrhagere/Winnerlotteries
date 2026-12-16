<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Numbers</p>
    <h1 class="ticket-figure"><?= esc($label ?? ticket_no((string) $number['number'])) ?></h1>
    <?php if ($number['status'] === 'available') : ?>
        <p class="lede">Sales for this pattern are closed.</p>
    <?php else : ?>
        <p class="lede">This number has already been taken.</p>
    <?php endif ?>
    <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>">Search a ticket</a></p>
</section>
<?= $this->endSection() ?>

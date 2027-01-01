<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Zemen Lottery</p>
    <h1>Awards</h1>
    <p class="lede">1st Home, 2nd Car, 3rd Motor.</p>
</section>

<section class="wrap page-body">
    <?php if ($prizes !== [] || $photos !== []) : ?>
        <?= $this->setData(['photoSlider' => true])->include('partials/prize_board') ?>
    <?php else : ?>
        <p class="empty">Awards will appear here when the desk posts the prizes.</p>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

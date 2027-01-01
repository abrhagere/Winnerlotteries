<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Zemen Lottery</p>
    <h1><?= esc(t('awards')) ?></h1>
    <p class="lede"><?= esc(t('awards_lede')) ?></p>
</section>

<section class="wrap page-body">
    <?php if ($prizes !== [] || $photos !== []) : ?>
        <?= $this->setData(['photoSlider' => true])->include('partials/prize_board') ?>
    <?php else : ?>
        <p class="empty"><?= esc(t('awards_empty')) ?></p>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

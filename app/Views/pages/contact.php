<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Zemen Lottery</p>
    <h1><?= esc(t('contact')) ?></h1>
    <p class="lede"><?= esc(t('contact_lede')) ?></p>
</section>

<section class="wrap page-body">
    <?= $this->include('partials/pay_accounts') ?>
    <p class="hint"><?= esc(t('contact_hint')) ?></p>
    <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>"><?= esc(t('buy_ticket')) ?></a></p>
</section>
<?= $this->endSection() ?>

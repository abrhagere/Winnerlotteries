<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Zemen Lottery</p>
    <h1><?= esc(t('about')) ?></h1>
    <p class="lede"><?= esc(t('about_lede')) ?></p>
</section>

<section class="wrap page-body">
    <ol class="steps">
        <li>
            <span>01</span>
            <h2><?= esc(t('step_buy')) ?></h2>
            <p><?= esc(t('step_buy_copy')) ?></p>
        </li>
        <li>
            <span>02</span>
            <h2><?= esc(t('step_pay')) ?></h2>
            <p><?= esc(t('step_pay_copy')) ?></p>
        </li>
        <li>
            <span>03</span>
            <h2><?= esc(t('step_results')) ?></h2>
            <p><?= esc(t('step_results_copy')) ?></p>
        </li>
    </ol>
    <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>"><?= esc(t('buy_ticket')) ?></a></p>
</section>
<?= $this->endSection() ?>

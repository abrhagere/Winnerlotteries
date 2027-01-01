<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Zemen Lottery</p>
    <h1><?= esc(t('results')) ?></h1>
    <p class="lede"><?= esc(t('results_lede')) ?></p>
</section>

<section class="wrap page-body">
    <form class="filters filters-short" method="get" action="<?= site_url('winners') ?>" role="search">
        <div class="field">
            <label for="q"><?= esc(t('search_winners')) ?></label>
            <input id="q" type="search" name="q" maxlength="80" value="<?= esc($q) ?>" placeholder="<?= esc(t('winner_placeholder')) ?>">
        </div>
        <button class="btn btn-ink" type="submit"><?= esc(t('search')) ?></button>
    </form>

    <?php if ($winners === []) : ?>
        <p class="empty"><?= esc(t('no_winner')) ?></p>
    <?php else : ?>
        <div class="winner-list">
            <?php foreach ($winners as $winner) : ?>
                <?= view('partials/winner_row', ['winner' => $winner]) ?>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

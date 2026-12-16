<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Winners</p>
    <h1>Posted by the desk.</h1>
    <p class="lede">These names are typed in after a draw. The site does not generate a winner.</p>
</section>

<section class="wrap page-body">
    <form class="filters filters-short" method="get" action="<?= site_url('winners') ?>" role="search">
        <div class="field">
            <label for="q">Search winners</label>
            <input id="q" type="search" name="q" maxlength="80" value="<?= esc($q) ?>" placeholder="Name, city, or number">
        </div>
        <button class="btn btn-ink" type="submit">Search</button>
    </form>

    <?php if ($winners === []) : ?>
        <p class="empty">No posted winner matches that search.</p>
    <?php else : ?>
        <div class="winner-list">
            <?php foreach ($winners as $winner) : ?>
                <?= view('partials/winner_row', ['winner' => $winner]) ?>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

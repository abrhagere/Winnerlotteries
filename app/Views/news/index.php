<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="wrap page-hero compact-hero">
    <p class="eyebrow">News</p>
    <h1>From the desk.</h1>
    <p class="lede">Stories posted by Winner Lottery. A story appears here after the desk publishes it.</p>
</section>
<section class="wrap page-body">
    <?php if ($news === []) : ?>
        <p class="empty">No stories have been published yet.</p>
    <?php else : ?>
        <div class="news-grid">
            <?php foreach ($news as $story) : ?>
                <?= view('partials/news_card', ['story' => $story]) ?>
            <?php endforeach ?>
        </div>
        <?= view('partials/pager', ['page' => $page, 'pages' => $pages]) ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>

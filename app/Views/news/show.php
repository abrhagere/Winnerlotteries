<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$image = (string) ($story['image'] ?? '');
$imageOk = preg_match('#\A(assets/images/[A-Za-z0-9._/-]+|uploads/news/[A-Za-z0-9._-]+)\z#', $image) === 1;
?>
<article class="wrap page-body story">
    <p class="crumb"><a href="<?= site_url('news') ?>">News</a></p>
    <p class="eyebrow"><?= esc($story['name']) ?></p>
    <h1><?= esc($story['title']) ?></h1>
    <p class="hint"><?= esc(draw_when((string) $story['created_at'], true)) ?></p>
    <?php if ($imageOk) : ?>
        <img class="news-hero" src="<?= base_url($image) ?>" alt="">
    <?php endif ?>
    <div class="prose">
        <?php foreach (preg_split("/\R{2,}/", (string) $story['description']) ?: [] as $paragraph) : ?>
            <?php $paragraph = trim($paragraph); ?>
            <?php if ($paragraph !== '') : ?>
                <p><?= nl2br(esc($paragraph)) ?></p>
            <?php endif ?>
        <?php endforeach ?>
    </div>
</article>
<?= $this->endSection() ?>

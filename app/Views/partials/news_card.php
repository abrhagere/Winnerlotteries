<?php
$image = (string) ($story['image'] ?? '');
$imageOk = preg_match('#\A(assets/images/[A-Za-z0-9._/-]+|uploads/news/[A-Za-z0-9._-]+)\z#', $image) === 1;
$excerpt = trim((string) $story['description']);
if (mb_strlen($excerpt) > 140) {
    $excerpt = rtrim(mb_substr($excerpt, 0, 140)) . '…';
}
?>
<a class="news-card" href="<?= site_url('news/' . $story['slug']) ?>">
    <?php if ($imageOk) : ?>
        <img src="<?= base_url($image) ?>" alt="">
    <?php else : ?>
        <span class="news-fallback" aria-hidden="true"></span>
    <?php endif ?>
    <div>
        <p class="eyebrow"><?= esc($story['name']) ?></p>
        <h3><?= esc($story['title']) ?></h3>
        <p><?= esc($excerpt) ?></p>
        <p><?= esc(draw_when((string) $story['created_at'])) ?></p>
    </div>
</a>

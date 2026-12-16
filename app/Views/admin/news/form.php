<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$field = static function (string $key, mixed $fallback = '') use ($story): string {
    $posted = old($key, null, false);

    if ($posted !== null) {
        return (string) $posted;
    }

    if (is_array($story) && array_key_exists($key, $story) && $story[$key] !== null) {
        return (string) $story[$key];
    }

    return (string) $fallback;
};
$published = old('published', null, false);
if ($published === null) {
    $published = $story === null || ! empty($story['published']) ? '1' : '';
}
$image = is_array($story) ? (string) ($story['image'] ?? '') : '';
$imageOk = preg_match('#\A(assets/images/[A-Za-z0-9._/-]+|uploads/news/[A-Za-z0-9._-]+)\z#', $image) === 1;
?>
<form class="stack" method="post" enctype="multipart/form-data" action="<?= $story === null ? site_url('admin/news/save') : site_url('admin/news/' . $story['id'] . '/update') ?>">
    <?= csrf_field() ?>
    <header class="form-head">
        <h1><?= $story === null ? 'New story' : 'Edit story' ?></h1>
        <p>Title, the story, and a picture. Publish it when it should appear on the site.</p>
    </header>
    <label class="span" for="title">Title
        <input id="title" name="title" required maxlength="120" value="<?= esc($field('title')) ?>">
    </label>
    <label for="name">Label
        <input id="name" name="name" maxlength="40" value="<?= esc($field('name', 'News')) ?>" placeholder="News">
    </label>
    <label class="check" for="published">
        <input id="published" name="published" type="checkbox" value="1" <?= $published === '1' || $published === 'on' ? 'checked' : '' ?>>
        Show on the public site
    </label>
    <label class="span" for="description">Story
        <textarea id="description" name="description" required maxlength="4000" rows="8"><?= esc($field('description')) ?></textarea>
    </label>
    <label class="span" for="image">Picture<?= $story === null ? '' : ' (leave empty to keep the current one)' ?>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" <?= $story === null ? 'required' : '' ?>>
    </label>
    <?php if ($imageOk) : ?>
        <img class="preview span" src="<?= base_url($image) ?>" alt="">
    <?php endif ?>
    <div class="form-actions">
        <button type="submit"><?= $story === null ? 'Post story' : 'Save story' ?></button>
    </div>
</form>
<?php if ($story !== null) : ?>
    <form class="inline-danger" method="post" action="<?= site_url('admin/news/' . $story['id'] . '/delete') ?>" onsubmit="return confirm('Remove this story?')">
        <?= csrf_field() ?>
        <button type="submit">Remove story</button>
    </form>
<?php endif ?>
<?= $this->endSection() ?>

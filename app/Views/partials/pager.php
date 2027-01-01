<?php
$page  = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$query = is_array($query ?? null) ? $query : [];

if ($pages < 2) {
    return;
}

$href = static function (int $number) use ($query): string {
    $params = $query;

    if ($number <= 1) {
        unset($params['page']);
    } else {
        $params['page'] = $number;
    }

    $params = array_filter(
        $params,
        static fn ($value): bool => $value !== '' && $value !== null
    );

    $base = site_url(uri_string());

    return $params === [] ? $base : $base . '?' . http_build_query($params);
};

$shown = [];

foreach ([1, $pages, $page - 1, $page, $page + 1] as $number) {
    if ($number >= 1 && $number <= $pages) {
        $shown[$number] = $number;
    }
}

ksort($shown);
$shown = array_values($shown);
?>
<nav class="pager" aria-label="<?= esc(t('pages')) ?>">
    <?php if ($page > 1) : ?>
        <a class="pager-step" href="<?= esc($href($page - 1)) ?>"><?= esc(t('previous')) ?></a>
    <?php endif ?>
    <?php $previous = 0; ?>
    <?php foreach ($shown as $number) : ?>
        <?php if ($previous > 0 && $number - $previous > 1) : ?>
            <span class="pager-gap" aria-hidden="true">…</span>
        <?php endif ?>
        <?php if ($number === $page) : ?>
            <span aria-current="page"><?= $number ?></span>
        <?php else : ?>
            <a href="<?= esc($href($number)) ?>"><?= $number ?></a>
        <?php endif ?>
        <?php $previous = $number; ?>
    <?php endforeach ?>
    <?php if ($page < $pages) : ?>
        <a class="pager-step" href="<?= esc($href($page + 1)) ?>"><?= esc(t('next')) ?></a>
    <?php endif ?>
</nav>

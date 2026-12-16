<?php
$here = trim(uri_string(), '/');
$ok = session('ok');
$errors = session('errors') ?? [];
$nav = [
    'admin' => 'Overview',
    'admin/patterns' => 'Tickets',
    'admin/approvals' => 'Approvals',
    'admin/winners' => 'Winners',
    'admin/news' => 'News',
    'admin/users' => 'Users',
    'admin/settings' => 'Settings',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'Desk') ?> · Winner Lottery</title>
    <link rel="icon" href="<?= base_url('assets/images/winner-lottery-mark.jpg?v=2') ?>" type="image/jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,560&family=Noto+Sans+Ethiopic:wght@500&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">
</head>
<body class="desk">
    <aside class="desk-side">
        <a class="desk-brand" href="<?= site_url('admin') ?>">
            <img src="<?= base_url('assets/images/winner-lottery-mark.jpg?v=2') ?>" alt="" width="36" height="36">
            <span>Winner Lottery <small lang="am">ዊነር ሎተሪ</small></span>
        </a>
        <nav class="desk-nav" aria-label="Desk">
            <?php foreach ($nav as $path => $label) : ?>
                <?php
                if ($path === 'admin') {
                    $current = $here === 'admin';
                } else {
                    $current = $here === $path || str_starts_with($here, $path . '/');
                }
                ?>
                <a href="<?= site_url($path) ?>" <?= $current ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
            <?php endforeach ?>
        </nav>
        <div class="desk-side-foot">
            <p class="desk-user"><?= esc((string) session('admin_name')) ?></p>
            <a href="<?= site_url('/') ?>">Public site</a>
            <a href="<?= site_url('admin/logout') ?>">Sign out</a>
        </div>
    </aside>
    <main class="desk-main">
        <?php if ($ok) : ?>
            <p class="note ok"><?= esc($ok) ?></p>
        <?php endif ?>
        <?php if ($errors !== [] && $errors !== null) : ?>
            <div class="note bad" role="alert">
                <?php foreach ((array) $errors as $error) : ?>
                    <p><?= esc(is_array($error) ? implode(' ', $error) : (string) $error) ?></p>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <?= $this->renderSection('content') ?>
    </main>
</body>
</html>

<?php
$here = trim(uri_string(), '/');
$ok = session('ok');
$errors = session('errors') ?? [];
$nav = [
    'admin' => 'Overview',
    'admin/patterns' => 'Tickets',
    'admin/register' => 'Register',
    'admin/approvals' => 'Approvals',
    'admin/reports' => 'Reports',
    'admin/tester' => 'Tester',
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
    <title><?= esc($title ?? 'Desk') ?> · Zemen Lottery</title>
    <meta name="theme-color" content="#071a4a">
    <link rel="icon" href="<?= base_url('assets/images/zemen-logo.jpg') ?>" type="image/jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@500;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?= $this->include('partials/theme_boot') ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/admin.css') ?>">
</head>
<body class="desk">
    <aside class="desk-side">
        <div class="desk-bar">
            <a class="desk-brand" href="<?= site_url('admin') ?>">
                <img src="<?= base_url('assets/images/zemen-logo.jpg') ?>" alt="Zemen Lottery" width="72" height="72">
                <span class="desk-brand-text">
                    <strong>Zemen Lottery</strong>
                    <small lang="am">ዘመን ሎተሪ</small>
                </span>
            </a>
            <div class="desk-tools">
            <details class="account-menu">
                <summary>
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M19.4 13a7.8 7.8 0 0 0 .1-1 7.8 7.8 0 0 0-.1-1l2-1.6a.5.5 0 0 0 .1-.6l-1.9-3.3a.5.5 0 0 0-.6-.2l-2.4 1a7.3 7.3 0 0 0-1.7-1l-.4-2.5a.5.5 0 0 0-.5-.4h-3.8a.5.5 0 0 0-.5.4l-.4 2.5a7.3 7.3 0 0 0-1.7 1l-2.4-1a.5.5 0 0 0-.6.2L2.4 8.8a.5.5 0 0 0 .1.6l2 1.6a7.8 7.8 0 0 0-.1 1 7.8 7.8 0 0 0 .1 1l-2 1.6a.5.5 0 0 0-.1.6l1.9 3.3a.5.5 0 0 0 .6.2l2.4-1a7.3 7.3 0 0 0 1.7 1l.4 2.5a.5.5 0 0 0 .5.4h3.8a.5.5 0 0 0 .5-.4l.4-2.5a7.3 7.3 0 0 0 1.7-1l2.4 1a.5.5 0 0 0 .6-.2l1.9-3.3a.5.5 0 0 0-.1-.6ZM12 15.5A3.5 3.5 0 1 1 15.5 12 3.5 3.5 0 0 1 12 15.5Z"/></svg>
                    Settings
                </summary>
                <div class="account-panel">
                    <p><?= esc((string) session('admin_name')) ?></p>
                    <a href="<?= site_url('/') ?>">Public site</a>
                    <?= $this->include('partials/theme_toggle') ?>
                    <a href="<?= site_url('admin/logout') ?>">Sign out</a>
                </div>
            </details>
            </div>
        </div>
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
    <script src="<?= base_url('assets/js/theme.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/theme.js') ?>"></script>
    <script>
        document.querySelectorAll('.account-menu').forEach(function (menu) {
            document.addEventListener('click', function (event) {
                if (!menu.contains(event.target)) {
                    menu.removeAttribute('open');
                }
            });
        });
    </script>
</body>
</html>

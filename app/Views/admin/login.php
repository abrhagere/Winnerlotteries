<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Desk sign in · Zemen Lottery</title>
    <meta name="theme-color" content="#071a4a">
    <link rel="icon" href="<?= base_url('assets/images/zemen-logo.jpg') ?>" type="image/jpeg">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@500;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?= $this->include('partials/theme_boot') ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/admin.css') ?>">
</head>
<body class="login-body">
    <details class="account-menu login-settings">
        <summary>
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M19.4 13a7.8 7.8 0 0 0 .1-1 7.8 7.8 0 0 0-.1-1l2-1.6a.5.5 0 0 0 .1-.6l-1.9-3.3a.5.5 0 0 0-.6-.2l-2.4 1a7.3 7.3 0 0 0-1.7-1l-.4-2.5a.5.5 0 0 0-.5-.4h-3.8a.5.5 0 0 0-.5.4l-.4 2.5a7.3 7.3 0 0 0-1.7 1l-2.4-1a.5.5 0 0 0-.6.2L2.4 8.8a.5.5 0 0 0 .1.6l2 1.6a7.8 7.8 0 0 0-.1 1 7.8 7.8 0 0 0 .1 1l-2 1.6a.5.5 0 0 0-.1.6l1.9 3.3a.5.5 0 0 0 .6.2l2.4-1a7.3 7.3 0 0 0 1.7 1l.4 2.5a.5.5 0 0 0 .5.4h3.8a.5.5 0 0 0 .5-.4l.4-2.5a7.3 7.3 0 0 0 1.7-1l2.4 1a.5.5 0 0 0 .6-.2l1.9-3.3a.5.5 0 0 0-.1-.6ZM12 15.5A3.5 3.5 0 1 1 15.5 12 3.5 3.5 0 0 1 12 15.5Z"/></svg>
            Settings
        </summary>
        <div class="account-panel">
            <?= $this->include('partials/theme_toggle') ?>
        </div>
    </details>
    <form class="login-card" method="post" action="<?= site_url('admin/login') ?>">
        <?= csrf_field() ?>
        <img src="<?= base_url('assets/images/zemen-logo.jpg') ?>" alt="Zemen Lottery" width="96" height="96">
        <h1>Zemen Lottery</h1>
        <p class="am" lang="am">ዘመን ሎተሪ</p>
        <p class="muted">Desk for number tickets, payments, and winners.</p>
        <?php if (! empty($errors)) : ?>
            <div class="note bad" role="alert">
                <?php foreach ((array) $errors as $error) : ?>
                    <p><?= esc((string) $error) ?></p>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="username" required value="<?= esc(old('email', 'desk@winnerlottery.et', false) ?: 'desk@winnerlottery.et') ?>">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required value="<?= esc(old('password', 'Winner@2026', false) ?: 'Winner@2026') ?>">
        <button type="submit">Sign in</button>
        <p class="hint">Demonstration desk: desk@winnerlottery.et · Winner@2026</p>
    </form>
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

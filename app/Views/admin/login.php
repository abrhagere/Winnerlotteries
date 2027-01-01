<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Desk sign in · Zemen Lottery</title>
    <meta name="theme-color" content="#071a4a">
    <link rel="icon" href="<?= base_url('assets/images/zemen-logo.jpg') ?>" type="image/jpeg">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@500;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/admin.css') ?>">
</head>
<body class="login-body">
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
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Desk sign in · Winner Lottery</title>
    <link rel="icon" href="<?= base_url('assets/images/winner-lottery-mark.jpg?v=2') ?>" type="image/jpeg">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,560&family=Noto+Sans+Ethiopic:wght@500&family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">
</head>
<body class="login-body">
    <form class="login-card" method="post" action="<?= site_url('admin/login') ?>">
        <?= csrf_field() ?>
        <img src="<?= base_url('assets/images/winner-lottery-mark.jpg?v=2') ?>" alt="" width="72" height="72">
        <h1>Winner Lottery</h1>
        <p class="am" lang="am">ዊነር ሎተሪ</p>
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

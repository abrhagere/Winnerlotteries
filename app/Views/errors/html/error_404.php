<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Page not found · Winner Lottery</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="/assets/images/winner-lottery-mark.png" type="image/png">
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= is_file(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : time() ?>">
</head>
<body>
    <main class="wrap page-hero">
        <p><img class="auth-mark" src="/assets/images/winner-lottery-logo.png" alt="Winner Lottery" width="180" height="134"></p>
        <p class="eyebrow">404</p>
        <h1>That page is not in the draw.</h1>
        <p class="lede">The address does not match a game, a result, or a guide.</p>
        <?php if (ENVIRONMENT !== 'production') : ?>
            <p class="meta"><?= nl2br(esc($message ?? '')) ?></p>
        <?php endif ?>
        <p><a class="btn btn-ink" href="/">Back to the home page</a></p>
    </main>
</body>
</html>

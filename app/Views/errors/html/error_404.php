<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Page not found · Winner Lottery</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b2f8a">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Winner Lottery">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="icon" href="/assets/images/winner-lottery-mark.png" type="image/png">
    <script>
    (function () {
        var theme = 'blue';
        try {
            var saved = localStorage.getItem('winner-theme');
            if (saved === 'gold' || saved === 'blue') {
                theme = saved;
            }
        } catch (error) {}
        document.documentElement.setAttribute('data-theme', theme);
    })();
    </script>
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= is_file(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : time() ?>">
</head>
<body>
    <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false">
        <span class="theme-toggle-swatch" aria-hidden="true"></span>
        <span data-theme-label>Gold theme</span>
    </button>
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
    <script src="/assets/js/theme.js?v=<?= is_file(FCPATH . 'assets/js/theme.js') ? filemtime(FCPATH . 'assets/js/theme.js') : time() ?>"></script>
    <script src="/assets/js/pwa.js?v=<?= is_file(FCPATH . 'assets/js/pwa.js') ? filemtime(FCPATH . 'assets/js/pwa.js') : time() ?>"></script>
</body>
</html>
